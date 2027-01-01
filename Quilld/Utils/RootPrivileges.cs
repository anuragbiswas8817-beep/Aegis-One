using System.Runtime.InteropServices;

namespace AegisOneQuilld.Utils;

/// <summary>
/// AegisOneWings-style privilege check. Production uses Docker, bind-mounts,
/// fusequota, and system paths under /etc and /var that requires root.
/// </summary>
public static class RootPrivileges
{
    public const string Hint =
        """
        AegisOneQuilld must run as root.

        It talks to the Docker daemon, bind-mounts WebSpace volumes, and writes
        /etc/aegisonequilld, /var/lib/aegisonequilld, and /var/log/aegisonequilld.

          sudo quilld configure
          sudo systemctl enable --now aegisonequilld

        Do not run the node as a regular user.
        """;

    public static bool IsRoot()
    {
        if (OperatingSystem.IsWindows())
            return true;

        try
        {
            return GetEffectiveUserId() == 0;
        }
        catch
        {
            return false;
        }
    }

    public static bool RequiresRoot(string? configPath)
    {
        if (OperatingSystem.IsWindows())
            return false;

        if (string.IsNullOrWhiteSpace(configPath))
            return true;

        return global::AegisOneQuilld.Utils.Config.Config.IsSystemDefaultPath(configPath);
    }

    [DllImport("libc", EntryPoint = "geteuid", SetLastError = false)]
    private static extern uint GetEffectiveUserId();
}
