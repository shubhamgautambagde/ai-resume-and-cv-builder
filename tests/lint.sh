#!/usr/bin/env bash
# Syntax-check every PHP file with php -l. Runs from the project root.
set -u
cd "$(dirname "$0")/.."

fail=0
while IFS= read -r file; do
  output=$(php -l "$file" 2>&1)
  if [[ "$output" != *"No syntax errors"* ]]; then
    echo "LINT FAIL: $file"
    echo "$output"
    fail=1
  fi
done < <(find app public install scripts tests database/seeds -name '*.php' -type f | sort)

if [[ "$fail" -eq 0 ]]; then
  echo "All PHP files passed php -l."
fi
exit "$fail"
