#!/bin/sh
set -eu
base=${SPRIG_URL:-http://127.0.0.1:8080}
curl -fsS "$base/" | grep -q 'Framework showcase'
curl -fsSI "$base/" | grep -i 'Content-Security-Policy'
curl -fsS "$base/site.css" | grep -q 'box-sizing'
curl -fsS "$base/quote/?area=50" | grep -q '40,000'
test "$(curl -sS -o /dev/null -w '%{http_code}' "$base/quote/?area=0")" = 400
test "$(curl -sS -o /dev/null -w '%{http_code}' "$base/missing/")" = 404
test "$(curl -sS -o /dev/null -w '%{http_code}' -X POST "$base/quote/")" = 405
curl -fsS "$base/sprig.svg" | grep '<svg' >/dev/null
curl -fsS "$base/studio/" | grep -q 'Fieldwork Studio'
curl -fsS "$base/guide/" | grep -q 'Quick start'
curl -fsS "$base/validate/?username=9Fern" | grep -q 'Invalid username'
curl -fsS "$base/escape/?text=%3Cb%3E" | grep -q '&lt;b&gt;'
curl -fsS "$base/roles/?role=member&action=audit" | grep -q 'Denied'
curl -fsS "$base/roles/?role=admin&action=audit" | grep -q 'Allowed'
curl -fsS "$base/workspace/" | grep -q 'Private workspace'
echo 'HTTP smoke tests passed'
