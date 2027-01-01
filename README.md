<p align="center">
  <img src="assets/logo.png" alt="AegisOne logo" width="120">
</p>

# AegisOne

AegisOne is a hosting control panel for game servers, VDS instances, web hosting
(WebSpaces), databases, domains and mail — with a node daemon that runs the
actual servers on your machines.

This repository was rebranded from **FeatherPanel / FeatherWings** to
**AegisOne / AegisOneWings** (see [Rebrand mapping](#rebrand-mapping) below).
Upstream copyright and licence notices are unchanged.

## Repository layout

| Path | What it is |
| --- | --- |
| `panel/` | The **AegisOne** panel — PHP backend (`panel/backend`), Next.js frontend (`panel/frontendv2`), the `AegisOneCli` installer/CLI (`panel/cli`), the MCP server (`panel/mcp`, `@aegisone/mcp`), the async runner (`panel/runner`) and the installer scripts (`panel/installer`, `panel/deploy`). |
| `wings/` | **AegisOneWings** — the Go node daemon (module `github.com/mythicalltd/aegisonewings`): HTTP + SFTP API, Docker-backed server lifecycle, backups and metrics. See [`wings/README.md`](wings/README.md) for installation. |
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
| `FeatherPanel` / `featherpanel` / `FEATHERPANEL` | `AegisOne` / `aegisone` / `AEGISONE` |
| `FeatherWings` / `featherwings` / `FEATHERWINGS` | `AegisOneWings` / `aegisonewings` / `AEGISONEWINGS` |
| `FeatherOS`, `FeatherCloud`, `FeatherZeroTrust`, `FeatherQuilld`, `FeatherTail`, `FeatherNest`, `FeatherProxy`, `FeatherCli`, … | same suffix preserved: `AegisOneOS`, `AegisOneCloud`, `AegisOneZeroTrust`, `AegisOneQuilld`, `AegisOneTail`, `AegisOneNest`, `AegisOneProxy`, `AegisOneCli`, … |
| standalone `Feather` / `feather` | `AegisOne` / `aegisone` |
| env vars `FEATHERPANEL_*`, `FEATHER_*`, installer `FP_*` | `AEGISONE_*` |
| CSS classes / variables `fp-*`, `--fp-*` | `aegisone-*`, `--aegisone-*` |
| events & keys `fp:…`, `fp_…`, headers `X-FP-…` | `aegisone:…`, `aegisone_…`, `X-AEGISONE-…` |
| plugin API `FP_ACTIONS` / `FP_EVENTS`, JS alias `FP.` | `AEGISONE_ACTIONS` / `AEGISONE_EVENTS`, `AEGISONE.` |
| addon package extension `.fpa` | `.aegisone` |
| permission-node files `*.fpperm` | `*.aegisoneperm` |
| font name `FP Mono` | `AegisOne Mono` |
| file & directory names (`FeatherOsNote.php`, `feathercloud/`, `featherwings.service`, …) | renamed to match (`AegisOneOsNote.php`, `aegisonecloud/`, `aegisonewings.service`, …) |

Deliberately **not** renamed:

- Licence texts and upstream copyright (MythicalSystems and contributors) —
  rebranding does not transfer or erase authorship.
- Third-party attributions that mention the unrelated upstream *Feather*
  icon project (Lucide icons "derived from the Feather project") in
  `panel/frontendv2/public/third-party-notices.txt` and
  `open-source-texts.json`, and the external
  `redfeathercrow.com` entry in the disposable-email-domain dataset.
- Historical finding IDs in code comments (`FP-6`, `FP-18`, …) and generic
  nouns such as "panel" or "wings" that are not brand names.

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
  `.aegisoneperm` permission files are incompatible with FeatherPanel-era
  plugins/packages.

Before publishing releases from this tree, also replace the placeholder
owner/registries (`ghcr.io/mythicalltd/aegisone-*`,
`github.com/mythicalltd/aegisone`, `*.aegisone.com` domains and the
MythicalSystems APT repository references in `wings/README.md`) with your own
organisation, domains and signing key.

## Licence

Unchanged from upstream — see the `LICENSE` files in `panel/` (AGPL-3.0) and
`wings/` (MIT). Changelog entries for the rebrand are in
[`panel/CHANGELOG.md`](panel/CHANGELOG.md) and
[`wings/CHANGELOG.md`](wings/CHANGELOG.md) under **Unreleased**.
