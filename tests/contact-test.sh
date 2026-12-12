#!/usr/bin/env bash
# Runs the contact endpoint on PHP's built-in server with a fake sendmail and checks the main paths.
# Usage: bash tests/contact-test.sh
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
TMP="$(mktemp -d)"
trap 'kill $PID 2>/dev/null || true; rm -rf "$TMP"' EXIT
cat > "$TMP/creator-contact-config.php" <<'PHP'
<?php return ['to' => 'team@example.test', 'from' => 'Site <no-reply@example.test>', 'rate_limit_per_hour' => 3, 'salt' => 'test'];
PHP
printf '#!/bin/sh\ncat >> "%s/mail.log"\n' "$TMP" > "$TMP/sendmail"; chmod +x "$TMP/sendmail"
CREATOR_CONTACT_CONFIG="$TMP/creator-contact-config.php" TMPDIR="$TMP" \
  php -d sendmail_path="$TMP/sendmail" -d sys_temp_dir="$TMP" -S 127.0.0.1:8765 -t "$ROOT" >"$TMP/server.log" 2>&1 &
PID=$!
sleep 1
URL=http://127.0.0.1:8765/api/contact.php
fail=0
check() { # name expected_code actual_code
  if [ "$2" = "$3" ]; then echo "ok   $1"; else echo "FAIL $1 (expected $2, got $3)"; fail=1; fi
}
post() { curl -s -o "$TMP/out" -w '%{http_code}' -H 'Accept: application/json' "$@" "$URL"; }
OLD=$(( $(date +%s) - 60 ))

check "GET is refused" 405 "$(curl -s -o /dev/null -w '%{http_code}' $URL)"
check "missing fields" 422 "$(post --form-string name=A --form-string email= --form-string message= --form-string ts=$OLD)"
check "bad email" 422 "$(post --form-string name=A --form-string email=nope --form-string 'message=hello there friend' --form-string ts=$OLD)"
check "header injection" 422 "$(post --form-string $'name=A\r\nBcc: x@y.z' --form-string email=a@b.co --form-string 'message=hello there friend' --form-string ts=$OLD)"
check "honeypot pretends success" 200 "$(post --form-string name=Bot --form-string email=a@b.co --form-string 'message=hello there friend' --form-string website=spam --form-string ts=$OLD)"
check "valid message" 200 "$(post --form-string name=Dana --form-string email=dana@example.test --form-string topic='Feature idea' --form-string 'message=I would love dark mode.' --form-string ts=$OLD)"
grep -q 'Reply-To: dana@example.test' "$TMP/mail.log" && echo "ok   mail written with Reply-To" || { echo "FAIL mail not written"; fail=1; }
grep -q 'I would love dark mode.' "$TMP/mail.log" && echo "ok   mail has message" || { echo "FAIL mail body"; fail=1; }
post --form-string name=D --form-string email=d@example.test --form-string 'message=second message here' --form-string ts=$OLD >/dev/null
post --form-string name=D --form-string email=d@example.test --form-string 'message=third message here' --form-string ts=$OLD >/dev/null
check "rate limit" 429 "$(post --form-string name=D --form-string email=d@example.test --form-string 'message=fourth message here' --form-string ts=$OLD)"
check "no-JS post redirects" 303 "$(curl -s -o /dev/null -w '%{http_code}' --form-string name=Bot --form-string email=a@b.co --form-string 'message=hello there friend' --form-string website=x $URL)"
exit $fail
