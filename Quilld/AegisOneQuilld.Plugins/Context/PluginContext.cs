using AegisOneQuilld.Plugins.Events;
using AegisOneQuilld.Plugins.Host;
using AegisOneQuilld.Plugins.Metadata;
using AegisOneQuilld.Plugins.Routing;
using Microsoft.Extensions.DependencyInjection;
using Microsoft.Extensions.Logging;

namespace AegisOneQuilld.Plugins.Context;

/// <summary>Host-provided context passed to <see cref="Abstractions.IPlugin.Configure"/>.</summary>
public sealed class PluginContext
{
    public required PluginMetadata Metadata { get; init; }
    public required IServiceCollection Services { get; init; }
    public required IEventBus Events { get; init; }
    public required IRouteRegistry Routes { get; init; }
    public required ILogger Logger { get; init; }

    /// <summary>Curated host facades. Null only in unit tests that construct a minimal context.</summary>
    public IPluginHost? Host { get; init; }

    /// <summary>Plugin-specific settings from manifest + host config (may be empty).</summary>
    public IReadOnlyDictionary<string, object?> Settings { get; init; } =
        new Dictionary<string, object?>();
}
