using AegisOneQuilld.Utils.SystemInfo;

namespace AegisOneQuilld.Tests.SystemInfo;

public class DaemonSelfUpdaterTests
{
    [Fact]
    public async Task ApplyAsync_RejectsDisableChecksum()
    {
        var result = await DaemonSelfUpdater.ApplyAsync(
            new DaemonSelfUpdater.SelfUpdateRequest(DisableChecksum: true),
            logger: null);
        Assert.False(result.Success);
        Assert.Contains("disable_checksum", result.Message, StringComparison.OrdinalIgnoreCase);
    }

    [Fact]
    public async Task ApplyAsync_RejectsDisallowedUrlSource()
    {
        var result = await DaemonSelfUpdater.ApplyAsync(
            new DaemonSelfUpdater.SelfUpdateRequest(
                Source: "url",
                Url: "https://evil.example/bin",
                Sha256: new string('a', 64)),
            logger: null);
        Assert.False(result.Success);
    }

    [Fact]
    public async Task ApplyAsync_RejectsUrlSourceWithoutSha()
    {
        var result = await DaemonSelfUpdater.ApplyAsync(
            new DaemonSelfUpdater.SelfUpdateRequest(
                Source: "url",
                Url: "https://github.com/anuragbiswas8817-beep/Aegis-One/releases/download/v1/AegisOneQuilld"),
            logger: null);
        Assert.False(result.Success);
        Assert.Contains("sha256", result.Message, StringComparison.OrdinalIgnoreCase);
    }

    [Fact]
    public void IsAllowedDownloadUrl_AcceptsGithubHostsOnly()
    {
        Assert.True(DaemonSelfUpdater.IsAllowedDownloadUrl(
            "https://github.com/anuragbiswas8817-beep/Aegis-One/releases/download/v1/x"));
        Assert.True(DaemonSelfUpdater.IsAllowedDownloadUrl(
            "https://objects.githubusercontent.com/github-production-release-asset/1"));
        Assert.False(DaemonSelfUpdater.IsAllowedDownloadUrl("http://github.com/x"));
        Assert.False(DaemonSelfUpdater.IsAllowedDownloadUrl("https://evil.example/x"));
    }

    [Fact]
    public void IsAllowedRepo_RestrictsOwnerAndName()
    {
        Assert.True(DaemonSelfUpdater.IsAllowedRepo(null, null));
        Assert.True(DaemonSelfUpdater.IsAllowedRepo("anuragbiswas8817-beep", "aegisonequilld"));
        Assert.False(DaemonSelfUpdater.IsAllowedRepo("evil", "aegisonequilld"));
        Assert.False(DaemonSelfUpdater.IsAllowedRepo("anuragbiswas8817-beep", "malware"));
    }
}
