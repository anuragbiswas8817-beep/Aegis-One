# Feather Manager — Discord bot (AegisOne edition)

Customer/staff Discord bot for an **AegisOne** panel: account registration,
server creation with plans, power/console/logs/backups, plan/cost expiry
billing, tickets, and live panel/node status boards.

This copy talks to the AegisOne API (`/api/admin/*` and
`/api/user/servers/{uuidShort}/*`) instead of the Pterodactyl API the bot
originally targeted.

## Setup

1. Install dependencies (Python 3.10+):

   ```bash
   pip install -r requirements.txt
   ```

2. Create the API key the bot will use:

   - Log in to the panel as an **admin** (the bot creates users/servers and
     suspends them, so the account needs admin permissions).
   - **Profile → API Clients → Create client.** Grant it full access, then
     copy the **private key** (shown once). This is `ADMIN_API_KEY`.
   - `CLIENT_API_KEY` is optional: per-server calls (power, console, backups…)
     default to the admin key, which the panel accepts on those routes too.
     Only set it if you want a separate, narrower key.

3. Copy `.env.example` to `.env` and fill it in:

   - `PANEL_URL` — defaults to `https://gamepanel.feathernodes.fun`.
   - `ADMIN_API_KEY`, `DISCORD_TOKEN`, `ADMIN_IDS` (your Discord user ID(s)).
   - `BRAND` — your hosting name shown in messages.
   - `REALM_ID` — check **Admin → Realms** on the panel (default realm is
     usually `1`).
   - `NODE_ID` — `0` lets the bot pick the first node with a free address;
     set a number to pin server creation to one node.
   - `EGG_*` — spell IDs from **Admin → Spells** if yours differ from the
     defaults (paper `2`, forge `1`, vanilla `4`, …).

4. Run it:

   ```bash
   python main.py
   ```

   Slash commands sync automatically on startup.

## Notes on the AegisOne mapping

- Server creation picks a free allocation on the target node
  (`NODE_ID=0` → first non-maintenance node with a free port) and sends the
  spell's startup command, default Docker image, and variable defaults.
- Suspensions always send a moderation reason, as the panel requires one
  (expiry auto-suspends use “Plan expired…”).
- `/deleteserver` uses the panel's permanent delete.
- `/resetpassword` asks the panel to email the reset link
  (`PUT /api/user/auth/forgot-password`). If the panel has Turnstile/captcha
  enabled for that endpoint, the bot falls back to emailing a button to the
  panel's forgot-password page (needs the bot's own SMTP settings).
- Link storage (`links.json`) now keeps both the panel user ID and UUID:
  `{"discord_id": {"id": 4, "uuid": "..."}}`. Older `{"discord_id": 4}`
  entries still work — the UUID is resolved and filled in on first use.
