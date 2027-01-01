using System.Text.Json;
using AegisOneCli.Installer.Core;
using AegisOneCli.Installer.Platform;

namespace AegisOneCli.Installer.Services;

public enum InstallMethod { Apt, Direct }

/// <summary>AegisOneWings game-server daemon (port of install_wings / update_wings / uninstall_wings).</summary>
public static class WingsService
{
    private const string Binary = "/usr/local/bin/aegisonewings";
    private const string LegacyBinary = "/usr/local/bin/wings";
    private const string Unit = "/etc/systemd/system/aegisonewings.service";
    private const string LegacyUnit = "/etc/systemd/system/wings.service";

    public static bool IsInstalled => File.Exists(Binary) || Shell.CommandExists("aegisonewings");
    public static bool CanMigrateToApt => Apt.Available && File.Exists(Binary) && File.Exists(WingsBackupService.ConfigFile);

    public static async Task<string?> AptPackageAsync()
    {
        if (await Apt.IsInstalledAsync("aegisonewings-dev")) return "aegisonewings-dev";
        if (await Apt.IsInstalledAsync("aegisonewings")) return "aegisonewings";
        return null;
    }

    public static void CreateDirectories()
    {
        foreach (var dir in new[]
                 {
                     "/etc/aegisone", "/var/lib/aegisone/volumes", "/var/lib/aegisone/archives",
                     "/var/lib/aegisone/backups", "/var/lib/aegisone/wings_backup", "/var/lib/aegisone/wings_migrations",
                     "/var/log/aegisone", "/tmp/aegisone", "/var/run/aegisonewings",
                 })
            Directory.CreateDirectory(dir);
    }

    public static async Task InstallAptAsync(bool nightly, Action<string> log)
    {
        var pkg = nightly ? "aegisonewings-dev" : "aegisonewings";
        await Apt.EnsureAegisOneRepoAsync(log);

        // The package ships its own unit; a leftover hand-written one from a direct install would shadow it.
        await Shell.RunAsync("systemctl", new[] { "stop", "aegisonewings" });
        await Shell.RunAsync("systemctl", new[] { "stop", "wings" });
        foreach (var unit in new[] { Unit, LegacyUnit })
            if (File.Exists(unit)) File.Delete(unit);
        await Shell.RunAsync("systemctl", new[] { "daemon-reload" });

        var r = await Shell.RunAsync("apt-get", new[] { "install", "-y", pkg }, log, Shell.AptEnv);
        if (!r.Ok) throw new InstallerException($"Could not install {pkg} from the AegisOne repository.");
        await Shell.RunAsync("systemctl", new[] { "enable", "aegisonewings" }, log);
    }

