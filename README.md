# Action Log Archive

Joomla 4 package that exports **User Action Logs** (`#__action_logs`) as a downloadable ZIP via the REST API, for use from an **external cron server**. Expired rows are purged only after a configurable retention period.

This extension is standalone and is **not** part of Balancirk.

## Install

1. Build the package (or download a release zip):

```bash
make -B pkg_actionlogarchive.zip
```

2. In Joomla: **System → Install → Extensions** → upload `pkg_actionlogarchive.zip`.
3. Enable plugin **System → Plugins → Web Services - Action Log Archive**.
4. Configure **Components → Action Log Archive → Options**:
   - **Minimum retention (days)** — rows younger than this are never deleted (default `90`)
   - **CSV delimiter**
5. Create a dedicated Joomla user with permission **Export action logs** (or Super User) and generate an **API token** for that user.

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

curl -fsS \
  -H "Authorization: Bearer ${TOKEN}" \
  -H "Accept: application/zip" \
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

## Repository

Intended GitHub repository: `https://github.com/kriscox/Joomla-extension-actionlog-archive`

If the remote does not exist yet, create an empty public repo with that name and push:

```bash
git remote add origin git@github.com:kriscox/Joomla-extension-actionlog-archive.git
git push -u origin master
```

## License

GPL v3 — CoCoCo
