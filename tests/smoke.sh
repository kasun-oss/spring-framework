#!/bin/sh
set -eu
base=http://127.0.0.1:8080
curl -fsS "$base/" | grep -q 'Fieldwork'
curl -fsSI "$base/" | grep -i 'Content-Security-Policy'
curl -fsS "$base/site.css" | grep -q 'box-sizing'
curl -fsS "$base/quote/?area=50" | grep -q '40,000'
test "$(curl -sS -o /dev/null -w '%{http_code}' "$base/quote/?area=0")" = 400
test "$(curl -sS -o /dev/null -w '%{http_code}' "$base/missing/")" = 404
test "$(curl -sS -o /dev/null -w '%{http_code}' -X POST "$base/quote/")" = 405
echo 'HTTP smoke tests passed'
