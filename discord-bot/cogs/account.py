# ╔══════════════════════════════════════════════════════════════════╗
# ║                 F E A T H E R   M A N A G E R                    ║
# ║            © 2026 TigerX Devs — All Rights Reserved              ║
# ║   discord  ──  https://discord.gg/C8qEjd9aCJ                     ║
# ║   youtube  ──  https://youtube.com/@TigerXDevs                   ║
# ║   github   ──  https://github.com/TigerXDev                      ║
# ║   Adapted for the AegisOne panel API (/api/admin/*,            ║
# ║   /api/user/servers/{uuidShort}/*)                              ║
# ╚══════════════════════════════════════════════════════════════════╝

import secrets, time
from typing import Literal
import discord
from discord import app_commands
from config import *
from core.panel import api, PanelError, send_reset_link
from core.services import user_servers, owned, server_choices, new_account, panel_user, user_by_id
from utils.store import links, save_link, dump, expiry, LINKS, EXPIRY, panel_id
from utils.ui import *
from utils import mail
from config import PREFIX
from utils.store import dump, settings, SETTINGS

PENDING = {}  # discord id -> [email, code, expires, tries]
SENT = {}     # discord id or email -> times a code was sent in the last day

def limit(*keys):
    now = time.time()
    for key in keys:
        SENT[key] = [t for t in SENT.get(key, []) if now - t < 86400]
        if len(SENT[key]) >= 5:
            raise PanelError("Too many codes were requested. Try again tomorrow or open a ticket.")
    for key in keys:
        SENT[key].append(now)

async def finish(i, email):
    u, password = await new_account(i.user, email)
    if await dm(i.user, f"Welcome to {BRAND}", login_text(u, password)):
        await reply(i, "Account created. Check your DMs.", color=GREEN)
    else:
        await reply(i, "Account created, but I couldn't DM you. Open your DMs, then run /resetpassword.")

@app_commands.checks.cooldown(1, 60)
@app_commands.command(description="Create your panel account")
async def register(i: discord.Interaction, email: str):
    await i.response.defer(ephemeral=True)
    if str(i.user.id) in links:
        raise PanelError("You already have an account. Use /account or /resetpassword.")
    email = email.strip().lower()
    if not mail.ADDRESS.fullmatch(email):
        raise PanelError("That doesn't look like an email address.")
    if not (mail.ENABLED and settings.get("verification", True)):  # off, or no SMTP settings
        return await finish(i, email)
    limit(i.user.id, email)
    code = f"{secrets.randbelow(1_000_000):06d}"
    try:
        await mail.send_code(email, code)
    except Exception as error:
        print(f"Email failed: {type(error).__name__}: {error}")
        raise PanelError("The email couldn't be sent. Please tell staff.")
    PENDING[i.user.id] = [email, code, time.time() + 600, 0]
    await reply(i, f"I emailed you a 6-digit code. Check spam too, then type `/verify` or `{PREFIX}verify` followed by the code.", "Check your email")

@app_commands.command(description="[Staff] Turn email verification on or off")
@is_admin()
async def verification(i: discord.Interaction, state: Literal["on", "off", "status"]):
    await i.response.defer(ephemeral=True)
    if state == "on" and not mail.ENABLED:
        raise PanelError("Add SMTP_HOST, SMTP_USER and SMTP_PASS to .env first, then restart.")
    if state != "status":
        settings["verification"] = state == "on"
        dump(SETTINGS, settings)
        PENDING.clear()  # old codes stop working
    active = mail.ENABLED and settings.get("verification", True)
    await reply(i, f"Email verification is **{'on' if active else 'off'}**.", color=GREEN)

@app_commands.command(description="[Staff] Send a test email")
@is_admin()
async def testmail(i: discord.Interaction, email: str):
    await i.response.defer(ephemeral=True)
    if not mail.ENABLED:
        raise PanelError("SMTP_HOST, SMTP_USER and SMTP_PASS must be set in .env, then restart.")
    if not mail.ADDRESS.fullmatch(email.strip()):
        raise PanelError("That doesn't look like an email address.")
    started = time.time()
    try:
        await mail.send(email.strip(), "Mail test", mail.template(
            "Your mail service works", "This is a test email from Feather Manager.",
            [("SMTP server", mail.SMTP_HOST), ("Port", mail.SMTP_PORT), ("Sender", mail.SMTP_FROM)]))
    except Exception as error:
        raise PanelError(f"Mail failed: {type(error).__name__}: {str(error)[:300]}")
    await reply(i, f"The mail server accepted it in {time.time() - started:.1f}s. Check the inbox and spam.",
                "Test email sent", GREEN)

