namespace AegisOneCli.Installer.Core;

/// <summary>Filesystem locations shared with install.bash. Both installers must agree on these.</summary>
public static class InstallerPaths
{
    /// <summary>
    /// /var/www/aegisone on Linux (shared with install.bash). On macOS and Windows (Docker Desktop) the
    /// panel lives in the user's home: ~/AegisOne. AEGISONE_HOME overrides both.
    /// </summary>
    public static readonly string PanelRoot = ResolveRoot();
    public static readonly string LogFile = PanelRoot + "/install.log";
    public static readonly string ConfigFile = PanelRoot + "/.aegisone.conf";
    public static readonly string ComposeFile = PanelRoot + "/docker-compose.yml";
    public static readonly string EnvFile = PanelRoot + "/.env";
    public static readonly string InstallModeFile = PanelRoot + "/.install_mode";
    public static readonly string InstalledMarker = PanelRoot + "/.installed";
    public static readonly string BackupDir = PanelRoot + "/backups";

    /// <summary>
    /// macOS or Windows: panel only, through Docker Desktop. AEGISONECLI_DESKTOP_MODE=1 forces it on Linux
    /// (testing the desktop flow in CI; pair it with AEGISONE_HOME).
    /// </summary>
    public static bool Desktop => OperatingSystem.IsMacOS() || OperatingSystem.IsWindows()
                                  || Environment.GetEnvironmentVariable("AEGISONECLI_DESKTOP_MODE") == "1";

    private static string ResolveRoot()
    {
        var custom = Environment.GetEnvironmentVariable("AEGISONE_HOME");
        if (!string.IsNullOrWhiteSpace(custom)) return Path.GetFullPath(custom).TrimEnd('/', '\\').Replace('\\', '/');
        if (OperatingSystem.IsLinux()) return "/var/www/aegisone";
        return Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.UserProfile), "AegisOne").Replace('\\', '/');
    }

    public const string WingsConfigDir = "/etc/aegisone";
    public const string LetsEncryptLive = "/etc/letsencrypt/live";
    public const string SelfSignedDir = "/etc/aegisone/certs";

    public const string NginxSite = "/etc/nginx/sites-available/aegisone";
    public const string NginxSiteEnabled = "/etc/nginx/sites-enabled/aegisone";
    public const string ApacheSite = "/etc/apache2/sites-available/aegisone.conf";

    public const string RawGitHub = "https://raw.githubusercontent.com/anuragbiswas8817-beep/Aegis-One/refs/heads";
    public const string BashInstallerUrl = "https://raw.githubusercontent.com/anuragbiswas8817-beep/Aegis-One/main/panel/installer/install.bash";

    public const int DefaultPanelPort = 4831;
}

public static class Unix
{
    /// <summary>chmod that is a no-op on Windows.</summary>
    public static void Chmod(string path, UnixFileMode mode)
    {
        if (!OperatingSystem.IsWindows()) File.SetUnixFileMode(path, mode);
    }
}
