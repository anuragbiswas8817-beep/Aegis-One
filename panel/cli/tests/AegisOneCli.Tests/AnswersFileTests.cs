using AegisOneCli.Installer.Core;

namespace AegisOneCli.Tests;

public class AnswersFileTests
{
    [Fact]
    public void Json_with_aliases_booleans_and_access_names()
    {
        using var dir = new TempDir();
        var path = dir.File("answers.json", """
            { "access": "nginx", "domain": "panel.example.com", "ssl": true, "accept_terms": false,
              "AEGISONE_EMAIL": "admin@example.com", "nested": { "ignored": 1 }, "nothing": null }
            """);
        var a = AnswersFile.Parse(path);
        Assert.Equal("2", a["AEGISONE_ACCESS_METHOD"]);
        Assert.Equal("panel.example.com", a["AEGISONE_DOMAIN"]);
        Assert.Equal("yes", a["AEGISONE_SSL"]);
        Assert.Equal("no", a["AEGISONE_ACCEPT_TERMS"]);
        Assert.Equal("admin@example.com", a["AEGISONE_EMAIL"]);
        Assert.Equal(5, a.Count); // nested objects and nulls are dropped
    }

    [Theory]
    [InlineData("cloudflare", "1")]
    [InlineData("tunnel", "1")]
    [InlineData("apache2", "3")]
    [InlineData("direct", "4")]
    [InlineData("ip", "4")]
    [InlineData("2", "2")]
    public void Access_names_map_to_menu_numbers(string value, string expected)
    {
        using var dir = new TempDir();
        var a = AnswersFile.Parse(dir.File("answers.env", $"access={value}\n"));
        Assert.Equal(expected, a["AEGISONE_ACCESS_METHOD"]);
    }

    [Fact]
    public void Key_value_lines_with_comments_and_quotes()
    {
        using var dir = new TempDir();
        var path = dir.File("answers.env", "# install answers\n\nproxy_channel=nightly\nAEGISONE_DOMAIN=\"panel.example.com\"\nnest_public_host='db.example.com'\nAEGISONECLI_NO_ANIMATION=1\n");
        var a = AnswersFile.Parse(path);
        Assert.Equal("nightly", a["AEGISONE_PROXY_CHANNEL"]);
        Assert.Equal("panel.example.com", a["AEGISONE_DOMAIN"]);
        Assert.Equal("db.example.com", a["AEGISONE_NEST_PUBLIC_HOST"]);
        Assert.Equal("1", a["AEGISONECLI_NO_ANIMATION"]);
    }

    [Fact]
    public void Unknown_key_is_an_error_with_a_hint()
    {
        using var dir = new TempDir();
        var ex = Assert.Throws<InstallerException>(() => AnswersFile.Parse(dir.File("answers.env", "colour=blue\n")));
        Assert.Contains("colour", ex.Message);
        Assert.NotNull(ex.Hint);
    }

    [Fact]
    public void Line_without_equals_is_an_error()
    {
        using var dir = new TempDir();
        Assert.Throws<InstallerException>(() => AnswersFile.Parse(dir.File("answers.env", "just words\n")));
    }

    [Fact]
    public void Broken_json_and_missing_file_are_errors()
    {
        using var dir = new TempDir();
        Assert.Throws<InstallerException>(() => AnswersFile.Parse(dir.File("answers.json", "{ \"access\": ")));
        Assert.Throws<InstallerException>(() => AnswersFile.Parse(dir.File("missing.json")));
    }
}