    public static async Task MigrateToAptAsync(bool nightly, Action<string> log)
    {
        if (!OperatingSystem.IsLinux() || !CanMigrateToApt)
            throw new InstallerException("APT migration needs an existing AegisOneWings binary and node config on an APT host.");

        using var migrationLock = new FileStream("/run/lock/aegisonecli-wings-apt.lock", FileMode.OpenOrCreate, FileAccess.ReadWrite, FileShare.None);
        if (await AptPackageAsync() != null)
            throw new InstallerException("AegisOneWings is already managed by APT.");

        var aegisoneWingsActive = await Shell.ServiceActiveAsync("aegisonewings");
        var legacyActive = await Shell.ServiceActiveAsync("wings");
        if (!aegisoneWingsActive && !legacyActive)
            throw new InstallerException("Start the existing AegisOneWings service before migrating to APT.");
        if (legacyActive)
        {
            var command = await Shell.RunAsync("systemctl", new[] { "show", "wings", "--property=Id", "--property=ExecStart" });
            var legacyFile = new FileInfo(LegacyBinary);
            var legacyAlias = legacyFile.LinkTarget != null && legacyFile.ResolveLinkTarget(returnFinalTarget: true)?.FullName == Binary;
            if (!command.Ok || !(command.Output.Contains($"path={Binary} ", StringComparison.Ordinal) ||
                                 (legacyAlias && command.Output.Contains($"path={LegacyBinary} ", StringComparison.Ordinal))))
                throw new InstallerException("The running wings.service does not use the installed AegisOneWings binary. It was not changed.");
            if (aegisoneWingsActive && !command.Output.Split('\n').Contains("Id=aegisonewings.service"))
                throw new InstallerException("Two separate Wings services are running. Stop one before migrating to APT.");
        }
        var oldService = aegisoneWingsActive ? "aegisonewings" : "wings";
        var wasEnabled = await Shell.SucceedsAsync("systemctl", "is-enabled", "--quiet", oldService);

        var pkg = nightly ? "aegisonewings-dev" : "aegisonewings";
        await Apt.EnsureAegisOneRepoAsync(log);
        var download = await Shell.RunAsync("apt-get", new[] { "install", "--download-only", "--no-remove", "-y", pkg }, log, Shell.AptEnv);
        if (!download.Ok) throw new InstallerException($"Could not prepare {pkg}. The running service was not changed.");

        var backup = Path.Combine(WingsBackupService.BackupDir, $"apt-migration-{Guid.NewGuid():N}");
        Directory.CreateDirectory(backup, UnixFileMode.UserRead | UnixFileMode.UserWrite | UnixFileMode.UserExecute);
        var paths = new[] { Binary, LegacyBinary, Unit, LegacyUnit };
        var existing = paths.Where(path => File.Exists(path) || new FileInfo(path).LinkTarget != null).ToArray();
        foreach (var path in existing)
            await RunCheckedAsync("cp", new[] { "-a", "--parents", "--", path, backup }, log);
        await RunCheckedAsync("cp", new[] { "-aL", "--parents", "--", WingsBackupService.ConfigFile, backup }, log);
        var saved = $"Saved the existing Wings binary, service units and config in {backup}";
        InstallLog.Info(saved);
        log(saved);

        var installing = false;
        try
        {
            await RunCheckedAsync("systemctl", new[] { "stop", oldService }, log);
            File.Delete(Unit);
            File.Delete(LegacyUnit);
            await RunCheckedAsync("systemctl", new[] { "daemon-reload" }, log);

            installing = true;
            await RunCheckedAsync("apt-get", new[] { "install", "--no-remove", "-y", pkg }, log, Shell.AptEnv);
            if (!await Apt.IsInstalledAsync(pkg)) throw new InstallerException($"APT did not register {pkg} as installed.");
            await RunCheckedAsync("systemctl", new[] { "enable", "--now", "aegisonewings" }, log);
            await Task.Delay(TimeSpan.FromSeconds(3));
            if (!await Shell.ServiceActiveAsync("aegisonewings"))
                throw new InstallerException("The APT-managed AegisOneWings service did not stay running.");
        }
        catch (Exception failure)
        {
            log("Migration failed. Restoring the previous Wings installation.");
            try
            {
                ShellResult? removal = null;
                if (installing)
                {
                    await Shell.RunAsync("systemctl", new[] { "disable", "--now", "aegisonewings" }, log);
                    removal = await Shell.RunAsync("dpkg", new[] { "--remove", pkg }, log, Shell.AptEnv);
                }

                foreach (var path in paths)
                {
                    File.Delete(path);
                    if (existing.Contains(path))
                        await RunCheckedAsync("cp", new[] { "-a", "--", Path.Combine(backup, path.TrimStart('/')), path }, log);
                }
                await RunCheckedAsync("systemctl", new[] { "daemon-reload" }, log);
                if (wasEnabled) await RunCheckedAsync("systemctl", new[] { "enable", oldService }, log);
                await RunCheckedAsync("systemctl", new[] { "start", oldService }, log);
                if (!await Shell.ServiceActiveAsync(oldService))
                    throw new InstallerException("The original service could not be restarted.");
                if (removal is { Ok: false })
                    throw new InstallerException($"The original service is running, but {pkg} could not be removed from dpkg.");
            }
            catch (Exception rollback)
            {
                throw new InstallerException($"Migration failed: {failure.Message} Rollback did not finish: {rollback.Message}",
                    $"The original files are in {backup}.");
            }
            throw new InstallerException($"Migration failed: {failure.Message} The original Wings service was restored.");
        }
    }

    private static async Task RunCheckedAsync(string command, string[] args, Action<string> log,
        IReadOnlyDictionary<string, string>? env = null)
    {
        var result = await Shell.RunAsync(command, args, log, env);
        if (!result.Ok) throw new InstallerException($"{command} {string.Join(' ', args)} failed (exit {result.ExitCode}).");
    }

    public static async Task InstallDirectAsync(SystemInfo sys, Action<string> log, Action<string> note)
    {
        var arch = sys.IsX64 ? "amd64" : sys.IsArm64 ? "arm64"
            : throw new InstallerException($"No AegisOneWings binary is published for {sys.Machine}.");
        var asset = $"wings_linux_{arch}";
        var url = await LatestWingsUrlAsync(asset, log)
            ?? $"https://github.com/anuragbiswas8817-beep/Aegis-One/releases/latest/download/{asset}";
        await Download.ToFileAsync(url, Binary, log, note);
        Unix.Chmod(Binary, (UnixFileMode)0b111_101_101);

        await File.WriteAllTextAsync(Unit, """
            [Unit]
            Description=AegisOneWings Daemon
            After=docker.service
            Requires=docker.service
            PartOf=docker.service

            [Service]
            User=root
            WorkingDirectory=/etc/aegisone
            ExecStart=/usr/local/bin/aegisonewings
            Restart=always
            RestartSec=5
            StartLimitInterval=180
            StartLimitBurst=30
            StandardOutput=journal
            StandardError=journal

            [Install]
            WantedBy=multi-user.target

            """);
        await Shell.RunAsync("systemctl", new[] { "daemon-reload" }, log);
        await Shell.RunAsync("systemctl", new[] { "enable", "aegisonewings" }, log);
    }

