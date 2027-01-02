# ╔══════════════════════════════════════════════════════════════════╗
# ║                 F E A T H E R   M A N A G E R                    ║
# ║            © 2026 TigerX Devs — All Rights Reserved              ║
# ║   discord  ──  https://discord.gg/C8qEjd9aCJ                     ║
# ║   youtube  ──  https://youtube.com/@TigerXDevs                   ║
# ║   github   ──  https://github.com/TigerXDev                      ║
# ║   Adapted for the AegisOne panel API (/api/admin/*,            ║
# ║   /api/user/servers/{uuidShort}/*)                              ║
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

def save_link(discord_id, panel_id, panel_uuid=None):
    links[str(discord_id)] = {"id": int(panel_id), "uuid": panel_uuid}
    dump(LINKS, links)

def _entry(discord_id):
    value = links.get(str(discord_id))
    if isinstance(value, dict):
        return value
    if value is not None:  # legacy format: discord id -> panel user id only
        return {"id": int(value), "uuid": None}
    return None

def panel_id(discord_id):
    entry = _entry(discord_id)
    return entry["id"] if entry else None

def panel_uuid(discord_id):
    entry = _entry(discord_id)
    return entry["uuid"] if entry else None
