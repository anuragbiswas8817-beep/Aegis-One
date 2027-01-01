<p align="center">
  <img src="assets/logo.png" alt="AegisOne logo" width="120">
</p>

# AegisOne

AegisOne is a hosting control panel for game servers, VDS instances, web hosting
(WebSpaces), databases, domains and mail — with a node daemon that runs the
actual servers on your machines.

This repository ships as **AegisOne / AegisOneWings** (see
[Rebrand mapping](#rebrand-mapping) below).

## Repository layout

| Path | What it is |
| --- | --- |
| `panel/` | The **AegisOne** panel — PHP backend (`panel/backend`), Next.js frontend (`panel/frontendv2`), the `AegisOneCli` installer/CLI (`panel/cli`), the MCP server (`panel/mcp`, `@aegisone/mcp`), the async runner (`panel/runner`) and the installer scripts (`panel/installer`, `panel/deploy`). |
| `wings/` | **AegisOneWings** — the Go node daemon (module `github.com/anuragbiswas8817-beep/Aegis-One/wings`): HTTP + SFTP API, Docker-backed server lifecycle, backups and metrics. See [`wings/README.md`](wings/README.md) for installation. |
| `Quilld/` | **AegisOneQuilld** — the C#/.NET web-hosting node daemon (WebSpaces, reverse proxy, SFTP/FTP, mail): HTTP API for the panel's web nodes. See [`Quilld/README.md`](Quilld/README.md) for installation. |
| `assets/` | AegisOne logo (`logo.svg`, `logo.png`). |

Component names inside the panel keep their suffixes under the new brand, e.g.
`AegisOneOS` (browser desktop), `AegisOneCloud`, `AegisOneZeroTrust`,
`AegisOneNest` (database hosts), `AegisOneQuilld` (web hosting nodes),
`AegisOneTail` (VDS agent), `AegisOneProxy` (private networks) and
`AegisOneCli` (installer CLI).

## Rebrand mapping

Everything user-visible or load-bearing was renamed consistently across the
PHP backend, the TypeScript frontend, the Go daemon, the C# CLI, the Rust
runner, Docker/OCI packaging, systemd units, Debian packaging, installer
scripts, Grafana dashboards and docs:

| Before | After |
| --- | --- |
| previous product name (all case forms) | `AegisOne` / `aegisone` / `AEGISONE` |
| previous Wings name (all case forms) | `AegisOneWings` / `aegisonewings` / `AEGISONEWINGS` |
| previous sub-brand names (…OS, …Cloud, …ZeroTrust, …Quilld, …Tail, …Nest, …Proxy, …Cli) | same suffix preserved: `AegisOneOS`, `AegisOneCloud`, `AegisOneZeroTrust`, `AegisOneQuilld`, `AegisOneTail`, `AegisOneNest`, `AegisOneProxy`, `AegisOneCli`, … |
| standalone previous name | `AegisOne` / `aegisone` |
| env vars with previous prefixes (installer `FP_*`) | `AEGISONE_*` |
| CSS classes / variables `fp-*`, `--fp-*` | `aegisone-*`, `--aegisone-*` |
| events & keys `fp:…`, `fp_…`, headers `X-FP-…` | `aegisone:…`, `aegisone_…`, `X-AEGISONE-…` |
| plugin API `FP_ACTIONS` / `FP_EVENTS`, JS alias `FP.` | `AEGISONE_ACTIONS` / `AEGISONE_EVENTS`, `AEGISONE.` |
| addon package extension `.fpa` | `.aegisone` |
| permission-node files `*.fpperm` | `*.aegisoneperm` |
| font name `FP Mono` | `AegisOne Mono` |
| file & directory names (…OsNote.php, …wings.service, …) | renamed to match (`AegisOneOsNote.php`, `aegisonewings.service`, …) |

Deliberately **not** renamed:

- Generic nouns such as "panel" or "wings" that are not brand names.

### ⚠️ Breaking changes for existing installs

The rename above is applied to identifiers that existing deployments store
externally, so **upgrading an existing install is not a drop-in swap**:

- environment variables, `.env` keys, systemd units (`aegisonewings.service`),
  APT package names, config paths (`/etc/aegisone/` on Wings nodes), Docker
  images/containers/networks and domains (`aegisone.com`, …) changed;
- database table/column names and settings keys changed (the renamed
  migration files will not match an existing database's applied-migration
  records — plan a fresh install or migrate the schema/settings by hand);
- panel↔node HTTP headers, plugin API (`AEGISONE_ACTIONS`, `aegisone:` events,
  `aegisone-` CSS classes), `.aegisone` addon packages and
  `.aegisoneperm` permission files are incompatible with pre-rebrand
  plugins/packages.

## Installation (GitHub / local checkout)

All downloads point at this repository
(`github.com/anuragbiswas8817-beep/Aegis-One`): panel compose files and source
scripts are fetched raw from the repo, panel images from
`ghcr.io/anuragbiswas8817-beep/aegisone-*`, and the Wings binary from the
repo's GitHub releases (`wings_linux_amd64` / `wings_linux_arm64`). Publishing
workflows live in the repo-root `.github/workflows/` (`panel-docker-release`,
`panel-nightly`, `wings-release`, `wings-nightly`, `quilld-ci`, `quilld-nightly`,
`quilld-release`) — tag `v*` to publish.

From a clone you can also install entirely offline/from LAN files:

```bash
git clone https://github.com/anuragbiswas8817-beep/Aegis-One.git
cd Aegis-One
# Panel + Wings from this checkout only (no downloads for the trees):
./install.bash --local                          # repo-root installer; auto-detects the checkout
# …or an explicit path / fully non-interactive:
AEGISONE_COMPONENT=panel ./install.bash --local-dir "$PWD"
# (panel/installer/install.bash is the same installer.)
```

`--local-node` additionally initializes a node on this host: it creates (or
reuses) a Location in the panel, creates the Node, configures Wings with the
returned join-data (`aegisonewings configure --join-data`), starts the daemon
and waits until the panel reports the node online. It works on IPv6-only,
NATed and LAN hosts — no public IPv4 is required (node FQDNs may be hostnames,
`localhost`, IPv4 or IPv6 literals; IPv6 hosts are bracketed automatically in
panel→wings URLs). Wings install method defaults to the GitHub release binary
(`--wings-method=github|source|apt`); `source` builds from the checkout.

Notes:

- The legacy AegisOne APT repository (`apt.aegisone.org`) is
  kept only as an explicit opt-in (`--wings-method=apt`); it is no longer the
  default install path.
- Log uploads to a paste service are disabled unless `AEGISONE_PASTE_URL`
  points at an mclo.gs-compatible endpoint.
- Owner/repo/ref can be overridden with `AEGISONE_GITHUB_OWNER`,
  `AEGISONE_GITHUB_REPO` and `AEGISONE_GITHUB_REF`.

## Licence

Unchanged from upstream — see the `LICENSE` files in `panel/` (AGPL-3.0) and
`wings/` (MIT). Changelog entries for the rebrand are in
[`panel/CHANGELOG.md`](panel/CHANGELOG.md) and
[`wings/CHANGELOG.md`](wings/CHANGELOG.md) under **Unreleased**.
