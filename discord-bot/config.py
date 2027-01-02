# ╔══════════════════════════════════════════════════════════════════╗
# ║                 F E A T H E R   M A N A G E R                    ║
# ║            © 2026 TigerX Devs — All Rights Reserved              ║
# ║   discord  ──  https://discord.gg/C8qEjd9aCJ                     ║
# ║   youtube  ──  https://youtube.com/@TigerXDevs                   ║
# ║   github   ──  https://github.com/TigerXDev                      ║
# ╚══════════════════════════════════════════════════════════════════╝

import os
from dotenv import load_dotenv

load_dotenv()
PANEL = os.environ["PANEL_URL"].rstrip("/")
APP_KEY = os.environ["APP_API_KEY"]
CLIENT_KEY = os.environ["CLIENT_API_KEY"]
ADMINS = {int(x) for x in os.environ["ADMIN_IDS"].split(",") if x.strip()}
# software name -> egg ID on your panel
EGGS = {"paper": 2, "forge": 1, "vanilla": 4, "bungeecord": 3, "sponge": 5,
        "lavalink": 16, "nodejs": 17, "python": 18}
LOCATION = int(os.getenv("LOCATION_ID") or 1)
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
