# ╔══════════════════════════════════════════════════════════════════╗
# ║                 F E A T H E R   M A N A G E R                    ║
# ║            © 2026 TigerX Devs — All Rights Reserved              ║
# ║   discord  ──  https://discord.gg/C8qEjd9aCJ                     ║
# ║   youtube  ──  https://youtube.com/@TigerXDevs                   ║
# ║   github   ──  https://github.com/TigerXDev                      ║
# ╚══════════════════════════════════════════════════════════════════╝

import importlib

import asyncio, html, re, smtplib, ssl, time
from email.message import EmailMessage
from email.utils import formatdate, make_msgid
from core.panel import api
from core.services import panel_user
from utils.store import links, panel_id
from config import PREFIX, BRAND, PANEL, SMTP_HOST, SMTP_PORT, SMTP_USER, SMTP_PASS, SMTP_FROM

ENABLED = bool(SMTP_HOST and SMTP_USER and SMTP_PASS)
ADDRESS = re.compile(r"[^@\s,;<>]+@[^@\s,;<>]+\.[^@\s,;<>]+")
FONT = "font-family:Segoe UI,Helvetica,Arial,sans-serif"

def day(timestamp):
    return time.strftime("%d %B %Y", time.gmtime(timestamp))

def template(heading, intro, rows=(), code="", button=("Open the panel", ""), note=""):
    """One layout for every email. Returns (plain text, html)."""
    e = lambda v: html.escape(str(v))
    label, url = button[0], button[1] or PANEL
    table = "".join(f'<tr><td style="padding:12px 16px;border-bottom:1px solid #e2e8f0;color:#64748b">{e(k)}</td>'
                    f'<td align="right" style="padding:12px 16px;border-bottom:1px solid #e2e8f0;color:#0f172a;font-weight:600">{e(v)}</td></tr>'
                    for k, v in rows)
    table = f'<table role="presentation" width="100%" cellspacing="0" style="background:#f8fafc;border-radius:10px;margin:0 0 24px;font-size:14px">{table}</table>' if rows else ""
    box = (f'<div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;padding:22px;text-align:center;'
           f'font-size:36px;font-weight:700;letter-spacing:12px;color:#1d4ed8;margin:0 0 24px">{e(code)}</div>') if code else ""
    note = note or "If you didn't expect this email, you can safely ignore it."
    page = f"""<div style="display:none;max-height:0;overflow:hidden">{e(intro)}</div>
<div style="background:#f1f5f9;padding:40px 12px;{FONT}">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:auto;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e2e8f0">
<tr><td style="background:#0b1f4d;padding:28px 36px;border-bottom:4px solid #2563eb;color:#ffffff;font-size:22px;font-weight:700">{e(BRAND)}
<div style="font-size:12px;font-weight:400;color:#93c5fd;margin-top:4px">Game server hosting</div></td></tr>
<tr><td style="padding:36px;color:#334155;font-size:15px;line-height:1.65">
<h1 style="margin:0 0 12px;font-size:22px;color:#0f172a">{e(heading)}</h1>
<p style="margin:0 0 24px">{e(intro)}</p>{box}{table}
<a href="{html.escape(url, quote=True)}" style="display:inline-block;background:#2563eb;color:#ffffff;text-decoration:none;padding:13px 28px;border-radius:8px;font-weight:600">{e(label)}</a>
<p style="margin:28px 0 0;font-size:13px;color:#64748b">{e(note)}</p></td></tr>
<tr><td style="background:#f8fafc;padding:20px 36px;border-top:1px solid #e2e8f0;color:#94a3b8;font-size:12px">
Need help? Open a ticket in our Discord.<br>&copy; {time.gmtime().tm_year} {e(BRAND)}. We will never ask for your password.</td></tr>
</table></div>"""
    plain = [heading, "", intro, code] + [f"{k}: {v}" for k, v in rows] + ["", f"{label}: {url}", "", note]
    return "\n".join(str(x) for x in plain), page

def deliver(msg):
    context = ssl.create_default_context()
    if SMTP_PORT == 465:
        server = smtplib.SMTP_SSL(SMTP_HOST, SMTP_PORT, timeout=20, context=context)
    else:
        server = smtplib.SMTP(SMTP_HOST, SMTP_PORT, timeout=20)
    with server:
        if SMTP_PORT != 465:
            server.starttls(context=context)
        server.login(SMTP_USER, SMTP_PASS)
        server.send_message(msg)

async def send(to, subject, content):
    msg = EmailMessage()
    msg["Subject"], msg["From"], msg["To"] = f"{subject} | {BRAND}", SMTP_FROM, to
    msg["Date"], msg["Message-ID"] = formatdate(localtime=True), make_msgid()
    msg.set_content(content[0])
    msg.add_alternative(content[1], subtype="html")
    await asyncio.to_thread(deliver, msg)

def page(code):
    return template("Verify your email address", f"Enter this code in Discord with /verify or {PREFIX}verify to create your account.",
                    code=code, note="The code expires in 10 minutes. Never share it, including with staff.")

async def send_code(to, code):
    await send(to, "Your verification code", page(code))

async def send_reset_page(to):
    await send(to, "Reset your password", template(
        "Reset your password", "Press the button, enter your email address and the panel will send your secure reset link.",
        button=("Reset password", f"{PANEL}/auth/forgot-password"),
        note="If you didn't ask for this, ignore this email. Your password has not changed."))

INTROS = {"Your server is ready": "Thank you for your order. Here are your server details.",
          "Server renewed": "Thank you. Your renewal is complete.",
          "Server expired": "Your server has been suspended because its plan ended."}

async def notify(discord_id, subject, rows):
    """Emails the member's panel address. A mail problem never stops the action itself."""
    if not ENABLED or panel_id(discord_id) is None:
        return
    try:
        user = await panel_user(discord_id)
        await send(user["email"], subject, template(subject, INTROS.get(subject, subject), rows))
    except Exception as error:
        print(f"Notification email failed: {type(error).__name__}: {error}")
