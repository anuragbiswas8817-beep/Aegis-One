"""Live panel board and live node status messages."""
import asyncio
from typing import Optional

import discord
from discord import app_commands
from discord.ext import tasks

from config import ADMINS, BRAND, PANEL, STATUS_REFRESH
from core import monitor
from core.panel import api, PanelError
from utils import emoji
from utils.store import ROOT, load, dump
from utils.ui import GREEN, RED, AMBER, BLUE, is_admin, reply

FILE = ROOT / "status.json"
state = load(FILE)
state.setdefault("messages", [])
state.setdefault("since", {})
LOCK = asyncio.Lock()


def size(value):
    value = float(value)
    for unit in ("B", "KB", "MB", "GB"):
        if value < 1024:
            break
        value /= 1024
    else:
        unit = "TB"
    return f"{value:.2f}".rstrip("0").rstrip(".") + f" {unit}"


def limit(value):
    return size(value) if value else "Unlimited"


def duration(seconds):
    days, rest = divmod(int(seconds), 86400)
    hours, rest = divmod(rest, 3600)
    minutes, seconds = divmod(rest, 60)
    parts = [f"{n}{u}" for n, u in ((days, "d"), (hours, "h"), (minutes, "m")) if n]
    return " ".join(parts + [f"{seconds}s"])


def clean(text):
    return str(text).replace("`", "ˋ")


def block(text):
    return f"```\n{clean(text)}\n```"


def em(name):
    """The bot's custom emoji plus a space, or nothing if it isn't uploaded."""
    found = emoji.get(name)
    return f"{found} " if found else ""


def mark(online):
    name = "online" if online else "offline"
    return f"{emoji.get(name) or ('🟢' if online else '🔴')} {name.title()}"


def row(name, text):
    return f"{em(name)}`{clean(text)}`"


def track_uptime(data):
    """Uptime is counted from the first time the bot saw something online."""
    since = state["since"]
    up = {"panel": data["panel"] != "offline"}
    up.update({f"node:{n['id']}": n["online"] for n in data["nodes"]})
    for key, online in up.items():
        if online:
            since.setdefault(key, data["time"])
        else:
            since.pop(key, None)


def up_for(key, now):
    start = state["since"].get(key)
    return duration(now - start) if start else "N/A"


def when(data):
    return f"Last updated: <t:{data['time']}:R>\nNext update <t:{data['time'] + STATUS_REFRESH}:R>"


def board(data, icon=None):
    online = data["panel"] != "offline"
    colour = {"online": BLUE, "error": AMBER, "offline": RED}[data["panel"]]
    top = discord.Embed(title=f"{em('status')}Panel Stats", description=when(data), colour=colour)
    top.set_author(name=f"{BRAND} Panel", icon_url=icon)
    known = lambda v: "Unknown" if v is None else v
    label = f"Panel - {mark(online)}" + (" (API error)" if data["panel"] == "error" else "")
    top.add_field(name=label, inline=False, value="\n".join((
        row("nodes", f"Nodes  : {len(data['nodes']) if data['nodes'] or online else 'Unknown'}"),
        row("servers", f"Servers: {known(data['servers'])}"),
        row("user", f"Users  : {known(data['users'])}"),
        row("time", f"Uptime : {up_for('panel', data['time'])}"))))

    nodes = discord.Embed(title=f"{em('nodes')}Nodes Stats", colour=colour)
    used, shown = len(top), 0
    for n in data["nodes"]:
        on = n["online"]
        cpu = f"{n['cpu']:.1f}%" if on else "N/A"
        value = "\n".join((
            row("ram", f"Memory : {size(n['memory']) if on else 'N/A'} / {limit(n['memory_limit'])}"),
            row("disk", f"Disk   : {size(n['disk']) if on else 'N/A'} / {limit(n['disk_limit'])}"),
            row("cpu", f"CPU    : {cpu}"),
            row("servers", f"Servers: {str(n['running']) + ' / ' + str(len(n['servers'])) if on else 'N/A'}"),
            row("time", f"Uptime : {up_for('node:' + str(n['id']), data['time'])}")))
        name = f"{em('server')}{n['name'][:100]} - {mark(on)}"
        used += len(name) + len(value)
        if used > 5500 or shown == 25:  # Discord's embed limits
            break
        nodes.add_field(name=name, value=value, inline=False)
        shown += 1
    if not data["nodes"]:
        nodes.description = "No node data right now."
    footer = f"Feather Manager | {BRAND}"
    if shown < len(data["nodes"]):
        footer += f" | {len(data['nodes']) - shown} more nodes not shown"
    nodes.set_footer(text=footer, icon_url=icon)
    nodes.timestamp = discord.utils.utcnow()
    return [top, nodes]


