# ╔══════════════════════════════════════════════════════════════════╗
# ║                 F E A T H E R   M A N A G E R                    ║
# ║            © 2026 TigerX Devs — All Rights Reserved              ║
# ║   discord  ──  https://discord.gg/C8qEjd9aCJ                     ║
# ║   youtube  ──  https://youtube.com/@TigerXDevs                   ║
# ║   github   ──  https://github.com/TigerXDev                      ║
# ║   Adapted for the AegisOne panel API (/api/admin/*,            ║
# ║   /api/user/servers/{uuidShort}/*)                              ║
# ╚══════════════════════════════════════════════════════════════════╝

import asyncio, time
from discord import app_commands
from discord.ext import tasks
from config import BRAND
from core.panel import api, PanelError
from utils.store import expiry, links, dump, EXPIRY, panel_id
from utils.ui import *
from utils import mail

LOCK = asyncio.Lock()  # stops /renew and the expiry check overlapping

@app_commands.command(description="Show when your servers expire")
async def myexpiry(i: discord.Interaction):
    await i.response.defer(ephemeral=True)
    lines = [f"Server ID {sid}: <t:{int(e['until'])}:F>" for sid, e in expiry.items() if e["owner"] == i.user.id]
    await reply(i, "\n".join(lines) or "No expiry dates on your account.", "Renewals")

@app_commands.command(description="[Staff] Add days to a server after payment")
@is_admin()
async def renew(i: discord.Interaction, server_id: int, days: app_commands.Range[int, 1, 365] = 30):
    await i.response.defer(ephemeral=True)
    async with LOCK:
        server = await api("GET", f"admin/servers/{server_id}")
        owner = next((int(d) for d in links if panel_id(d) == server.get("owner_id")), 0)
        entry = dict(expiry.get(str(server_id)) or {"until": 0, "suspended": False, "owner": owner})
        entry["until"] = max(entry["until"], time.time()) + days * 86400
        if entry["suspended"]:  # only lift suspensions that expiry caused
            await api("POST", f"admin/servers/{server_id}/unsuspend")
            entry["suspended"] = False
        expiry[str(server_id)] = entry  # saved only after the panel call worked
        dump(EXPIRY, expiry)
    await mail.notify(entry["owner"], "Server renewed", [
        ("Server", server["name"]), ("Days added", days), ("New expiry date", mail.day(entry["until"]))])
    await reply(i, f"**{server['name']}** now expires <t:{int(entry['until'])}:F>.", "Renewed", GREEN)

async def setup(bot):
    @tasks.loop(minutes=30)
    async def check():
        for sid in list(expiry):
            async with LOCK:
                entry = expiry.get(sid)
                if not entry or entry["suspended"]:
                    continue
                left = entry["until"] - time.time()
                if left > 0:  # remind the owner 3 days and 1 day before
                    stage = 1 if left <= 86400 else 3 if left <= 3 * 86400 else 0
                    mark = [entry["until"], stage]
                    if stage and entry["owner"] and entry.get("warned") != mark:
                        entry["warned"] = mark
                        dump(EXPIRY, expiry)
                        try:
                            user = await bot.fetch_user(entry["owner"])
                            await dm(user, "Renewal reminder", f"Server ID {sid} expires <t:{int(entry['until'])}:R>. "
                                     f"Contact {BRAND} to renew.")
                        except discord.HTTPException:
                            pass
                    continue
                try:
                    await api("POST", f"admin/servers/{sid}/suspend",
                              json={"reason": "Plan expired; auto-suspended by the bot until renewed."})
                except PanelError as error:
                    print(f"Could not suspend {sid}: {error}")
                    if error.status == 404:  # server was deleted on the panel
                        expiry.pop(sid)
                        dump(EXPIRY, expiry)
                    continue
                entry["suspended"] = True
                dump(EXPIRY, expiry)
            await mail.notify(entry["owner"], "Server expired", [
                ("Server ID", sid), ("Expired on", mail.day(entry["until"])),
                ("Status", "Suspended"), ("To restore it", "Contact staff to renew")])
            if entry["owner"]:
                try:
                    user = await bot.fetch_user(entry["owner"])
                    await dm(user, "Server expired", f"Server ID {sid} is suspended. Contact {BRAND} to renew.")
                except discord.HTTPException:
                    pass

    @check.before_loop
    async def before():
        await bot.wait_until_ready()

    check.start()
    bot.expiry_task = check
    bot.tree.add_command(myexpiry)
    bot.tree.add_command(renew)
