# AegisOneCli

Official CLI for AegisOne. Lives in this monorepo under `cli/` (formerly [anuragbiswas8817-beep/AegisOne-CLI](https://github.com/anuragbiswas8817-beep/Aegis-One-CLI)).

## Install

| Channel | Command | Builds |
| --- | --- | --- |
| Stable | `aegisonecli` | [AegisOne releases](https://github.com/anuragbiswas8817-beep/Aegis-One/releases/latest) |
| Development | `aegisonecli-dev` | [AegisOne Nightly](https://github.com/anuragbiswas8817-beep/Aegis-One/releases/tag/aegisone-nightly) |

### macOS or Linux

```bash
curl -fsSLo install-aegisonecli.sh https://raw.githubusercontent.com/anuragbiswas8817-beep/Aegis-One/main/panel/cli/scripts/install-aegisonecli.sh
bash install-aegisonecli.sh stable
bash install-aegisonecli.sh dev
```

Open a new terminal to use the commands. The installer puts them in `~/.local/bin` and adds that directory to your shell's PATH.

### Windows PowerShell

```powershell
Invoke-WebRequest -UseBasicParsing https://raw.githubusercontent.com/anuragbiswas8817-beep/Aegis-One/main/panel/cli/scripts/Install-AegisOneCLI.ps1 -OutFile Install-AegisOneCLI.ps1
Unblock-File .\Install-AegisOneCLI.ps1
.\Install-AegisOneCLI.ps1 -Channel stable
.\Install-AegisOneCLI.ps1 -Channel dev
```

The installer puts both commands in your user PATH. No administrator access is required.

### Debian or Ubuntu with the MythicalSystems APT repository

```bash
sudo apt install aegisonecli aegisonecli-dev
```

New packages can coexist. If you have an older package that declares a conflict, upgrade it before installing the other channel.

### Updating

Copies installed with the scripts above update themselves:

```bash
aegisonecli update            # newest stable release
aegisonecli-dev update        # newest AegisOne Nightly build
aegisonecli update --check    # only report whether an update exists
```

`--channel stable|dev` switches channel, and `--force` reinstalls the current build. The download is checked against the SHA-256 in the release's `aegisonecli-version.json` before it replaces the binary. APT installs are updated with `apt` instead, and `update` prints the command.

Once a day AegisOneCLI also checks for a newer build in the background and prints a one-line notice after the command finishes. Set `AEGISONECLI_NO_UPDATE_CHECK=1` to turn that off. It is skipped automatically in CI.

**Build from source:**

```bash
dotnet publish AegisOneCli.csproj -c Release -r linux-x64 --self-contained true /p:PublishSingleFile=true
```

## Install AegisOne on a server (experimental)

`aegisonecli install` is a C# port of `installer/install.bash`. It is experimental: the bash installer
is still the supported path, and `x` in the control center (or `--classic`) opens it at any time.

Run without a subcommand, it opens a full-screen control center with live status and actions for the
panel, Wings, AegisOneQuilld/AegisOneTail, web server and Cloudflare Tunnel, certificates, backups and
migrations, the remote database host, settings, a health check and the install log. Keys: `↑↓` or
`1`–`0` to pick a section, `Tab`/`Enter` for its actions (or press an action's letter), `Esc` to go
back, `R` to refresh, `?` for help, `q` to quit. It needs a terminal of at least 70×21.

```bash
sudo aegisonecli install            # control center (also: aegisonecli installer | i | tui)
sudo aegisonecli install --classic  # plain menus instead of the full-screen UI
sudo aegisonecli install doctor     # check whether this server is ready
sudo aegisonecli install panel      # Docker panel + Nginx/Apache/Cloudflare Tunnel + Let's Encrypt
sudo aegisonecli install setup      # first-run setup: admin account, panel name, address, features
sudo aegisonecli install dbhost     # database host in Docker: MariaDB, MySQL, PostgreSQL, MongoDB, ClickHouse, Redis
sudo aegisonecli install update     # backup, pull, recreate; rolls back if the new version won't start
sudo aegisonecli install wings      # AegisOneWings (APT or direct binary); --only skips the wizard
sudo aegisonecli install quilld     # AegisOneQuilld; --only skips the wizard
sudo aegisonecli install tail       # AegisOneTail (on a Proxmox VE node)
sudo aegisonecli install certs      # list, issue, renew, check and delete certificates
sudo aegisonecli install backup     # panel backup + retention (what the backup timer runs)
sudo aegisonecli install support    # upload install.log for support, secrets removed
```

Short names work for every subcommand: `panel`/`fp`, `wings`/`wing`/`node`, `certs`/`cert`/`ssl`, `doctor`/`check`,
`setup`/`oobe`/`wizard`, `dbhost`/`db`/`database`, `update`/`upgrade`, `quilld`/`quill`, `backup`/`backups`.
For example `sudo aegisonecli i db` or `sudo aegisonecli installer ssl`. Tab completion knows them.

From the bash installer, which installs AegisOneCLI from the APT repository (or the GitHub binary without APT) and then starts `aegisonecli install`:

```bash
curl -sSL https://raw.githubusercontent.com/anuragbiswas8817-beep/Aegis-One/main/panel/installer/install.bash | sudo AEGISONE_EXPERIMENTAL_INSTALLER=true bash
# same thing with a flag:
curl -sSL https://raw.githubusercontent.com/anuragbiswas8817-beep/Aegis-One/main/panel/installer/install.bash | sudo bash -s -- --cli-installer
```

Put the variable on the `bash` side of the pipe (or `export` it first); `VAR=1 curl … | bash` only sets it for curl.
Flags such as `--skip-os-check`, `--dev-branch` and `--wings-install-only` are passed through. If the stable AegisOneCLI package predates `aegisonecli install`, the nightly package is used. If AegisOneCLI cannot be installed, the bash installer carries on as usual.
installs AegisOneCLI and starts `aegisonecli install`.

### Daemons, terms and mouse

- `aegisonecli install quilld | proxy | nest | tail` install AegisOneQuilld, AegisOneProxy (WireGuard network between Wings nodes), AegisOneNest (an isolated database container per server) and AegisOneTail from the MythicalSystems apt repository. `--only` skips the setup step. Unattended: `AEGISONE_PROXY_CONFIG=/path/config.yml`, `AEGISONE_NEST_PUBLIC_HOST=db.example.com`, `AEGISONE_<NAME>_CHANNEL=stable|nightly`.
- Before the first install the installer asks you to accept the [Terms of Service](https://github.com/anuragbiswas8817-beep/Aegis-One/blob/main/panel/LICENSE), [Privacy Policy](https://github.com/anuragbiswas8817-beep/Aegis-One/blob/main/panel/LICENSE), [EULA](https://github.com/anuragbiswas8817-beep/Aegis-One/blob/main/panel/LICENSE) and the [AegisOne license (AGPL-3.0)](https://github.com/anuragbiswas8817-beep/Aegis-One/blob/main/panel/LICENSE), once per server. Pick **Read them here** to read all four inside the terminal: they are fetched live as plain text from the GitHub repository, with ↑↓/PgUp/PgDn/Home/End or the mouse wheel to scroll, ←→ or `1`–`4` to switch documents and `q` to go back. The decision is remembered in `~/.config/aegisonecli/terms-accepted` as well as `.aegisone.conf` (uninstall keeps both), so you are not asked again. Settings → `t` opens the same reader any time. Without a terminal set `AEGISONE_ACCEPT_TERMS=yes` (answers file: `accept_terms: yes`).
- The control center and the prompts take mouse clicks: sections, list rows, actions and buttons; the wheel scrolls and rows light up on hover. Hold Shift to select text, or set `AEGISONECLI_NO_MOUSE=1`.

### Control center keys

`aegisonecli install` with no arguments opens the control center. Each section shows its actions as a menu under the content, with a help pane that explains the highlighted one. The bottom bar works like a BIOS:

| Key | Does |
| --- | --- |
| `?` or `F1` | help for the section you are in: what it is for and what every action does (press an action's letter to run it); `tab` switches to the list of all keys |
| `F2`, `/`, `:` or `Ctrl+K` | search every section and action (fuzzy), `⏎` runs the result |
| `F3` | activity: what ran from the dashboard, the result and how long it took |
| `F4` | alerts: expiring or expired certificates, a newer AegisOne release, old or missing backups, a nearly full disk, stopped services. Alerts marked ⚡ have a fix: `⏎` runs it (renew the certificates, update, back up, start Wings or the containers); `g` or `→` opens the section; `d` hides them for this session |
| `F5` or `R` | refresh |
| `F9` | next colour theme: aegisone, aurora, sunset, rose, phosphor, mono. Saved as `TUI_THEME` in `.aegisone.conf`; `AEGISONECLI_THEME=<name>` overrides it for one run |
| `F10` or `q` | quit |

The overview shows live CPU, RAM and network charts and a getting-started checklist (panel, admin account, domain, HTTPS, Wings, scheduled backups, off-site copies); `g` runs the next step. Once the panel runs, a panel card shows its users, servers (and how many run), nodes, databases, the size of its database, and CPU and memory per container. `AEGISONECLI_NO_ANIMATION=1` stops the colour drift.

The **Services** section lists every panel container and AegisOne systemd unit with live CPU and memory: start, stop, restart, follow logs, and start-at-boot for units. The **Databases** section runs database hosts for game servers in Docker (MariaDB, MySQL, PostgreSQL, MongoDB, ClickHouse, Redis), one container and volume each, listening on a private address, every interface or localhost. When the panel runs on the same machine it can join the panel's Docker network. `v` shows the login to paste under Admin → Database Hosts. MariaDB from apt (no Docker) is still there.

### First-run setup

After `install panel` finishes, the installer offers a short setup in the terminal. It covers the panel's name, address, time zone and support link, then the first account (it becomes the root admin; the password gets a strength meter). Next you pick which parts of the panel are on (game servers, web hosting, virtual servers, tickets, knowledge base, status page), whether anyone can sign up, and usage stats. It then applies everything through the panel's API and closes the panel's web setup wizard. Run it again any time with `aegisonecli install setup` or from Panel → First-run setup; on a panel that already has accounts it signs in as an admin instead. A captcha or required email verification sends you to the browser instead.
- On LXC (and OpenVZ) the installer explains what Docker needs (Proxmox: nesting + keyctl) and asks with Continue anyway / Cancel instead of refusing.

### macOS and Windows (Docker Desktop)

`aegisonecli install` also runs the panel on a Mac or a Windows PC, for local use and testing. It uses the same Docker Compose stack as a server, in `~/AegisOne` (`%USERPROFILE%\AegisOne` on Windows; set `AEGISONE_HOME` to move it). No root or admin rights needed.

- Installs Docker Desktop when it is missing (`brew install --cask docker` on macOS, `winget` on Windows), starts it and waits for the engine.
- Menu: install, open in browser, start, stop, restart, update (with backup and rollback), backups and restore, logs, uninstall, health check.
- Commands: `aegisonecli install panel | update | backup | doctor`.
- Backups use the server format, so a migration package moves between a Mac/PC and a Linux server in both directions.
- Not available: Wings, Quilld, Tail, web server, certificates, timers and the in-panel update button (no host updater). Update from the CLI instead.

### Updates

`install update` keeps the release channel the panel runs (`--stable`, `--dev`, `--dev-branch`, `--dev-sha` to
change it), backs up first when `BACKUP_BEFORE_UPDATE=yes` (`--backup` / `--no-backup` to override), refreshes
`docker-compose.yml`, pulls and recreates the stack. If the new containers don't come up, the previous images are
started again and pinned in `docker-compose.rollback.yml` until the next successful update.

Before a stable update it shows what the update brings: the running version (from the panel's public settings),
the newest release and a summary of every release in between, with the full changelog one key away in the terminal
reader. The changelog comes from [GitHub releases](https://github.com/anuragbiswas8817-beep/Aegis-One/releases)
(GitHub releases as a fallback). Panel → `n` "What's new" opens it any time, and the Overview flags a newer release
(red when it carries security fixes).

### Certificates

Expired certificates, and ones expiring within 14 days, raise an alert. Overview → `r`, Certificates → `e` or `⏎` on
the alert renews all of them in one go: it first shows where each domain points (here, elsewhere, behind a proxy or no
DNS record, the usual reason a renewal fails), renews them one by one so one dead domain doesn't stop the rest, and
then offers to delete the ones that still fail.

Settings → Automatic updates / Scheduled backups in the control center install systemd timers
(`aegisone-auto-update.timer`, `aegisone-auto-backup.timer`). Scheduled backups keep the newest
`BACKUP_KEEP` panel backups (default 7); migration packages are never deleted.

### In-panel updates (host updater)

The panel's Admin → Updates page talks to `aegisone-docker-updater.service`, which now runs
`aegisonecli install updater serve` instead of install.bash's socat handler:

- listens only on Docker's host-gateway address (`host.docker.internal` inside the panel), not on public interfaces;
- accepts connections only from the networks the `aegisone_*` containers are attached to, plus the token;
- runs each update as its own systemd unit, so it survives the panel and the updater restarting;
- lets admins pick stable or a development branch / commit, and shows live progress.

`sudo aegisonecli install updater setup` installs or repairs it. install.bash uses it automatically when AegisOneCLI
is installed, and otherwise falls back to the socat updater (now bound to the Docker gateway only).

| Endpoint | |
|---|---|
| `POST /update` | `{"channel":"dev","branch":"develop","sha":"abc1234","backup":true}` → job (202); channel is `stable` or `dev` |
| `GET /status` | channel, branch, images, auto-update schedule, running job |
| `GET /job?since=N` | latest job with log lines after N |
| `GET /branches` | branches of anuragbiswas8817-beep/AegisOne |

All need the `X-AegisOne-Update-Token` header (`DOCKER_UPDATER_TOKEN` in `.env`).

### Unattended installs

Answer every question up front with `--answers answers.json` (or `KEY=VALUE` lines):

```json
{ "access": "nginx", "domain": "panel.example.com", "ssl": true, "email": "admin@example.com", "system_upgrade": true }
```

Keys are install.bash's `AEGISONE_*` variables or the short names `access` (`nginx`, `apache`, `direct`, `cloudflare`),
`domain`, `ssl`, `email`, `system_upgrade`, `cloudflare_mode`, `cloudflare_api_key`, `cloudflare_hostname`,
`tunnel_token`, `wings_method`, `wings_channel`, `wings_skip_configure`, `quilld_channel`, `tail_channel`,
`tail_token`, `tail_bind`, `panel_url`. Variables already set in the environment win.

For the first-run setup add `admin_username`, `admin_email`, `admin_password`, `admin_first_name`,
`admin_last_name` (3+ characters each), and optionally `panel_name`, `panel_url`, `panel_timezone`,
`panel_support_url`, `panel_features` (comma list: `game`, `web`, `vds`, `tickets`, `kb`, `status`) and
`registration` (`yes`/`no`). With `admin_password` set, the setup runs without questions right after the install.

When a step fails, the installer offers to upload the newest part of `install.log` to
the paste service configured via `AEGISONE_PASTE_URL` (uploads are disabled unless it is set; `AEGISONE_NO_LOG_UPLOAD=1` also opts out). Tunnel tokens, API keys and
passwords are removed from the log, both when it is written and before upload. Set `AEGISONECLI_NO_ANIMATION=1`
or pass `--no-animation` to turn the banner animation off.

## Migrate from Pterodactyl / Pelican

### Interactive

```bash
aegisonecli config setup
aegisonecli migrate --pterodactyl-dir /var/www/pterodactyl
```

### Headless / CI

```bash
aegisonecli config set api_url http://127.0.0.1:8080
aegisonecli config set api_key "$AEGISONE_API_KEY"
# or: export AEGISONECLI_API_URL=... AEGISONECLI_API_KEY=...

aegisonecli migrate \
  --sql-dump ./panel.sql \
  --env-file ./panel.env \
  --staging-db-host 127.0.0.1 \
  --staging-db-user root \
  --staging-db-password '' \
  --confirm-blueprint \
  --confirm-migrate
```

| Flag / env | Purpose |
|------------|---------|
| `--sql-dump` | Pterodactyl/Pelican `.sql` dump |
| `--env-file` | Panel `.env` (needs `APP_KEY`) |
| `--app-key` | `APP_KEY` only |
| `--staging-db-*` | MySQL used to load the dump |
| `--pterodactyl-dir` | Local install path |
| `--confirm-blueprint` / `--confirm-migrate` | Skip interactive confirmations |
| `AEGISONECLI_API_URL` / `AEGISONECLI_API_KEY` | Override config file for CI |

## Supported builds

- Linux: x64, ARM64, ARMv7 (armhf)
- macOS: Intel, Apple silicon
- Windows: x64, ARM64, x86

Development builds are published when `cli/` changes on `develop`. Stable builds are published with AegisOne version tags.

## Development

```bash
make test    # xunit tests in tests/AegisOneCli.Tests (parsers, fuzzy search, panel API client, database hosts)
```

## License

MIT — see [LICENSE](LICENSE).
