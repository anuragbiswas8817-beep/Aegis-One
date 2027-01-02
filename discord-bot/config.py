# ╔══════════════════════════════════════════════════════════════════╗
# ║                 F E A T H E R   M A N A G E R                    ║
# ║            © 2026 TigerX Devs — All Rights Reserved              ║
# ║   discord  ──  https://discord.gg/C8qEjd9aCJ                     ║
# ║   youtube  ──  https://youtube.com/@TigerXDevs                   ║
# ║   github   ──  https://github.com/TigerXDev                      ║
# ║   Adapted for the AegisOne panel API (/api/admin/*,            ║
# ║   /api/user/servers/{uuidShort}/*)                              ║
# ╚══════════════════════════════════════════════════════════════════╝

import os
from dotenv import load_dotenv

load_dotenv()
PANEL = (os.getenv("PANEL_URL") or "https://gamepanel.feathernodes.fun").rstrip("/")
# AegisOne API-client private key of an admin account (Panel -> your profile -> API Clients).
# The old APP_API_KEY env name is still accepted.
APP_KEY = os.getenv("ADMIN_API_KEY") or os.environ["APP_API_KEY"]
# Optional separate key for per-server calls. Defaults to the admin key, which
# the panel also accepts on the user server routes.
CLIENT_KEY = os.getenv("CLIENT_API_KEY") or APP_KEY
ADMINS = {int(x) for x in os.environ["ADMIN_IDS"].split(",") if x.strip()}
# software name -> spell (egg) ID on your panel; override any of them with EGG_<NAME>
_EGG_DEFAULTS = {"paper": 2, "forge": 1, "vanilla": 4, "bungeecord": 3, "sponge": 5,
                 "lavalink": 16, "nodejs": 17, "python": 18}
EGGS = {name: int(os.getenv(f"EGG_{name.upper()}") or default) for name, default in _EGG_DEFAULTS.items()}
# realm (location group) new servers are created in; check Admin -> Realms on the panel
REALM = int(os.getenv("REALM_ID") or os.getenv("LOCATION_ID") or 1)
# node new servers are created on; 0 = let the bot pick the first node with a free port
NODE_ID = int(os.getenv("NODE_ID") or 0)
PREFIX = os.getenv("PREFIX") or "!"
# seconds between live status updates (minimum 15)
STATUS_REFRESH = max(15, int(os.getenv("STATUS_REFRESH") or 60))
BRAND = os.getenv("BRAND") or "Aster Node"
SMTP_HOST = os.getenv("SMTP_HOST", "")
SMTP_PORT = int(os.getenv("SMTP_PORT") or 587)
SMTP_USER = os.getenv("SMTP_USER", "")
SMTP_PASS = os.getenv("SMTP_PASS", "")
SMTP_FROM = os.getenv("SMTP_FROM") or SMTP_USER
LOG_CHANNEL = int(os.getenv("LOG_CHANNEL_ID") or 0)
STAFF_ROLE = int(os.getenv("STAFF_ROLE_ID") or 0)
TICKET_CATEGORY = int(os.getenv("TICKET_CATEGORY_ID") or 0)

# memory and disk in MB, cpu in percent (100 = 1 core). Edit these to your plans.
PLANS = {
    "dirt": dict(memory=2048, disk=10240, cpu=100),
    "iron": dict(memory=4096, disk=20480, cpu=200),
    "diamond": dict(memory=8192, disk=40960, cpu=300),
}
