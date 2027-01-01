using System.Diagnostics;
using System.Text;
using AegisOneQuilld.Utils;
using AegisOneQuilld.Utils.Config;

namespace AegisOneQuilld.Commands;

public sealed class ServiceInstallResult
{
    public bool Installed { get; init; }
    public bool Enabled { get; init; }
    public bool Started { get; init; }
    public string? UnitPath { get; init; }
    public string? Message { get; init; }
}

/// <summary>
/// Installs and enables the <c>aegisonequilld</c> systemd unit on Linux.
/// </summary>
public static class SystemdServiceInstaller
{
    public const string ServiceName = "aegisonequilld";
    public const string UnitFileName = "aegisonequilld.service";
    public const string DefaultUnitPath = "/etc/systemd/system/aegisonequilld.service";

    public static bool CanInstall() =>
        OperatingSystem.IsLinux() && RootPrivileges.IsRoot();

    public static ServiceInstallResult Install(Config config)
    {
        if (!OperatingSystem.IsLinux())
        {
            return new ServiceInstallResult
            {
                Message = "Systemd install is only supported on Linux.",
            };
        }

        if (!RootPrivileges.IsRoot())
        {
            return new ServiceInstallResult
            {
                Message = "Systemd install requires root. Re-run with sudo quilld configure …",
            };
        }

        var executable = ResolveExecutablePath();
        if (executable is null)
        {
            return new ServiceInstallResult
            {
                Message = "Could not locate aegisonequilld binary. Publish first: dotnet publish -c Release -o /usr/local/lib/aegisonequilld",
            };
        }

        if (Path.GetFileName(executable).Equals("dotnet", StringComparison.OrdinalIgnoreCase))
        {
            return new ServiceInstallResult
            {
                Message = "Cannot install a dotnet-run service. Publish a Release build first.",
            };
        }

        var unitPath = DefaultUnitPath;
        var unit = BuildUnitFile(executable, config.FilePath);

        Directory.CreateDirectory(Path.GetDirectoryName(unitPath)!);
        File.WriteAllText(unitPath, unit, Encoding.UTF8);

        RunSystemctl("daemon-reload");
        var enabled = RunSystemctl("enable", ServiceName) == 0;
        var started = RunSystemctl("restart", ServiceName) == 0;

        return new ServiceInstallResult
        {
            Installed = true,
            Enabled = enabled,
            Started = started,
            UnitPath = unitPath,
            Message = started
                ? "Service installed and started."
                : "Service installed check journalctl -u aegisonequilld.",
        };
    }

    public static string? ResolveExecutablePath()
    {
        var processPath = Environment.ProcessPath;
        if (!string.IsNullOrWhiteSpace(processPath) && File.Exists(processPath))
        {
            if (!Path.GetFileName(processPath).Equals("dotnet", StringComparison.OrdinalIgnoreCase))
                return Path.GetFullPath(processPath);
        }

        foreach (var name in new[] { "aegisonequilld", "AegisOneQuilld" })
        {
            var published = Path.Combine(AppContext.BaseDirectory, name);
            if (File.Exists(published))
                return Path.GetFullPath(published);
        }

        return FindOnPath("aegisonequilld") ?? FindOnPath("quilld") ?? FindOnPath("AegisOneQuilld");
    }

    private static string BuildUnitFile(string executable, string configPath)
    {
        var sb = new StringBuilder();
        sb.AppendLine("[Unit]");
        sb.AppendLine("Description=AegisOneQuilld Web Node Daemon");
        sb.AppendLine("Documentation=https://github.com/anuragbiswas8817-beep/Aegis-One");
        sb.AppendLine("After=docker.service network-online.target");
        sb.AppendLine("Wants=network-online.target");
        sb.AppendLine("Requires=docker.service");
        sb.AppendLine();
        sb.AppendLine("[Service]");
        sb.AppendLine("Type=simple");
        sb.AppendLine("User=root");
        sb.AppendLine("WorkingDirectory=/etc/aegisonequilld");
        sb.AppendLine($"ExecStart={Quote(executable)} --config {Quote(configPath)}");
        sb.AppendLine("Restart=on-failure");
        sb.AppendLine("RestartSec=5");
        sb.AppendLine("Environment=DOTNET_ENVIRONMENT=Production");
        sb.AppendLine();
        sb.AppendLine("[Install]");
        sb.AppendLine("WantedBy=multi-user.target");
        return sb.ToString();
    }

    private static string Quote(string value) =>
        value.Contains(' ') ? $"\"{value}\"" : value;

    private static int RunSystemctl(params string[] args)
    {
        try
        {
            return RunCommand("systemctl", args);
        }
        catch (Exception ex)
        {
            ColoredConsole.WriteLine($"&eWarning:&r &7systemctl failed: {ex.Message}&r");
            return 1;
        }
    }

    private static int RunCommand(string fileName, params string[] args)
    {
        using var process = new Process
        {
            StartInfo = new ProcessStartInfo
            {
                FileName = fileName,
                RedirectStandardOutput = true,
                RedirectStandardError = true,
                UseShellExecute = false,
            },
        };

        foreach (var arg in args)
            process.StartInfo.ArgumentList.Add(arg);

        process.Start();
        process.WaitForExit();
        return process.ExitCode;
    }

    private static string? FindOnPath(string name)
    {
        var pathEnv = Environment.GetEnvironmentVariable("PATH");
        if (string.IsNullOrWhiteSpace(pathEnv))
            return null;

        foreach (var dir in pathEnv.Split(':', StringSplitOptions.RemoveEmptyEntries | StringSplitOptions.TrimEntries))
        {
            var candidate = Path.Combine(dir, name);
            if (File.Exists(candidate))
                return Path.GetFullPath(candidate);
        }

        return null;
    }
}
