#!/usr/bin/env bash
set -euo pipefail

PLUGIN_DIR="$(cd "$(dirname "$0")/.." && pwd)"
SCANNER="/Users/Shared/InstaBids/seats/instabids-growth-architect/.agent/audit/daily-standard/guard_copy_scan.py"

echo "=== 1. PHP Syntax Lint (php -l) ==="
while IFS= read -r -d '' file; do
  php -l "$file"
done < <(find "$PLUGIN_DIR" -name '*.php' -print0 | sort -z)

echo "=== 2. PHP Unit & WordPress-Shim Tests ==="
php "$PLUGIN_DIR/tests/test-plugin.php"

echo "=== 3. Node Block, View, Catalog, Readme, Blueprint & Storefront Wall Tests ==="
node "$PLUGIN_DIR/tests/test-block-and-catalog.mjs"

echo "=== 4. Official guard_copy_scan.py Across All Authored Plugin Files ==="
python3 "$SCANNER" \
  "$PLUGIN_DIR/instabids-home-calculators.php" \
  "$PLUGIN_DIR/uninstall.php" \
  "$PLUGIN_DIR/includes/class-instabids-calc-catalog.php" \
  "$PLUGIN_DIR/includes/class-instabids-calc-renderer.php" \
  "$PLUGIN_DIR/blocks/calculator/block.json" \
  "$PLUGIN_DIR/blocks/calculator/view.js" \
  "$PLUGIN_DIR/blocks/calculator/editor.js" \
  "$PLUGIN_DIR/blocks/calculator/editor.css" \
  "$PLUGIN_DIR/blocks/calculator/style.css" \
  "$PLUGIN_DIR/blocks/calculator/render.php" \
  "$PLUGIN_DIR/assets/blueprints/blueprint.json" \
  "$PLUGIN_DIR/data/catalog.json" \
  "$PLUGIN_DIR/readme.txt"

echo "=== ALL PLUGIN CHECKS PASSED ==="