    /// <summary>
    /// Wings binaries are published on wings-vX.Y.Z releases, not on the panel's
    /// latest release, so releases/latest/download/… 404s for them. Resolve the
    /// newest stable wings-v* release that carries the asset.
    /// </summary>
    private static async Task<string?> LatestWingsUrlAsync(string asset, Action<string> log)
    {
        const string repo = "anuragbiswas8817-beep/Aegis-One";
        try
        {
            using var http = new HttpClient { Timeout = TimeSpan.FromSeconds(30) };
            http.DefaultRequestHeaders.UserAgent.ParseAdd("aegisonecli");
            var json = await http.GetStringAsync($"https://api.github.com/repos/{repo}/releases?per_page=100");
            using var doc = JsonDocument.Parse(json);
            foreach (var rel in doc.RootElement.EnumerateArray())
            {
                var tag = rel.GetProperty("tag_name").GetString() ?? "";
                if (!tag.StartsWith("wings-v", StringComparison.Ordinal)) continue;
                if (rel.GetProperty("prerelease").GetBoolean()) continue;
                foreach (var a in rel.GetProperty("assets").EnumerateArray())
                {
                    if (a.GetProperty("name").GetString() == asset)
                    {
                        var resolved = $"https://github.com/{repo}/releases/download/{tag}/{asset}";
                        log($"Using {resolved}");
                        return resolved;
                    }
                }
            }
        }
        catch (Exception ex)
        {
            log($"Could not resolve the latest Wings release ({ex.Message}); falling back to latest/download.");
        }
        return null;
    }

    public static async Task UpdateAsync(SystemInfo sys, Action<string> log, Action<string> note)
    {
        var pkg = await AptPackageAsync();
        if (pkg != null)
        {
            await Apt.UpdateAsync(log);
            var r = await Shell.RunAsync("apt-get", new[] { "install", "--only-upgrade", "-y", pkg }, log, Shell.AptEnv);
            if (!r.Ok) throw new InstallerException($"apt upgrade of {pkg} failed.");
        }
        else
        {
            await Shell.RunAsync("systemctl", new[] { "stop", "aegisonewings" }, log);
            await InstallDirectAsync(sys, log, note);
        }
        await Shell.RunAsync("systemctl", new[] { "restart", "aegisonewings" }, log);
    }

    public static async Task UninstallAsync(Action<string> log)
    {
        await Shell.RunAsync("systemctl", new[] { "disable", "--now", "aegisonewings" }, log);
        var pkg = await AptPackageAsync();
        if (pkg != null) await Apt.RemoveAsync(pkg, log);
        foreach (var f in new[] { Binary, Unit })
            if (File.Exists(f)) File.Delete(f);
        await Shell.RunAsync("systemctl", new[] { "daemon-reload" }, log);
        log("Server data in /var/lib/aegisone was left in place.");
    }

    public static string KernelSwapAdvice(string kernel)
    {
        var parts = kernel.Split('.', '-');
        if (parts.Length >= 2 && int.TryParse(parts[0], out var major) && int.TryParse(parts[1], out var minor)
            && (major < 6 || (major == 6 && minor < 1)))
            return $"Kernel {major}.{minor} is older than 6.1: add 'swapaccount=1' to GRUB_CMDLINE_LINUX_DEFAULT, then update-grub and reboot for container swap limits.";
        return "";
    }
}

public static class Download
{
    public static async Task ToFileAsync(string url, string destination, Action<string> log, Action<string> note)
    {
        log($"Downloading {url}");
        using var http = new HttpClient { Timeout = TimeSpan.FromMinutes(10) };
        http.DefaultRequestHeaders.UserAgent.ParseAdd("AegisOneCli-Installer");
        using var res = await http.GetAsync(url, HttpCompletionOption.ResponseHeadersRead);
        if (!res.IsSuccessStatusCode)
            throw new InstallerException($"Download failed ({(int)res.StatusCode}): {url}");

        var total = res.Content.Headers.ContentLength;
        var tmp = destination + ".download";
        await using (var src = await res.Content.ReadAsStreamAsync())
        await using (var dst = File.Create(tmp))
        {
            var buffer = new byte[81920];
            long read = 0;
            int n;
            var lastNote = DateTime.MinValue;
            while ((n = await src.ReadAsync(buffer)) > 0)
            {
                await dst.WriteAsync(buffer.AsMemory(0, n));
                read += n;
                if (DateTime.UtcNow - lastNote > TimeSpan.FromMilliseconds(200))
                {
                    note(total is > 0 ? $"{read * 100 / total.Value}% of {total.Value / 1048576.0:0.0} MB" : $"{read / 1048576.0:0.0} MB");
                    lastNote = DateTime.UtcNow;
                }
            }
        }

        var head = new byte[4];
        await using (var f = File.OpenRead(tmp)) _ = await f.ReadAsync(head);
        if (!(head[0] == 0x7f && head[1] == 'E' && head[2] == 'L' && head[3] == 'F'))
        {
            File.Delete(tmp);
            throw new InstallerException("The download is not a Linux executable.", url);
        }
        File.Move(tmp, destination, overwrite: true);
        note("download complete");
    }
}
