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

# Accept may be application/zip or application/vnd.api+json.
# The response body is always a ZIP (Content-Type: application/zip).
curl -fsS \
  -H "Authorization: Bearer ${TOKEN}" \
  -H "Accept: application/zip" \
  -X POST "${SITE_URL}/api/index.php/v1/actionlogarchive/export" \
  -o "$OUTFILE"

unzip -t "$OUTFILE"
echo "Saved ${OUTFILE}"
