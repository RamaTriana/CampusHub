#!/usr/bin/env bash
# End-to-end smoke test against a running CampusHub with demo data
# (php scripts/seed.php --demo). Used by CI; can also run locally:
#   BASE=http://localhost:8080 DEMO_PASSWORD=... bash tests/e2e/smoke.sh
set -euo pipefail

BASE="${BASE:-http://localhost:8080}"
DEMO_PASSWORD="${DEMO_PASSWORD:?set DEMO_PASSWORD to the demo account password}"
WORK="$(mktemp -d)"
trap 'rm -rf "$WORK"' EXIT

pass() { echo "PASS $*"; }
fail() { echo "FAIL $*"; exit 1; }

# Extract the CSRF token from a saved HTML page.
csrf() { grep -o 'name="_csrf_token" value="[^"]*"' "$1" | head -1 | sed 's/.*value="//; s/"$//'; }

# get JAR PATH OUTFILE
get() { curl -s -b "$1" -c "$1" -o "$3" "$BASE$2"; }

# post JAR PATH FORM_PAGE field=value...  (token taken from FORM_PAGE)
post() {
    local jar="$1" path="$2" page="$3"; shift 3
    get "$jar" "$page" "$WORK/form.html"
    local token; token="$(csrf "$WORK/form.html")"
    [ -n "$token" ] || fail "no CSRF token on $page"
    local args=(--data-urlencode "_csrf_token=$token")
    for field in "$@"; do args+=(--data-urlencode "$field"); done
    curl -s -b "$jar" -c "$jar" -o /dev/null -w '%{redirect_url}' "${args[@]}" "$BASE$path"
}

login() {
    local jar="$1" user="$2"
    : > "$jar"
    local location; location="$(post "$jar" /login /login "username=$user" "password=$DEMO_PASSWORD")"
    echo "$location"
}

PANITIA="$WORK/panitia.jar"
AYU="$WORK/ayu.jar"
UPCOMING_EVENT=2   # "[Demo] Workshop Git dan GitHub" (Publish)

# --- Logins ---------------------------------------------------------------
[[ "$(login "$PANITIA" demo.panitia)" == */committee/dashboard ]] && pass "panitia logs in" || fail "panitia login"
[[ "$(login "$AYU" demo.ayu)" == */student/dashboard ]] && pass "student logs in" || fail "student login"

# --- #9 Self check-in -------------------------------------------------------
post "$PANITIA" /committee/checkin/open /committee/attendance "id_event=$UPCOMING_EVENT" > /dev/null
get "$PANITIA" "/committee/attendance?event=$UPCOMING_EVENT" "$WORK/attendance.html"
CODE="$(grep -o 'data-checkin-code="[A-Z0-9]*"' "$WORK/attendance.html" | head -1 | sed 's/.*="//; s/"$//')"
[[ "$CODE" =~ ^[2-9A-HJ-NP-Z]{6}$ ]] && pass "committee opens a check-in session (code $CODE)" || fail "no check-in code shown"

post "$AYU" /student/checkin /student/checkin "kode=WRONG2" > /dev/null
get "$AYU" /student/checkin "$WORK/checkin.html"
grep -q "Kode tidak valid" "$WORK/checkin.html" && pass "wrong code is rejected" || fail "wrong code accepted"

post "$AYU" /student/checkin /student/checkin "kode=${CODE,,}" > /dev/null
get "$AYU" /student/checkin "$WORK/checkin.html"
grep -q "Check-in berhasil" "$WORK/checkin.html" && pass "student checks in with the code (lowercase accepted)" || fail "check-in failed"

post "$AYU" /student/checkin /student/checkin "kode=$CODE" > /dev/null
get "$AYU" /student/checkin "$WORK/checkin.html"
grep -q "sudah tercatat sebelumnya" "$WORK/checkin.html" && pass "second check-in is recognised as already present" || fail "duplicate check-in"

get "$PANITIA" "/committee/attendance?event=$UPCOMING_EVENT&status=Hadir" "$WORK/present.html"
grep -q "Ayu Lestari" "$WORK/present.html" && pass "attendance list shows the student as Hadir" || fail "attendance not recorded"

post "$PANITIA" /committee/checkin/close /committee/attendance "id_event=$UPCOMING_EVENT" > /dev/null
post "$AYU" /student/checkin /student/checkin "kode=$CODE" > /dev/null
get "$AYU" /student/checkin "$WORK/checkin.html"
grep -q "Kode tidak valid" "$WORK/checkin.html" && pass "closed session no longer accepts its code" || fail "closed code still works"

echo "E2E smoke test passed."
