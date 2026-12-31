#!/usr/bin/env bash
# Apply a tested patch to the actual live site, not the stale GitHub fallback theme.
set -euo pipefail
commit=$(git rev-parse "${1:?Pass tested commit}^{commit}")
public=$(realpath "${2:?Pass public_html}")
command -v python3 >/dev/null || { echo 'Python 3 is required; no files changed.'; exit 1; }
command -v php >/dev/null || { echo 'PHP CLI is required; no files changed.'; exit 1; }
stage=$(mktemp -d)
trap 'rm -rf "$stage"' EXIT
git show "$commit:scripts/phase4-seo.py" > "$stage/phase4-seo.py"
git show "$commit:scripts/phase4-seo.php" > "$stage/phase4-seo.php"
python3 "$stage/phase4-seo.py" "$public" --helper "$stage/phase4-seo.php"
echo "Checking live site:"
for path in / /index.html /tools/index.html /tools/crop-image-to-shape.html /pdf-tools/merge-pdf.html /blog/index.html /sitemap.xml; do
  printf '%-45s ' "$path"
  curl -sS --max-time 20 -o /dev/null -w '%{http_code} %{redirect_url}\n' "https://buddytechapps.com$path"
done
