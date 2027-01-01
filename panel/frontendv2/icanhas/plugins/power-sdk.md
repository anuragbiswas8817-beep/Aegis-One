# Power SDK (`window.AegisOne`)

Runtime host API for plugins - events, cancellable actions, toasts, modals, search, shortcuts. Source: `frontendv2/src/lib/plugin-sdk/` (host version 2). HTML overview: [`../plugin-power.html`](../plugin-power.html).

## When to use it

| Need                        | Prefer         |
| --------------------------- | -------------- |
| Card on an existing page    | `widgets.json` |
| Nav + page                  | `sidebar.json` |
| Colors                      | `theme.json`   |
| Replace chrome              | `ui.json`      |
| Guard kill / wrap file save | **`actions`**  |
| React to route / session    | **`events`**   |
| PHP hooks / REST            | backend routes |

## Boot

`Frontend/index.js` - wait for the host; it is not always there on the first tick.

```js
(function () {
    function boot() {
        var AEGISONE = window.AegisOne;
        if (!AEGISONE || !AEGISONE.events) return setTimeout(boot, 50);

        AEGISONE.actions.register('aegisone:server:power', {
            id: 'myplugin.guard-kill',
            priority: 100,
            handler: async function (ctx, next) {
                if (ctx.action === 'kill' && !confirm('Kill this server?')) {
                    ctx.cancel('aborted');
                    return;
                }
                await next();
            },
        });
    }
    boot();
})();
```

Always `await next()` unless you cancel. Feature-detect namespaces (`AEGISONE.ui && AEGISONE.ui.modal`) when targeting older panels.

## Namespaces

`events`, `actions`, `theme`, `api`, `toast`, `navigate`, `context`, `ui.modal`, `search`, `shortcuts`.

## Events

`aegisone:host:ready`, `aegisone:route:change`, `aegisone:page:mount` / `unmount`, `aegisone:theme:change`, `aegisone:uipack:change`, `aegisone:session:change`, `aegisone:server:context`, `aegisone:server:power:result`, `aegisone:server:console:ready`, `aegisone:files:saved` / `selection`, `aegisone:api:error`.

## Actions

`aegisone:server:power`, `aegisone:files:save` / `upload`, `aegisone:nav:push`, `aegisone:form:submit`, `aegisone:ui:confirm`, `aegisone:api:request`, `aegisone:search:query`, `aegisone:shortcut:invoke`, `aegisone:data:action`.

DOM opt-in:

```html
<button type="button" data-aegisone-action="aegisone:data:action" data-aegisone-payload='{"op":"ping"}'>Ping</button>
```

## Iframes

Same-origin widgets talk over `postMessage` (`aegisone-bus` with `emit` / `on` / `off` / `runAction`). Also `aegisone-ready`, `aegisone-navigate`, `aegisone-toast`.

Slots you will see: `shell.*`, `shell.topbar-actions`, `shell.user-menu`, `toolbar.server-header`, `toolbar.server-console`, `toolbar.vds-header`, `toolbar.vds-console`, `drawer.global`, `modal.global`.

## Real plugins (lighter than full SDK)

- **discordplus** - waits for `AEGISONE.api`, polls status, overlays a link. Often no `actions`.
- **billingreferrals** - DOM hooks on `/auth/register`.
- **widgetbot** - loads a third-party embed after `waitForAPI()`.

## Debug

In DevTools: `window.AegisOne`. If undefined, host not mounted or script failed. Log `aegisone:host:ready` first. Kill goes through `aegisone:server:power` (and often `aegisone:ui:confirm`).

## Related

[themes.md](./themes.md) · [ui-packs.md](./ui-packs.md) · [frontend.md](./frontend.md)
