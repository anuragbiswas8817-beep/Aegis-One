using AegisOneQuilld.Plugins.Abstractions;
using AegisOneQuilld.Plugins.Events;
using AegisOneQuilld.Plugins.Metadata;
using System.Runtime.Loader;

namespace AegisOneQuilld.Utils.Plugins;

public sealed class LoadedPlugin
{
    public required IPlugin Instance { get; init; }
    public required System.Reflection.Assembly Assembly { get; init; }
    public required string Directory { get; init; }
    public required string AssemblyPath { get; init; }
    public PluginManifest? Manifest { get; init; }
    public AegisOneQuilld.Plugins.Context.PluginContext? Context { get; set; }
    public AssemblyLoadContext? LoadContext { get; set; }
    public OwningEventBus? OwnedEvents { get; set; }
    public PluginMetadata EffectiveMetadata { get; set; } = null!;

    public string DisplayName => Instance.Metadata.Name;
    public string DisplayVersion => Instance.Metadata.Version;
}