def node_card(data, node_id, show_servers, icon=None):
    n = next((x for x in data["nodes"] if x["id"] == node_id), None)
    if n is None:
        gone = data["panel"] == "online"
        text = "This node no longer exists on the panel." if gone else "The panel can't be read right now."
        return [discord.Embed(title=f"Node {node_id}", description=f"{text}\n{when(data)}", colour=AMBER)]
    on = n["online"]
    e = discord.Embed(title=f"{em('server')}{n['name'][:200]}", colour=GREEN if on else RED,
                      description=f"**Node ID: {n['id']} - Status:** {mark(on)}\n{when(data)}")
    e.add_field(name=f"{em('link')}FQDN", value=block(n["fqdn"]), inline=False)
    cores = f" ({n['cores']}c)" if n["cores"] else ""
    live = lambda v: v if on else "N/A"
    for name, value in (
            (f"{em('cpu')}CPU Usage{cores}", live(f"{n['cpu']:.2f}%")),
            (f"{em('ram')}Memory Usage", f"{live(size(n['memory']))} / {limit(n['memory_limit'])}"),
            (f"{em('disk')}Disk Usage", f"{live(size(n['disk']))} / {limit(n['disk_limit'])}"),
            (f"{em('ping')}Network ↑", live(size(n["tx"]))), (f"{em('ping')}Network ↓", live(size(n["rx"]))),
            (f"{em('ip')}Location", n["location"]),
            (f"{em('allservers')}Allocations", f"{n['allocations_used']} / {n['allocations']}"),
            (f"{em('servers')}Servers Running", live(f"{n['running']} / {len(n['servers'])}")),
            (f"{em('info')}Wings Version", n["version"])):
        e.add_field(name=name, value=block(value), inline=True)
    e.add_field(name=f"{em('time')}Uptime", value=block(up_for(f"node:{n['id']}", data["time"])), inline=False)
    if show_servers and n["servers"]:
        names = {"running": ("online", "🟢"), "offline": ("offline", "🔴")}
        lines, length = [], 0
        for name, status in sorted(n["servers"], key=lambda s: s[0].lower()):
            custom, fallback = names.get(status, ("starting", "🟡"))
            line = f"{emoji.get(custom) or fallback} `{clean(name[:32])}`"
            if length + len(line) > 950:
                lines.append(f"... and {len(n['servers']) - len(lines)} more")
                break
            lines.append(line)
            length += len(line) + 1
        e.add_field(name=f"{em('servers')}Servers", value="\n".join(lines), inline=False)
    e.set_footer(text=f"Feather Manager | {BRAND}", icon_url=icon)
    e.timestamp = discord.utils.utcnow()
    return [e]


def render(entry, data, icon):
    if entry["kind"] == "board":
        return board(data, icon)
    return node_card(data, entry["node"], entry.get("servers", False), icon)


def link_button():
    view = discord.ui.View(timeout=None)
    view.add_item(discord.ui.Button(label="Panel", url=PANEL, emoji=emoji.get("link") or None))
    return view


async def read():
    data = await monitor.snapshot()
    track_uptime(data)
    return data


def icon_of(bot):
    return bot.user.display_avatar.url if bot.user else None


