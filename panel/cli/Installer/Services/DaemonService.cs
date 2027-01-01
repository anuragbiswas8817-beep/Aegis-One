using AegisOneCli.Installer.Core;
using AegisOneCli.Installer.Platform;

namespace AegisOneCli.Installer.Services;

/// <summary>An APT-packaged AegisOne component (stable package + "-dev" nightly package).</summary>
public sealed record Daemon(
    string Id,
    string Title,
    string Description,
    string Package,
    string? Unit,
    string[] Binaries,
    string[] ConfigDirs,
    string[] DataDirs,
    string? ConfigureCommand)
{
    public static readonly Daemon Quilld = new("quilld", "AegisOneQuilld", "web hosting daemon",
        "aegisonequilld", "aegisonequilld", new[] { "aegisonequilld", "quilld" },
        new[] { "/etc/aegisonequilld" }, new[] { "/var/lib/aegisonequilld" }, "configure");

    public static readonly Daemon Tail = new("tail", "AegisOneTail", "Proxmox VE host agent",
        "aegisonetail", "aegisonetail", new[] { "aegisonetail" },
        new[] { "/etc/aegisonetail" }, new[] { "/var/lib/aegisonetail" }, null);

    public static readonly Daemon Proxy = new("proxy", "AegisOneProxy", "private WireGuard network between Wings nodes",
        "aegisoneproxy", "aegisoneproxy", new[] { "aegisoneproxy" },
        new[] { "/etc/aegisoneproxy" }, Array.Empty<string>(), null);

    public static readonly Daemon Nest = new("nest", "AegisOneNest", "isolated database instance per server",
        "aegisonenest", "aegisonenest", new[] { "aegisonenest" },
        new[] { "/etc/aegisonenest" }, new[] { "/var/lib/aegisonenest" }, null);

    public static readonly Daemon Cli = new("cli", "AegisOneCLI", "this command-line tool",
        "aegisonecli", null, new[] { "aegisonecli", "aegisonecli-dev" }, Array.Empty<string>(), Array.Empty<string>(), null);

    public static readonly Daemon[] All = { Quilld, Proxy, Nest, Tail, Cli };
}

public sealed record DaemonStatus(bool Installed, string? AptPackage, bool Active, string? Version);

public static class DaemonService
{
    public static async Task<string?> AptPackageAsync(Daemon d)
    {
        if (await Apt.IsInstalledAsync(d.Package + "-dev")) return d.Package + "-dev";
        if (await Apt.IsInstalledAsync(d.Package)) return d.Package;
        return null;
    }

    public static string? Binary(Daemon d) => d.Binaries.FirstOrDefault(Shell.CommandExists);

    public static async Task<DaemonStatus> StatusAsync(Daemon d)
    {
        var pkg = Apt.Available ? await AptPackageAsync(d) : null;
        var bin = Binary(d);
        var installed = pkg != null || bin != null;
        string? version = null;
        if (pkg != null)
            version = (await Shell.RunAsync("dpkg-query", new[] { "-W", "-f=${Version}", pkg })).Output.Trim();
        var active = installed && d.Unit != null && await Shell.ServiceActiveAsync(d.Unit);
        return new DaemonStatus(installed, pkg, active, string.IsNullOrEmpty(version) ? null : version);
    }

    public static bool IsProxmoxHost() =>
        Directory.Exists("/etc/pve") && (File.Exists("/usr/bin/pvesh") || Shell.CommandExists("pveversion"));

