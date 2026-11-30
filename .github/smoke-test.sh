#!/usr/bin/env bash
# Smoke test for the GitHub checks: loads the main pages of a freshly installed site and fails on
# a wrong status code, a missing piece of the page, or any PHP warning/error in the log.
# Usage: BASE=http://127.0.0.1:8000 bash .github/smoke-test.sh
set -u
BASE=${BASE:-http://127.0.0.1:8000}
LOG=${LOG:-app/logs/error.log}
FAILED=0

pass() { echo "  ok    $1"; }
fail() { echo "  FAIL  $1"; FAILED=1; }

# expect PATH STATUS [TEXT-THAT-MUST-APPEAR]
expect() {
  local path=$1 status=$2 text=${3:-}
  local body code
  body=$(curl -s -o /tmp/fh_body -w '%{http_code}' "$BASE/$path")
  code=$body
  if [ "$code" != "$status" ]; then
    fail "/$path returned $code, expected $status"
    return
  fi
  if [ -n "$text" ] && ! grep -qF -- "$text" /tmp/fh_body; then
    fail "/$path is missing: $text"
    return
  fi
  pass "/$path $code${text:+ (has \"$text\")}"
}

echo "Pages"
expect ""                      200 'id="services"'
expect "about"                 200 '<link rel="canonical"'
expect "blog"                  200 'Insights'
expect "users/login"           200 'name="csrf_token"'
expect "users/forgot"          200 'Send reset link'
expect "health"                200 '"status":"ok"'
expect "robots.txt"            200 'Sitemap:'
expect "sitemap.xml"           200 '<urlset'
expect "no-such-page"          404 "doesn't exist"
expect "admin"                 302
expect "users/createLoggedinSession" 404

echo "Security headers"
headers=$(curl -s -D - -o /dev/null "$BASE/")
for h in "Content-Security-Policy: default-src 'self'" "X-Frame-Options: SAMEORIGIN" "X-Content-Type-Options: nosniff"; do
  if grep -qF "$h" <<< "$headers"; then pass "$h"; else fail "missing header $h"; fi
done

echo "Structured data"
if curl -s "$BASE/" | grep -o '<script type="application/ld+json"[^>]*>[^<]*</script>' | sed 's/<[^>]*>//g' | php -r '
  $ok = true; $n = 0;
  while (($line = fgets(STDIN)) !== false) { $n++; if (json_decode($line) === null) { $ok = false; } }
  exit($ok && $n > 0 ? 0 : 1);'; then pass "home page JSON-LD is valid"; else fail "home page JSON-LD missing or invalid"; fi

echo "PHP log"
if [ -f "$LOG" ] && grep -q "Error: \[" "$LOG"; then
  fail "PHP warnings or errors were logged:"
  grep "Error: \[" "$LOG" | tail -20
else
  pass "no PHP warnings or errors"
fi

exit $FAILED
