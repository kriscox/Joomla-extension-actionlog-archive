# Action Log Archive - Joomla Extension

## Overview

Action Log Archive is a standalone Joomla 4+ package that exports User Action Logs (`#__action_logs`) as a downloadable ZIP via the REST API, for use from an external cron server.

It consists of:

- **com_actionlogarchive** — Admin status view + API export endpoint + options
- **plg_webservices_actionlogarchive** — Web services plugin (REST API route)

This is NOT a standalone application. It requires installation into a Joomla CMS instance.

## Conventions

- Write **code comments** and **in-repository documentation** (README sections, inline notes in source) in **English**. User-facing Joomla language strings stay in their locale files.
- **`actionlogarchive_changelog.xml` entries must be in English.**

## Packages & testing

- For installs, **only** use root `pkg_actionlogarchive.zip` (never sub-zips alone).
- Rebuild without bumping the version:

```bash
make -B packages/com_actionlogarchive.zip packages/actionlogarchive.zip pkg_actionlogarchive.zip
```

- Do **not** run `./scripts/version.sh bump` for ordinary fixes or test packages. Version bumps are **release-only** (see below).

## Releases (main only)

1. Next version = latest **published GitHub release tag** + patch (check `gh release list`; do not trust a higher number already sitting in XML if it was never released).
2. Set `<version>` in `pkg_actionlogarchive.xml`, `components/com_actionlogarchive/actionlogarchive.xml`, and `plugins/actionlogarchive/actionlogarchive.xml` (or `./scripts/version.sh bump patch`).
3. Add an English entry to `actionlogarchive_changelog.xml` and a matching block to `actionlogarchive_update.xml`.
4. Rebuild `pkg_actionlogarchive.zip` (command above). Do **not** commit zip artifacts; GitHub Releases store the installable package.
5. Open a PR into `main`. After merge, tag `VERSION` on `main` and push the tag — GitHub Actions publishes the release with `pkg_actionlogarchive.zip`.
6. **Checksum:** the Release workflow hashes the built `pkg_actionlogarchive.zip`, writes `<sha256>` into `actionlogarchive_update.xml`, and opens/squash-merges a follow-up PR to `main`. No manual checksum step is required. Helper script: `scripts/set-update-checksum.sh`.

## Joomla update / install without upload

After a tag is published, Joomla can install or update from the GitHub release:

- **Install from URL:**  
  `https://github.com/kriscox/Joomla-extension-actionlog-archive/releases/latest/download/pkg_actionlogarchive.zip`
- **Update server** (registered by the package manifest):  
  `https://raw.githubusercontent.com/kriscox/Joomla-extension-actionlog-archive/main/actionlogarchive_update.xml`

## Build

```bash
make -B pkg_actionlogarchive.zip
```

Rebuilds the installable Joomla package zip without bumping the version.

## Important notes

- Build zips (`pkg_actionlogarchive.zip`, `packages/*.zip`, `*.tar.gz`) are gitignored; build them locally for tests, publish via GitHub Releases.
