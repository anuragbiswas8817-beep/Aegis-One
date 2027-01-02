# ╔══════════════════════════════════════════════════════════════════╗
# ║                 F E A T H E R   M A N A G E R                    ║
# ║            © 2026 TigerX Devs — All Rights Reserved              ║
# ║   discord  ──  https://discord.gg/C8qEjd9aCJ                     ║
# ║   youtube  ──  https://youtube.com/@TigerXDevs                   ║
# ║   github   ──  https://github.com/TigerXDev                      ║
# ╚══════════════════════════════════════════════════════════════════╝

"""Put PNG files in assets/emojis/. They are uploaded to the bot on startup.

Replace any PNG with your own art, keeping the same file name.
"""
from pathlib import Path

FOLDER = Path(__file__).resolve().parent.parent / "assets" / "emojis"
EMOJIS = {}

def get(name):
    return EMOJIS.get(name, "")

async def sync(bot):
    try:
        for e in await bot.fetch_application_emojis():
            EMOJIS[e.name] = str(e)
    except Exception as error:
        return print(f"Could not load emojis: {error}")
    for path in FOLDER.glob("*.png"):
        if path.stem in EMOJIS:
            continue
        try:  # names: 2-32 letters, numbers or _ ; file under 256 KB
            e = await bot.create_application_emoji(name=path.stem, image=path.read_bytes())
            EMOJIS[e.name] = str(e)
            print(f"Uploaded emoji {e.name}")
        except Exception as error:
            print(f"Could not upload {path.name}: {error}")
