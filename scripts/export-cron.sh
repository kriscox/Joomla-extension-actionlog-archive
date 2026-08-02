#!/usr/bin/env bash
# Example monthly export for an external cron host.
# Configure SITE_URL and TOKEN before use.

set -euo pipefail

SITE_URL="${SITE_URL:-https://example.com}"
TOKEN="${TOKEN:?Set TOKEN to a Joomla API bearer token}"
OUTDIR="${OUTDIR:-/backups/joomla-actionlogs}"
MONTH="$(date +%Y-%m)"
OUTFILE="${OUTDIR}/actionlogs-${MONTH}.zip"

mkdir -p "$OUTDIR"

# Use Joomla's default API Accept. The response body is still a ZIP
# (Content-Type: application/zip). Accept: application/zip also works from 1.0.2+.
curl -fsS \
  -H "Authorization: Bearer ${TOKEN}" \
  -H "Accept: application/vnd.api+json" \
  -X POST "${SITE_URL}/api/index.php/v1/actionlogarchive/export" \
  -o "$OUTFILE"

unzip -t "$OUTFILE"
echo "Saved ${OUTFILE}"