    public static async Task InstallAsync(Daemon d, bool nightly, Action<string> log)
    {
        if (!Apt.Available) throw new InstallerException($"{d.Title} is distributed through APT and needs Debian/Ubuntu.");
        if (!await Apt.RepoReachableAsync())
            throw new InstallerException("The AegisOne APT repository (apt.aegisone.org) is not reachable yet.",
                $"Install {d.Title} with the bash installer and choose its GitHub download method, then re-run.");
        if (d == Daemon.Tail && !IsProxmoxHost())
            throw new InstallerException("AegisOneTail must run on a Proxmox VE node.", "Run the installer on the Proxmox host itself, not inside a guest.");

        await Apt.EnsureAegisOneRepoAsync(log);
        if (d.Unit != null)
        {
            // A hand-written unit from an old direct install would shadow the packaged one.
            await Shell.RunAsync("systemctl", new[] { "stop", d.Unit });
            var manual = $"/etc/systemd/system/{d.Unit}.service";
            if (File.Exists(manual)) File.Delete(manual);
            await Shell.RunAsync("systemctl", new[] { "daemon-reload" });
        }
        foreach (var dir in d.ConfigDirs.Concat(d.DataDirs)) Directory.CreateDirectory(dir);
        if (d == Daemon.Quilld)
            foreach (var sub in new[] { "volumes", "websites", "archives", "backups", "proxy" })
                Directory.CreateDirectory($"/var/lib/aegisonequilld/{sub}");

        // AegisOneNest's loop-mounted disk quotas need mkfs.ext4, losetup and resize2fs.
        if (d == Daemon.Nest) await Apt.EnsureAsync(new[] { "e2fsprogs", "util-linux" }, log);

        var pkg = nightly ? d.Package + "-dev" : d.Package;
        // Switching channel: the two packages conflict, remove the other one first.
        var other = nightly ? d.Package : d.Package + "-dev";
        if (await Apt.IsInstalledAsync(other)) await Apt.RemoveAsync(other, log);

        var r = await Shell.RunAsync("apt-get", new[] { "install", "-y", pkg }, log, Shell.AptEnv);
        if (!r.Ok)
            throw new InstallerException($"Could not install {pkg}.",
                d == Daemon.Tail ? "AegisOneTail depends on pve-manager; make sure the Proxmox APT repositories are enabled." : null);

        if (d == Daemon.Tail) ConfigureTailFromEnv(log);
        if (d == Daemon.Proxy) PrepareProxyConfig(log);
        if (d.Unit != null)
        {
            await Shell.RunAsync("systemctl", new[] { "enable", d.Unit }, log);
            if (d == Daemon.Tail) await Shell.RunAsync("systemctl", new[] { "restart", d.Unit }, log);
        }
    }

    public static async Task UpdateAsync(Daemon d, Action<string> log)
    {
        var pkg = await AptPackageAsync(d);
        if (pkg == null)
        {
            log("Not installed from APT; migrating to the package");
            await InstallAsync(d, InstallerConfig.Load().GetBool("PREFER_DEV"), log);
        }
        else
        {
            await Apt.EnsureAegisOneRepoAsync(log);
            var r = await Shell.RunAsync("apt-get", new[] { "install", "--only-upgrade", "-y", pkg }, log, Shell.AptEnv);
            if (!r.Ok) throw new InstallerException($"apt upgrade of {pkg} failed.");
        }
        if (d.Unit != null) await Shell.RunAsync("systemctl", new[] { "restart", d.Unit }, log);
    }

    public static async Task UninstallAsync(Daemon d, bool removeConfig, bool removeData, Action<string> log)
    {
        if (d.Unit != null) await Shell.RunAsync("systemctl", new[] { "disable", "--now", d.Unit }, log);
        if (await AptPackageAsync(d) is { } pkg)
            await Shell.RunAsync("apt-get", new[] { "purge", "-y", pkg }, log, Shell.AptEnv);
        foreach (var bin in d.Binaries)
        {
            var path = $"/usr/local/bin/{bin}";
            if (File.Exists(path) && !(d == Daemon.Cli && path == Environment.ProcessPath)) File.Delete(path);
        }
        if (d.Unit != null && File.Exists($"/etc/systemd/system/{d.Unit}.service")) File.Delete($"/etc/systemd/system/{d.Unit}.service");
        await Shell.RunAsync("systemctl", new[] { "daemon-reload" });
        if (removeConfig) foreach (var dir in d.ConfigDirs.Where(Directory.Exists)) Directory.Delete(dir, true);
        if (removeData) foreach (var dir in d.DataDirs.Where(Directory.Exists)) Directory.Delete(dir, true);
    }

    public const string NestConfig = "/etc/aegisonenest/config.yml";

    public static bool NestConfigured() => File.Exists(NestConfig);

