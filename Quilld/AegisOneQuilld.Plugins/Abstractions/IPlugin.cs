using AegisOneQuilld.Plugins.Context;
using AegisOneQuilld.Plugins.Metadata;

namespace AegisOneQuilld.Plugins.Abstractions;

/// <summary>
/// Entry point for a AegisOneQuilld plugin. Implement this and deploy to
/// <c>&lt;plugins-dir&gt;/&lt;plugin-id&gt;/</c>.
/// </summary>
public interface IPlugin
{
    PluginMetadata Metadata { get; }

    /// <summary>Called once during host startup.</summary>
    void Configure(PluginContext context);
}