async def refresh(bot):
    """Edits every tracked message from a single reading."""
    async with LOCK:
        if not state["messages"]:
            return
        data = await read()
        for entry in list(state["messages"]):
            message = bot.get_partial_messageable(entry["channel"]).get_partial_message(entry["message"])
            try:
                await message.edit(embeds=render(entry, data, icon_of(bot)))
            except discord.NotFound:  # message or channel was deleted
                state["messages"].remove(entry)
            except discord.HTTPException as error:
                print(f"Could not update status message {entry['message']}: {error}")
        dump(FILE, state)


async def publish(i, entry):
    """Posts a live message and replaces an older one of the same type in this channel."""
    async with LOCK:
        data = await read()
        try:
            message = await i.channel.send(embeds=render(entry, data, icon_of(i.client)), view=link_button())
        except discord.HTTPException:
            raise PanelError("I can't post here. Give me View Channel, Send Messages and Embed Links.")
        entry.update(channel=i.channel.id, message=message.id)
        same = lambda old: all(old.get(k) == entry.get(k) for k in ("channel", "kind", "node"))
        for old in [m for m in state["messages"] if same(m)]:
            state["messages"].remove(old)
            try:
                await i.client.get_partial_messageable(old["channel"]).get_partial_message(old["message"]).delete()
            except discord.HTTPException:
                pass
        state["messages"].append(entry)
        dump(FILE, state)


async def node_choices(i, current):
    if i.user.id not in ADMINS:
        return []
    try:
        nodes = (await api("GET", "application/nodes?per_page=100"))["data"]
    except PanelError:
        return []
    return [app_commands.Choice(name=f"{n['attributes']['name']} (ID {n['attributes']['id']})"[:100],
                                value=n["attributes"]["id"])
            for n in nodes if current.lower() in n["attributes"]["name"].lower()][:25]


@app_commands.command(description="[Staff] Post the live panel and node board here")
@app_commands.guild_only()
@is_admin()
async def livestatus(i: discord.Interaction):
    await i.response.defer(ephemeral=True)
    await publish(i, {"kind": "board"})
    await reply(i, f"Live board posted. It updates every {STATUS_REFRESH} seconds.", "Live status", GREEN, name="status")


@app_commands.command(description="[Staff] Post a live status card for one node here")
@app_commands.guild_only()
@app_commands.describe(node="Node to watch", servers="Also list server names (visible to the whole channel)")
@app_commands.autocomplete(node=node_choices)
@is_admin()
async def nodestatus(i: discord.Interaction, node: int, servers: Optional[bool] = False):
    await i.response.defer(ephemeral=True)
    try:
        await api("GET", f"application/nodes/{node}")
    except PanelError as error:
        if error.status == 404:
            raise PanelError("No node has that ID. Check /nodes or pick one from the list.")
        raise
    await publish(i, {"kind": "node", "node": node, "servers": bool(servers)})
    await reply(i, f"Live node card posted. It updates every {STATUS_REFRESH} seconds.", "Node status", GREEN, name="server")


@app_commands.command(description="[Staff] Stop and remove the live status messages in this channel")
@app_commands.guild_only()
@is_admin()
async def stopstatus(i: discord.Interaction):
    await i.response.defer(ephemeral=True)
    async with LOCK:
        here = [m for m in state["messages"] if m["channel"] == i.channel.id]
        for entry in here:
            state["messages"].remove(entry)
            try:
                await i.channel.get_partial_message(entry["message"]).delete()
            except discord.HTTPException:
                pass
        dump(FILE, state)
    await reply(i, f"Removed {len(here)} live message(s).", "Live status", name="status")


async def setup(bot):
    @tasks.loop(seconds=STATUS_REFRESH)
    async def update():
        try:
            await refresh(bot)
        except Exception as error:  # one bad cycle must not stop the loop
            print(f"Status update failed: {error!r}")

    @update.before_loop
    async def before():
        await bot.wait_until_ready()

    update.start()
    bot.status_task = update
    for command in (livestatus, nodestatus, stopstatus):
        bot.tree.add_command(command)