    public const string ProxyConfig = "/etc/aegisoneproxy/config.yml";
    public const int ProxyWireGuardPort = 51830;

    /// <summary>
    /// AegisOneProxy needs the node's config from the panel (Admin → Private networks → Mesh nodes) before it can
    /// start. AEGISONE_PROXY_CONFIG (a path) installs it directly; otherwise the packaged example is put in place.
    /// </summary>
    public static void PrepareProxyConfig(Action<string> log)
    {
        Directory.CreateDirectory("/etc/aegisoneproxy");
        var from = InstallerOptions.Env("AEGISONE_PROXY_CONFIG");
        if (from != null && File.Exists(from))
        {
            File.Copy(from, ProxyConfig, overwrite: true);
            log($"Installed node config from {from}");
        }
        else if (!File.Exists(ProxyConfig) && File.Exists("/usr/share/doc/aegisoneproxy/config.example.yml"))
        {
            File.Copy("/usr/share/doc/aegisoneproxy/config.example.yml", ProxyConfig);
            log("Placed the example config; replace it with the node config from the panel");
        }
        if (File.Exists(ProxyConfig)) Unix.Chmod(ProxyConfig, UnixFileMode.UserRead | UnixFileMode.UserWrite);
    }

    /// <summary>True once config.yml carries a node_id (the example ships without one).</summary>
    public static bool ProxyConfigured() =>
        File.Exists(ProxyConfig) && System.Text.RegularExpressions.Regex.IsMatch(File.ReadAllText(ProxyConfig), @"(?m)^\s*node_id:\s*['""]?[\w-]+");

    /// <summary>Writes the panel-issued API token (AEGISONE_TAIL_TOKEN / AEGISONE_TAIL_BIND) into aegisonetail.toml.</summary>
    public static void ConfigureTailFromEnv(Action<string> log, string? token = null, string? bind = null)
    {
        token ??= InstallerOptions.Env("AEGISONE_TAIL_TOKEN");
        bind ??= InstallerOptions.Env("AEGISONE_TAIL_BIND");
        if (token == null) return;
        const string cfg = "/etc/aegisonetail/aegisonetail.toml";
        Directory.CreateDirectory("/etc/aegisonetail");
        Directory.CreateDirectory("/var/lib/aegisonetail");

        if (!File.Exists(cfg))
        {
            File.WriteAllText(cfg, $$"""
                [daemon]
                name = "aegisonetail-proxmox"
                poll_interval_secs = 15
                log_level = "info"

                [proxmox]
                pvesh_bin = "pvesh"
                pct_bin = "pct"

                [api]
                bind = "{{bind ?? "0.0.0.0:8686"}}"

                [auth]
                api_token = "{{token}}"

                [dhcp]
                enabled = false
                bind = "0.0.0.0:67"
                server_ip = "10.0.0.1"
                lease_time_secs = 86400
                database_path = "/var/lib/aegisonetail/dhcp.sqlite3"
                firewall_mode = "off"
                firewall_allow_macs = []
                firewall_deny_macs = []
                firewall_allow_vmids = []
                firewall_deny_vmids = []

                """);
        }
        else
        {
            var lines = File.ReadAllLines(cfg).ToList();
            var tokenIdx = lines.FindIndex(l => System.Text.RegularExpressions.Regex.IsMatch(l, @"^\s*api_token\s*="));
            if (tokenIdx >= 0) lines[tokenIdx] = $"api_token = \"{token}\"";
            else lines.AddRange(new[] { "", "[auth]", $"api_token = \"{token}\"" });
            if (bind != null)
            {
                var bindIdx = lines.FindIndex(l => System.Text.RegularExpressions.Regex.IsMatch(l, @"^\s*bind\s*="));
                if (bindIdx >= 0) lines[bindIdx] = $"bind = \"{bind}\"";
            }
            File.WriteAllLines(cfg, lines);
        }
        Unix.Chmod(cfg, UnixFileMode.UserRead | UnixFileMode.UserWrite);
        log("AegisOneTail API token written to /etc/aegisonetail/aegisonetail.toml");
    }
}
