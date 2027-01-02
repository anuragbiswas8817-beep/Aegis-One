# ╔══════════════════════════════════════════════════════════════════╗
# ║                 F E A T H E R   M A N A G E R                    ║
# ║            © 2026 TigerX Devs — All Rights Reserved              ║
# ║   discord  ──  https://discord.gg/C8qEjd9aCJ                     ║
# ║   youtube  ──  https://youtube.com/@TigerXDevs                   ║
# ║   github   ──  https://github.com/TigerXDev                      ║
# ╚══════════════════════════════════════════════════════════════════╝

import shlex, types
import discord
from discord import app_commands
from config import PREFIX, ADMINS
from core.services import user_servers
from utils.ui import card, RED

# replies to these go to DM, because they can hold emails or console text
PRIVATE = {"testmail", "verify", "account", "userinfo", "register", "createuser", "createserver", "link", "resetpassword", "console"}

def fake_interaction(bot, message, command):
    done = []
    async def send(content=None, **kw):
        done.append(True)
        kw.pop("ephemeral", None)
        if content:
            kw["content"] = content
        target = message.author if command.name in PRIVATE else message.channel
        return await target.send(**kw)
    async def defer(**kw):
        done.append(True)
    return types.SimpleNamespace(
        user=message.author, guild=message.guild, channel=message.channel, client=bot,
        created_at=message.created_at, command=command,
        response=types.SimpleNamespace(defer=defer, send_message=send, is_done=lambda: bool(done)),
        followup=types.SimpleNamespace(send=send))

async def convert(bot, param, raw):
    if raw is None:
        return None
    kind = param.type
    if kind == discord.AppCommandOptionType.user:
        return await bot.fetch_user(int(raw.strip("<@!>")))
    if kind == discord.AppCommandOptionType.integer:
        value = int(raw)
        if (param.min_value is not None and value < param.min_value) or (
                param.max_value is not None and value > param.max_value):
            raise ValueError
        return value
    if kind == discord.AppCommandOptionType.boolean:
        if raw.lower() not in ("yes", "no", "true", "false", "on", "off"):
            raise ValueError
        return raw.lower() in ("yes", "true", "on")
    if param.choices:
        if raw.lower() not in [c.value for c in param.choices]:
            raise ValueError
        return raw.lower()
    if param.max_value is not None and len(raw) > param.max_value:
        raise ValueError
    return raw

def usage(command):
    parts = [f"<{p.name}>" if p.required else f"[{p.name}]" for p in command.parameters]
    return f"`{PREFIX}{command.name} {' '.join(parts)}`"

async def run(bot, message):
    if message.author.bot or not message.content.startswith(PREFIX):
        return
    name, _, rest = message.content[len(PREFIX):].partition(" ")
    command = bot.tree.get_command(name.lower())
    if command is None:
        return
    i = fake_interaction(bot, message, command)
    try:
        if command.name in PRIVATE and message.guild:
            try:
                await message.delete()
            except discord.HTTPException:
                pass
        if command.guild_only and not message.guild:
            return await message.channel.send(view=card("Server only", "Use this in a server.", RED))
        if command.description.startswith("[Staff]") and message.author.id not in ADMINS:
            raise app_commands.CheckFailure()
        params = command.parameters
        try:
            args = shlex.split(rest)
        except ValueError:
            args = rest.split()
        added = 0
        text_last = command.name in ("console", "rename")
        if params and params[0].name == "server" and (text_last or len(args) < sum(p.required for p in params)):
            servers = await user_servers(message.author.id)
            if len(servers) == 1 and args[:1] != [servers[0]["identifier"]]:
                args.insert(0, servers[0]["identifier"])
                added = 1
        if command.name == "createserver" and len(args) > 3 and "@" not in args[3]:
            args.insert(3, None)  # no email given
        if params and params[-1].name in ("command", "new_name") and len(args) > len(params):
            skip = len(params) - 1 - added
            args[len(params) - 1:] = [rest.split(None, skip)[-1] if skip else rest]
        if len(args) > len(params) or len(args) < sum(p.required for p in params):
            return await i.followup.send(view=card("Usage", usage(command), RED))
        try:
            values = {p.name: await convert(bot, p, a) for p, a in zip(params, args)}
        except (ValueError, discord.NotFound):
            return await i.followup.send(view=card("Usage", usage(command), RED))
        for check in command.checks:
            if not await discord.utils.maybe_coroutine(check, i):
                raise app_commands.CheckFailure()
        await command.callback(i, **values)
        bot.dispatch("app_command_completion", i, command)
    except Exception as error:
        try:
            await bot.tree.on_error(i, error)
        except discord.Forbidden:
            await message.channel.send("I can't DM you. Open your DMs and try again.")

async def setup(bot):
    async def on_message(message):
        await run(bot, message)
    bot.event(on_message)
