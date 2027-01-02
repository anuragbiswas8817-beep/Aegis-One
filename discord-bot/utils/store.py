# ╔══════════════════════════════════════════════════════════════════╗
# ║                 F E A T H E R   M A N A G E R                    ║
# ║            © 2026 TigerX Devs — All Rights Reserved              ║
# ║   discord  ──  https://discord.gg/C8qEjd9aCJ                     ║
# ║   youtube  ──  https://youtube.com/@TigerXDevs                   ║
# ║   github   ──  https://github.com/TigerXDev                      ║
# ╚══════════════════════════════════════════════════════════════════╝

import json
from pathlib import Path

def load(path):
    return json.loads(path.read_text()) if path.exists() else {}

def dump(path, data):
    tmp = path.with_suffix(".tmp")
    tmp.write_text(json.dumps(data))
    tmp.replace(path)

ROOT = Path(__file__).resolve().parent.parent
LINKS, EXPIRY = ROOT / "links.json", ROOT / "expiry.json"
links, expiry = load(LINKS), load(EXPIRY)
SETTINGS = ROOT / "settings.json"
settings = load(SETTINGS)

def save_link(discord_id, panel_id):
    links[str(discord_id)] = panel_id
    dump(LINKS, links)