@app_commands.command(description="Enter the code from your email")
async def verify(i: discord.Interaction, code: str):
    await i.response.defer(ephemeral=True)
    entry = PENDING.get(i.user.id)
    if not entry or entry[2] < time.time():
        PENDING.pop(i.user.id, None)
        raise PanelError("No active code. Run /register again.")
    if str(i.user.id) in links:
        raise PanelError("You already have an account.")
    entry[3] += 1
    if not secrets.compare_digest(code.strip().encode(), entry[1].encode()):
        if entry[3] >= 5:
            PENDING.pop(i.user.id)
            raise PanelError("Too many wrong tries. Run /register again.")
        raise PanelError(f"Wrong code. {5 - entry[3]} tries left.")
    PENDING.pop(i.user.id)  # one use only, even if clicked twice
    await finish(i, entry[0])

@app_commands.command(description="Show your panel account")
async def account(i: discord.Interaction):
    await i.response.defer(ephemeral=True)
    if panel_id(i.user.id) is None:
        raise PanelError("You don't have an account yet. Use /register.")
    u = await panel_user(i.user.id)
    await reply(i, f"**Username:** `{u['username']}`\n**Email:** {u['email']}\n**Panel:** {PANEL}", "Your account")

@app_commands.checks.cooldown(1, 60)
@app_commands.command(description="Email yourself a password reset link")
async def resetpassword(i: discord.Interaction):
    await i.response.defer(ephemeral=True)
    if panel_id(i.user.id) is None:
        raise PanelError("You don't have an account yet. Use /register.")
    u = await panel_user(i.user.id)
    try:
        await send_reset_link(u["email"])
        text = "A reset link is on its way to your account's email. Check spam too."
    except PanelError:
        if not mail.ENABLED:
            raise
        try:  # the panel refused (usually captcha): email the way to its reset page
            await mail.send_reset_page(u["email"])
        except Exception as error:
            print(f"Email failed: {type(error).__name__}: {error}")
            raise PanelError("The email couldn't be sent. Use 'Forgot password' on the login page.")
        text = "I emailed you a button to the reset page. Enter your email there to get your reset link."
    await reply(i, text, "Check your email")

@app_commands.command(description="[Staff] Link a member to an existing panel user ID")
@is_admin()
async def link(i: discord.Interaction, member: discord.User, panel_user_id: int):
    await i.response.defer(ephemeral=True)
    u = await user_by_id(panel_user_id)
    if any(panel_id(did) == panel_user_id and did != str(member.id) for did in links):
        raise PanelError("That panel account is already linked to another member.")
    save_link(member.id, u["id"], u.get("uuid"))
    await reply(i, f"Linked {member.mention} to `{u['username']}`.")

@app_commands.command(description="[Staff] Remove a member's panel link")
@is_admin()
async def unlink(i: discord.Interaction, member: discord.User):
    await i.response.defer(ephemeral=True)
    if links.pop(str(member.id), None) is None:
        raise PanelError("That member isn't linked.")
    dump(LINKS, links)
    await reply(i, "Unlinked.")

@app_commands.command(description="[Staff] Create a panel account and DM the login")
@is_admin()
async def createuser(i: discord.Interaction, member: discord.User, email: str):
    await i.response.defer(ephemeral=True)
    if str(member.id) in links:
        raise PanelError("That member already has an account.")
    u, password = await new_account(member, email)
    sent = await dm(member, f"Welcome to {BRAND}", login_text(u, password))
    await reply(i, "Account created and login sent by DM." if sent else
                "Account created, but their DMs are closed. Ask them to run /resetpassword.")

@app_commands.command(description="[Staff] Show a member's account and servers")
@is_admin()
async def userinfo(i: discord.Interaction, member: discord.User):
    await i.response.defer(ephemeral=True)
    items = await user_servers(member.id)
    lines = [f"ID {s['id']}: {s['name']}" + (" [suspended]" if s.get("suspended") else "") for s in items]
    await reply(i, (f"Panel user ID {panel_id(member.id)}\n" + "\n".join(lines))[:2000])




async def setup(bot):
    for command in (testmail, verification, verify, register, account, resetpassword, link, unlink, createuser, userinfo,):
        bot.tree.add_command(command)
