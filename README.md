# Action Log Archive

Joomla 4 package that exports **User Action Logs** (`#__action_logs`) as a downloadable ZIP via the REST API, for use from an **external cron server**. Expired rows are purged only after a configurable retention period.

This extension is standalone and is **not** part of Balancirk.

## Install

### From GitHub release (no local upload)

After a version tag is published, install in Joomla via **System → Install → Extensions → Install from URL**:

```text
https://github.com/kriscox/Joomla-extension-actionlog-archive/releases/latest/download/pkg_actionlogarchive.zip
```

Once installed, Joomla checks the package update server for newer releases (see `actionlogarchive_update.xml`).

### From a local build

1. Build the package:

```bash
make -B pkg_actionlogarchive.zip
```

2. In Joomla: **System → Install → Extensions** → upload `pkg_actionlogarchive.zip`.

### After install

1. Confirm plugin **System → Plugins → Web Services - Action Log Archive** is enabled (the package installer enables it automatically).
2. Configure **Components → Action Log Archive → Options**:
   - **Minimum retention (days)** — rows younger than this are never deleted (default `90`)
   - **CSV delimiter**
3. Create a dedicated Joomla user with permission **Export action logs** (or Super User) and generate an **API token** for that user.

If `curl` returns HTTP **406**, the webservice plugin is usually disabled or the `Accept` header is wrong. Use `Accept: application/vnd.api+json` and verify the plugin is enabled.

## API

```
POST /api/index.php/v1/actionlogarchive/export
Authorization: Bearer <token>
```

Behaviour:

1. Export all `#__action_logs` rows with `id` greater than the last successful export cursor
2. Return a ZIP containing:
   - `actionlogs-{sitename}-{Y-m-d_His}.csv`
   - `manifest.json`
3. Advance the export cursor
4. Delete rows with `log_date` older than the configured retention days

Response headers:

- `Content-Type: application/zip`
- `Content-Disposition: attachment; filename="..."`
- `X-Export-From-Id`
- `X-Export-To-Id`
- `X-Export-Count`
- `X-Purged-Count`

An empty period still returns a valid ZIP (`count: 0` in the manifest). Retention purge still runs.

## External cron example

Run this on a server that *does* have cron (not the Joomla host):

```bash
#!/usr/bin/env bash
set -euo pipefail

SITE_URL="https://example.com"
TOKEN="replace-me"
OUTDIR="/backups/joomla-actionlogs"
MONTH="$(date +%Y-%m)"

mkdir -p "$OUTDIR"

# Use Joomla's default API Accept. Response body is still a ZIP.
curl -fsS \
  -H "Authorization: Bearer ${TOKEN}" \
  -H "Accept: application/vnd.api+json" \
  -X POST "${SITE_URL}/api/index.php/v1/actionlogarchive/export" \
  -o "${OUTDIR}/actionlogs-${MONTH}.zip"

unzip -t "${OUTDIR}/actionlogs-${MONTH}.zip"
```


Suggested schedule: once per month (for example the 1st at 02:00).

## Admin status

**Components → Action Log Archive** shows:

- last successful export time
- last exported id
- rows in last export / last purge
- rows waiting for the next export
- current retention setting

## Requirements

- Joomla 4.x (API application enabled)
- PHP with `zip` extension
- Bearer token authentication for the Joomla web services API

## Releases

Pushing a semver tag (`x.y.z`) triggers GitHub Actions to:

1. Build `pkg_actionlogarchive.zip`
2. Publish a GitHub Release with that zip
3. Write the package `sha256` into `actionlogarchive_update.xml` via a follow-up PR

Release checklist (also in `AGENTS.md`):

1. Bump `<version>` in the package, component, and plugin manifests
2. Add English entries to `actionlogarchive_changelog.xml` and `actionlogarchive_update.xml`
3. Merge to `main`, then tag and push: `git tag 1.0.1 && git push origin 1.0.1`

## Repository

`https://github.com/kriscox/Joomla-extension-actionlog-archive`

## License

GPL v3 — CoCoCo
