#!/usr/bin/env bash
# Rebuild the checked-in CSS after a Bootstrap update. Runtime installs use the built assets.
set -euo pipefail

cd "$(dirname "$0")/.."
npm exec --yes --package=sass@1.93.3 -- sass --quiet --style=compressed --no-source-map \
    --load-path=_protected/vendor/twbs/bootstrap/scss _tools/bootstrap.scss static/css/bootstrap.css
