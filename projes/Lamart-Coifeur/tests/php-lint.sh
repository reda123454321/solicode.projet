#!/usr/bin/env bash
set -euo pipefail
find app public bin -type f -name '*.php' -print0 2>/dev/null | while IFS= read -r -d '' file; do
  php -l "$file"
done
