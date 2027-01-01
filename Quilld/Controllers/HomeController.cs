using AegisOneQuilld.Utils.Config;
using AegisOneQuilld.Utils.Startup;
using AegisOneQuilld.Utils.Web;
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;

namespace AegisOneQuilld.Controllers;

/// <summary>
/// Root landing page for the daemon HTTP surface.
/// </summary>
public sealed class HomeController : ControllerBase
{
    /// <summary>Serves the main page at <c>/</c>.</summary>
    [AllowAnonymous]
    [HttpGet("/")]
    [Produces("text/html")]
    public ContentResult Index([FromServices] Config config) =>
        Content(HomePage.Render(config.AppName, StartupBanner.Version, config.Api.Docs.Enabled), "text/html");
}
