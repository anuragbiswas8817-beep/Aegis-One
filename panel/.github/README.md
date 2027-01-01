<div align="center">

# 🪶 AegisOne

**Open-source game server management fast, secure, and built for operators.**

<br />

[![Frontend](https://img.shields.io/github/actions/workflow/status/anuragbiswas8817-beep/aegisone/frontend.yml?branch=develop&label=Frontend&style=for-the-badge&logo=react&logoColor=white)](https://github.com/anuragbiswas8817-beep/Aegis-One/actions/workflows/frontend.yml)
[![Backend](https://img.shields.io/github/actions/workflow/status/anuragbiswas8817-beep/aegisone/backend.yml?branch=develop&label=Backend&style=for-the-badge&logo=php&logoColor=white)](https://github.com/anuragbiswas8817-beep/Aegis-One/actions/workflows/backend.yml)
[![Async Runner](https://img.shields.io/github/actions/workflow/status/anuragbiswas8817-beep/aegisone/runner.yml?branch=develop&label=Async%20Runner&style=for-the-badge&logo=rust&logoColor=white)](https://github.com/anuragbiswas8817-beep/Aegis-One/actions/workflows/runner.yml)
[![Installer](https://img.shields.io/github/actions/workflow/status/anuragbiswas8817-beep/aegisone/shell-lint.yml?branch=develop&label=Installer&style=for-the-badge&logo=gnubash&logoColor=white)](https://github.com/anuragbiswas8817-beep/Aegis-One/actions/workflows/shell-lint.yml)
[![Developer Docs](https://img.shields.io/github/actions/workflow/status/anuragbiswas8817-beep/aegisone/docs-pages.yml?branch=develop&label=Developer%20Docs&style=for-the-badge&logo=readthedocs&logoColor=white)](https://github.com/anuragbiswas8817-beep/Aegis-One/actions/workflows/docs-pages.yml)

<br />

[![License](https://img.shields.io/github/license/anuragbiswas8817-beep/aegisone?style=for-the-badge&color=2563eb)](https://github.com/anuragbiswas8817-beep/Aegis-One/blob/develop/LICENSE)
[![Release](https://img.shields.io/github/v/release/anuragbiswas8817-beep/aegisone?style=for-the-badge&color=f97316)](https://github.com/anuragbiswas8817-beep/Aegis-One/releases)
[![Stars](https://img.shields.io/github/stars/anuragbiswas8817-beep/aegisone?style=for-the-badge&color=eab308)](https://github.com/anuragbiswas8817-beep/Aegis-One/stargazers)
[![Issues](https://img.shields.io/github/issues/anuragbiswas8817-beep/aegisone?style=for-the-badge&color=ef4444)](https://github.com/anuragbiswas8817-beep/Aegis-One/issues)
[![Discord](https://img.shields.io/discord/1399372922480492608?style=for-the-badge&logo=discord&logoColor=white&label=Discord&color=5865F2)](https://github.com/anuragbiswas8817-beep/Aegis-One/issues)
[![Last Commit](https://img.shields.io/github/last-commit/anuragbiswas8817-beep/aegisone/develop?style=for-the-badge&color=a855f7)](https://github.com/anuragbiswas8817-beep/Aegis-One/commits/develop)

</div>

---

## ⚠️ Development branch

<table>
<tr>
<td width="56">🚨</td>
<td>

**Do not run `develop` in production.**

This branch ships experimental features that may be unstable, incomplete, or unsafe. For live environments, install a [stable release](https://github.com/anuragbiswas8817-beep/Aegis-One/releases) and follow the [official docs](https://github.com/anuragbiswas8817-beep/Aegis-One/docs).

</td>
</tr>
</table>

---

## 🧭 Quick navigation

<table>
<tr>
<th align="left">📖 Documentation</th>
<th align="left">🧩 Developer reference</th>
<th align="left">💬 Community</th>
</tr>
<tr>
<td valign="top">

- [Installation guides](https://github.com/anuragbiswas8817-beep/Aegis-One/docs)
- [AegisOne on Linux VMs](../deploy/oci/README.md)
- [Install AegisOneCLI](../cli/README.md)
- [Configuration](https://github.com/anuragbiswas8817-beep/Aegis-One/docs)
- [Releases](https://github.com/anuragbiswas8817-beep/Aegis-One/releases)
- [Changelog](https://github.com/anuragbiswas8817-beep/Aegis-One/blob/develop/CHANGELOG.md)

</td>
<td valign="top">

- [icanhasaegisone](https://anuragbiswas8817-beep.github.io/Aegis-One/icanhasaegisone/) widgets, permissions, events
- [OpenAPI / Redoc](https://anuragbiswas8817-beep.github.io/Aegis-One/icanhasaegisone/api/) full API reference

</td>
<td valign="top">

- [Discord](https://github.com/anuragbiswas8817-beep/Aegis-One/issues)
- [GitHub Issues](https://github.com/anuragbiswas8817-beep/Aegis-One/issues)
- [Contributors graph](https://github.com/anuragbiswas8817-beep/Aegis-One/graphs/contributors)

</td>
</tr>
</table>

---

## 🏗️ Stack

<table>
<tr>
<th>Layer</th>
<th>Technology</th>
<th>Path</th>
</tr>
<tr>
<td>🐘 Panel API</td>
<td>PHP 8.5</td>
<td><code>backend/</code></td>
</tr>
<tr>
<td>⚛️ Web UI</td>
<td>Next.js · React · TypeScript</td>
<td><code>frontendv2/</code></td>
</tr>
<tr>
<td>🦀 Async jobs</td>
<td>Rust (<code>async-runner</code>)</td>
<td><code>runner/</code></td>
</tr>
<tr>
<td>📦 Installer</td>
<td>Bash</td>
<td><code>installer/</code></td>
</tr>
</table>

Docker images for the backend, frontend, and async runner are published through the release workflows listed below.

---

## 📚 icanhasaegisone public developer docs

**icanhasaegisone** is AegisOne’s static developer reference. No running panel is required to browse it.

<details open>
<summary><strong>What’s included</strong></summary>

<br />

| Section                  | Contents                                                                                             |
| ------------------------ | ---------------------------------------------------------------------------------------------------- |
| 🧩 **Plugins**           | Full Markdown guides for building addons (`conf.yml`, backend, frontend, SDK, packaging, AI recipes) |
| 🧭 **Pages**             | Every frontend Next.js route/slug (`pages/all.json`) for UI navigation guidance                      |
| 🧩 **Widgets**           | Injection points as HTML + `.md` + `.json`                                                           |
| ⌨️ **CLI**               | All `aegisone` / `php cli` commands + production usage (`cli/usage.md`, `cli/all.json`)          |
| ⚙️ **Settings**          | Admin settings keys, types, options, categories from `SettingsController` (`settings/all.json`)      |
| 🧰 **Installer**         | `install.bash` flags, menus, automation env vars (`installer/guide.md`)                              |
| 🔐 **Permissions**       | Every permission node as HTML + `.md` + `.json` (`all.json`)                                         |
| 📡 **Events**            | Plugin hooks as HTML + `.md` + `.json` (`all.json`)                                                  |
| 🔌 **API reference**     | Redoc UI + raw `openapi.json`                                                                        |
| 🧠 **RAG index**         | `catalog.json` + `llms.txt` listing every machine-readable doc                                       |
| 🔑 **OAuth2 playground** | OAuth2 docs (live API calls still need a panel)                                                      |

</details>

<details>
<summary><strong>🌐 Live site (GitHub Pages)</strong></summary>

<br />

**https://anuragbiswas8817-beep.github.io/Aegis-One/icanhasaegisone/**

Plugin authoring (Markdown + AI index):

**https://anuragbiswas8817-beep.github.io/Aegis-One/icanhasaegisone/plugins/**

RAG / machine-readable index:

- **https://anuragbiswas8817-beep.github.io/Aegis-One/icanhasaegisone/rag/**
- **https://anuragbiswas8817-beep.github.io/Aegis-One/catalog.json**
- **https://anuragbiswas8817-beep.github.io/Aegis-One/llms.txt**

Examples for crawlers: `…/pages/all.json`, `…/cli/all.json`, `…/cli/usage.md`, `…/settings/all.json`, `…/installer/guide.md`, `…/permissions/all.json`, `…/events/all.json`, `…/widgets/index.json`, `…/api/openapi.json`, `…/plugins/ai-guide.md`.

</details>

<details>

<summary><strong>🛠️ Build locally</strong></summary>

<br />

Hand-authored inputs live in `frontendv2/icanhas/` (plugin Markdown, auth guides, assets, schemas). One command - `pnpm export:docs` - builds the **entire** `public/icanhasaegisone/` tree (widgets, pages, permissions, events, API + OpenAPI, CLI, settings, installer, plugins/auth indexes, RAG). That output is gitignored and produced at ship time for **both** GitHub Pages (`pnpm build:public-docs`) and Docker/panel images (host `export:docs` then `frontendv2` image build, or `pnpm build:with-docs` / `make frontend`).

```bash
# 1. Generate OpenAPI from PHP controller annotations
cd backend
COMPOSER_ALLOW_SUPERUSER=1 composer openapi

# 2. Export docs + assemble static GitHub Pages site
cd ../frontendv2
pnpm install
pnpm build:public-docs

# Output lands in ../docs-site/
# Serve it with any static file server, e.g.:
python3 -m http.server 8080 --directory ../docs-site
```

For a normal panel image / local Next build that should include `/icanhasaegisone/`:

```bash
cd frontendv2
pnpm build:with-docs   # export:docs then pnpm build
```

Optional environment variables for `build:public-docs`:

| Variable          | Purpose                                                                                |
| ----------------- | -------------------------------------------------------------------------------------- |
| `DOCS_OUTPUT_DIR` | Output directory (default: `docs-site/`)                                               |
| `DOCS_BASE_PATH`  | URL prefix for GitHub Pages project sites (CI sets `/AegisOne` from the repo name) |
| `OPENAPI_JSON`    | Path to the generated OpenAPI file                                                     |

</details>

---

## 🔄 CI & workflows

<table>
<tr>
<th>Workflow</th>
<th>Purpose</th>
</tr>
<tr>
<td><a href="workflows/frontend.yml">frontend.yml</a></td>
<td>Builds the Next.js panel UI</td>
</tr>
<tr>
<td><a href="workflows/backend.yml">backend.yml</a></td>
<td>PHP lint, migrations, and backend tests</td>
</tr>
<tr>
<td><a href="workflows/runner.yml">runner.yml</a></td>
<td>Builds and tests the Rust async runner</td>
</tr>
<tr>
<td><a href="workflows/shell-lint.yml">shell-lint.yml</a></td>
<td>ShellCheck + syntax validation for the installer</td>
</tr>
<tr>
<td><a href="workflows/docs-pages.yml">docs-pages.yml</a></td>
<td>Generates icanhasaegisone (not committed) + OpenAPI and deploys the static site to GitHub Pages</td>
</tr>
<tr>
<td><a href="workflows/docker-dev.yml">docker-dev.yml</a></td>
<td>Dev Docker images → GHCR (<code>develop</code>)</td>
</tr>
<tr>
<td><a href="workflows/docker-release.yml">docker-release.yml</a></td>
<td>Release Docker images on version tags</td>
</tr>
<tr>
<td><a href="workflows/docker-oci-release.yml">docker-oci-release.yml</a></td>
<td>OCI dev and stable images on amd64, ARM64, x86 (32-bit), and ARMv7</td>
</tr>
<tr>
<td><a href="workflows/codeql.yml">codeql.yml</a></td>
<td>Security analysis (JS/TS)</td>
</tr>
<tr>
<td><a href="workflows/dependency-review.yml">dependency-review.yml</a></td>
<td>Flags vulnerable dependency changes in PRs</td>
</tr>
</table>

---

## 📊 Code statistics

<!-- COUNT-STATS:START -->

_Last updated: 2026-12-28T14:03:25.634Z_

| Extension | Files | Lines |
| --- | ---: | ---: |
| `.php` | 1,594 | 301,785 |
| `.tsx` | 871 | 247,090 |
| `.ts` | 330 | 51,190 |
| `.json` | 34 | 34,131 |
| `.cs` | 175 | 31,748 |
| `.yaml` | 11 | 9,180 |
| `.sql` | 293 | 7,388 |
| `.css` | 8 | 6,509 |
| `.rs` | 33 | 5,371 |
| `.yml` | 34 | 4,048 |
| **Total** | 3,383 | 698,440 |

<!-- COUNT-STATS:END -->

---

## 🚀 Try it (stable installer)

These commands install the latest **stable** build ideal for evaluation, not for running `develop` in production.

<table>
<tr>
<th align="left">🐧 Linux</th>
<th align="left">🪟 Windows</th>
</tr>
<tr>
<td valign="top">

```bash
curl -sSL https://raw.githubusercontent.com/anuragbiswas8817-beep/Aegis-One/main/panel/installer/install.bash | bash
```

</td>
<td valign="top">

**PowerShell**

```powershell
iwr https://raw.githubusercontent.com/anuragbiswas8817-beep/Aegis-One/main/panel/installer/install.ps1 | iex
```

**CMD**

```cmd
powershell -ExecutionPolicy Bypass -Command "iwr https://raw.githubusercontent.com/anuragbiswas8817-beep/Aegis-One/main/panel/installer/install.ps1 | iex"
```

</td>
</tr>
</table>

<details>
<summary><strong>After installation</strong></summary>

<br />

1. Register the first account it becomes the admin automatically.
2. Follow the [configuration docs](https://github.com/anuragbiswas8817-beep/Aegis-One/docs).
3. Report bugs on [GitHub Issues](https://github.com/anuragbiswas8817-beep/Aegis-One/issues).

</details>

---

## 🤝 Contributing

Contributions are welcome. Please read the [contributing guide](CONTRIBUTING.md) and [code of conduct](CODE_OF_CONDUCT.md) before opening a pull request.

<div align="center">

[![Contributors](https://contrib.rocks/image?repo=anuragbiswas8817-beep/aegisone)](https://github.com/anuragbiswas8817-beep/Aegis-One/graphs/contributors)

</div>

---

## 📄 License

AegisOne is licensed under the **[GNU Affero General Public License v3.0](../LICENSE)**.

---

<div align="center">

<sub>Made with ❤️ by <a href="https://github.com/anuragbiswas8817-beep/Aegis-One"><strong>AegisOne</strong></a></sub>

<br /><br />

<a href="https://github.com/anuragbiswas8817-beep/Aegis-One/docs">Documentation</a>
&nbsp;·&nbsp;
<a href="https://anuragbiswas8817-beep.github.io/Aegis-One/icanhasaegisone/">Developer docs</a>
&nbsp;·&nbsp;
<a href="https://github.com/anuragbiswas8817-beep/Aegis-One/issues">Discord</a>
&nbsp;·&nbsp;
<a href="https://github.com/anuragbiswas8817-beep/Aegis-One/issues">Issues</a>
&nbsp;·&nbsp;
<a href="https://github.com/anuragbiswas8817-beep/Aegis-One/releases">Releases</a>

</div>
