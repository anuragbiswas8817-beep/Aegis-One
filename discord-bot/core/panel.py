# ╔══════════════════════════════════════════════════════════════════╗
# ║                 F E A T H E R   M A N A G E R                    ║
# ║            © 2026 TigerX Devs — All Rights Reserved              ║
# ║   discord  ──  https://discord.gg/C8qEjd9aCJ                     ║
# ║   youtube  ──  https://youtube.com/@TigerXDevs                   ║
# ║   github   ──  https://github.com/TigerXDev                      ║
# ╚══════════════════════════════════════════════════════════════════╝

import asyncio
import json
from urllib.parse import unquote
import aiohttp
from config import PANEL, APP_KEY

session = None

class PanelError(Exception):
    def __init__(self, message, status=0):
        super().__init__(message)
        self.status = status

async def api(method, path, key=APP_KEY, raw=False, **kw):
    global session
    if session is None or session.closed:
        session = aiohttp.ClientSession(timeout=aiohttp.ClientTimeout(total=30))
    headers = {"Authorization": f"Bearer {key}", "Accept": "application/json"}
    try:
        async with session.request(method, f"{PANEL}/api/{path}", headers=headers, **kw) as r:
            body = await r.text()
            status = r.status
    except (aiohttp.ClientError, asyncio.TimeoutError):
        raise PanelError("The panel can't be reached right now. Try again shortly.")
    if raw and status < 400:
        return body
    try:
        data = json.loads(body) if body.strip() else {}
    except ValueError:
        data = None
    if status >= 400:
        errors = data.get("errors", []) if isinstance(data, dict) else []
        detail = "; ".join(e.get("detail", "") for e in errors)
        raise PanelError(detail or f"The panel or node is not responding (HTTP {status}).", status)
    if data is None:
        raise PanelError("The panel sent an unreadable reply.", status)
    return data

async def send_reset_link(email):
    """Asks the panel itself to email a password reset link."""
    failed = "The panel couldn't send the reset email. Use 'Forgot password' on the login page."
    try:
        async with aiohttp.ClientSession(timeout=aiohttp.ClientTimeout(total=30)) as web:
            async with web.get(f"{PANEL}/sanctum/csrf-cookie") as r:
                token = r.cookies.get("XSRF-TOKEN")
            headers = {"Accept": "application/json", "Referer": f"{PANEL}/auth/password",
                       "X-XSRF-TOKEN": unquote(token.value) if token else ""}
            async with web.post(f"{PANEL}/auth/password", json={"email": email}, headers=headers) as r:
                if r.status != 200:
                    print(f"Reset link failed: HTTP {r.status}")
                    raise PanelError(failed, r.status)
    except (aiohttp.ClientError, asyncio.TimeoutError):
        raise PanelError(failed)
