# ╔══════════════════════════════════════════════════════════════════╗
# ║                 F E A T H E R   M A N A G E R                    ║
# ║            © 2026 TigerX Devs — All Rights Reserved              ║
# ║   discord  ──  https://discord.gg/C8qEjd9aCJ                     ║
# ║   youtube  ──  https://youtube.com/@TigerXDevs                   ║
# ║   github   ──  https://github.com/TigerXDev                      ║
# ║   Adapted for the AegisOne panel API (/api/admin/*,            ║
# ║   /api/user/servers/{uuidShort}/*)                              ║
# ╚══════════════════════════════════════════════════════════════════╝

import asyncio
import json
import aiohttp
from config import PANEL, APP_KEY

session = None

class PanelError(Exception):
    def __init__(self, message, status=0):
        super().__init__(message)
        self.status = status

def _error_detail(data, status):
    if isinstance(data, dict):
        # AegisOne envelope: {success:false, error_message/message, errors:[{detail}]}
        detail = data.get("error_message") or data.get("message")
        if not detail:
            detail = "; ".join(e.get("detail", "") for e in data.get("errors", []) if isinstance(e, dict))
        if not detail and isinstance(data.get("error"), str):
            detail = data["error"]  # compat /api/client/* layer: {"error": "..."}
        if detail:
            return detail
    return f"The panel or node is not responding (HTTP {status})."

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
    if status >= 400 or (isinstance(data, dict) and data.get("success") is False):
        raise PanelError(_error_detail(data, status), status)
    if data is None:
        raise PanelError("The panel sent an unreadable reply.", status)
    # AegisOne wraps payloads in {success, data, ...}; Pterodactyl-style
    # resources and the /api/client compat layer are returned as-is.
    if isinstance(data, dict) and "success" in data:
        return data.get("data") or {}
    return data

async def send_reset_link(email):
    """Asks the panel itself to email a password reset link."""
    failed = "The panel couldn't send the reset email. Use 'Forgot password' on the login page."
    try:
        async with aiohttp.ClientSession(timeout=aiohttp.ClientTimeout(total=30)) as web:
            headers = {"Accept": "application/json", "Content-Type": "application/json"}
            async with web.put(f"{PANEL}/api/user/auth/forgot-password",
                               json={"email": email}, headers=headers) as r:
                body = await r.text()
                if r.status >= 400:
                    print(f"Reset link failed: HTTP {r.status}")
                    try:
                        detail = _error_detail(json.loads(body), r.status)
                    except ValueError:
                        detail = failed
                    raise PanelError(detail, r.status)
    except PanelError:
        raise
    except (aiohttp.ClientError, asyncio.TimeoutError):
        raise PanelError(failed)
