using Newtonsoft.Json.Linq;

namespace AegisOneCli.Installer.Core;

/// <summary>
/// `--answers file`: every question the installer asks, answered up front. Accepts JSON
/// ({"access":"nginx","domain":"panel.example.com"}) or KEY=VALUE lines. Keys are the AEGISONE_* names
/// install.bash uses, or the short names below. Values already in the environment win.
/// </summary>
public static class AnswersFile
{
    private static readonly Dictionary<string, string> Aliases = new(StringComparer.OrdinalIgnoreCase)
    {
        ["access"] = "AEGISONE_ACCESS_METHOD",
        ["domain"] = "AEGISONE_DOMAIN",
        ["ssl"] = "AEGISONE_SSL",
        ["email"] = "AEGISONE_EMAIL",
        ["system_upgrade"] = "AEGISONE_SYSTEM_UPGRADE",
        ["panel_mode"] = "AEGISONE_PANEL_MODE",
        ["cloudflare_mode"] = "AEGISONE_CF_MODE",
        ["cloudflare_api_key"] = "AEGISONE_API_KEY",
        ["cloudflare_hostname"] = "AEGISONE_HOSTNAME",
        ["tunnel_token"] = "AEGISONE_TUNNEL_TOKEN",
        ["wings_method"] = "AEGISONE_WINGS_METHOD",
        ["wings_channel"] = "AEGISONE_WINGS_CHANNEL",
        ["wings_skip_configure"] = "AEGISONE_WINGS_SKIP_CONFIGURE",
        ["quilld_channel"] = "AEGISONE_QUILLD_CHANNEL",
        ["tail_channel"] = "AEGISONE_TAIL_CHANNEL",
        ["tail_token"] = "AEGISONE_TAIL_TOKEN",
        ["tail_bind"] = "AEGISONE_TAIL_BIND",
        ["panel_url"] = "AEGISONE_PANEL_URL",
        ["proxy_channel"] = "AEGISONE_PROXY_CHANNEL",
        ["proxy_config"] = "AEGISONE_PROXY_CONFIG",
        ["accept_terms"] = "AEGISONE_ACCEPT_TERMS",
        ["nest_channel"] = "AEGISONE_NEST_CHANNEL",
        ["nest_public_host"] = "AEGISONE_NEST_PUBLIC_HOST",
        ["admin_username"] = "AEGISONE_ADMIN_USERNAME",
        ["admin_email"] = "AEGISONE_ADMIN_EMAIL",
        ["admin_password"] = "AEGISONE_ADMIN_PASSWORD",
        ["admin_first_name"] = "AEGISONE_ADMIN_FIRST_NAME",
        ["admin_last_name"] = "AEGISONE_ADMIN_LAST_NAME",
        ["panel_name"] = "AEGISONE_PANEL_NAME",
        ["panel_timezone"] = "AEGISONE_PANEL_TIMEZONE",
        ["panel_support_url"] = "AEGISONE_PANEL_SUPPORT_URL",
        ["panel_features"] = "AEGISONE_PANEL_FEATURES",
        ["registration"] = "AEGISONE_REGISTRATION",
    };

    /// <summary>install.bash menu numbers for AEGISONE_ACCESS_METHOD.</summary>
    private static readonly Dictionary<string, string> AccessValues = new(StringComparer.OrdinalIgnoreCase)
    {
        ["cloudflare"] = "1", ["tunnel"] = "1", ["nginx"] = "2", ["apache"] = "3", ["apache2"] = "3", ["direct"] = "4", ["ip"] = "4",
    };

    public static IReadOnlyDictionary<string, string> Parse(string path)
    {
        if (!File.Exists(path)) throw new InstallerException($"Answers file not found: {path}");
        var text = File.ReadAllText(path);
        var pairs = new Dictionary<string, string>(StringComparer.OrdinalIgnoreCase);

        if (text.TrimStart().StartsWith('{'))
        {
            JObject json;
            try { json = JObject.Parse(text); }
            catch (Newtonsoft.Json.JsonException ex) { throw new InstallerException($"{path} is not valid JSON: {ex.Message}"); }
            foreach (var (key, value) in json)
                if (value is { Type: not JTokenType.Null and not JTokenType.Object and not JTokenType.Array })
                    pairs[key] = value.Type == JTokenType.Boolean ? (value.Value<bool>() ? "yes" : "no") : value.ToString();
        }
        else
        {
            foreach (var raw in text.Split('\n'))
            {
                var line = raw.Trim();
                if (line.Length == 0 || line.StartsWith('#')) continue;
                var i = line.IndexOf('=');
                if (i <= 0) throw new InstallerException($"{path}: expected KEY=VALUE, got '{line}'");
                pairs[line[..i].Trim()] = line[(i + 1)..].Trim().Trim('"', '\'');
            }
        }

        var result = new Dictionary<string, string>();
        foreach (var (key, value) in pairs)
        {
            var name = Aliases.TryGetValue(key, out var alias) ? alias : key.ToUpperInvariant();
            if (!name.StartsWith("AEGISONE_") && name is not "AEGISONECLI_NO_ANIMATION")
                throw new InstallerException($"{path}: unknown answer '{key}'.",
                    $"Use AEGISONE_* names or: {string.Join(", ", Aliases.Keys)}");
            result[name] = name == "AEGISONE_ACCESS_METHOD" && AccessValues.TryGetValue(value, out var n) ? n : value;
        }
        return result;
    }

    /// <summary>Exports the answers as environment variables (also seen by install.bash when it is called).</summary>
    public static int Apply(string path)
    {
        var applied = 0;
        foreach (var (key, value) in Parse(path))
        {
            if (Environment.GetEnvironmentVariable(key) is { Length: > 0 }) continue;
            Environment.SetEnvironmentVariable(key, value);
            applied++;
        }
        return applied;
    }
}
