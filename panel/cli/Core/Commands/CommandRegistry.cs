using System.CommandLine;
using Microsoft.Extensions.DependencyInjection;
using Microsoft.Extensions.Logging;
using AegisOneCli.Core.Configuration;
using AegisOneCli.Core.Api;
using AegisOneCli.Commands.Server;
using AegisOneCli.Commands.Config;
using AegisOneCli.Commands.Migrate;
using AegisOneCli.Commands.OAuth2;
using AegisOneCli.Commands.Account;
using AegisOneCli.Commands.Update;
using AegisOneCli.Commands.Install;

namespace AegisOneCli.Core.Commands;

public interface ICommandModule
{
    string Name { get; }
    string Description { get; }
    Command CreateCommand(IServiceProvider serviceProvider);
}

public class CommandRegistry
{
    private readonly List<ICommandModule> _modules;
    private readonly IServiceProvider _serviceProvider;

    public CommandRegistry(IServiceProvider serviceProvider)
    {
        _serviceProvider = serviceProvider;
        _modules = new List<ICommandModule>();
        RegisterModules();
    }

    private void RegisterModules()
    {
        // Register all command modules
        _modules.Add(new ServerCommandModule());
        _modules.Add(new AccountCommandModule());
        _modules.Add(new ConfigCommandModule());
        _modules.Add(new MigrateCommandModule());
        _modules.Add(new OAuth2CommandModule());
        _modules.Add(new UpdateCommandModule());
        _modules.Add(new InstallCommandModule());
    }

    public RootCommand CreateRootCommand()
    {
        var rootCommand = new RootCommand("AegisOneCli - Advanced AegisOne CLI tool");
        
        foreach (var module in _modules)
        {
            try
            {
                var command = module.CreateCommand(_serviceProvider);
                rootCommand.AddCommand(command);
            }
            catch (Exception ex)
            {
                var logger = _serviceProvider.GetRequiredService<ILogger<CommandRegistry>>();
                logger.LogError(ex, "Failed to create command for module {ModuleName}", module.Name);
            }
        }

        return rootCommand;
    }

    public void RegisterModule(ICommandModule module)
    {
        _modules.Add(module);
    }
}
