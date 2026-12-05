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
FINISHED_EVENT=1   # "[Demo] Seminar Karier Software Engineer" (3 students present)

# --- M3: landing, assets, headers, brute force -----------------------------
curl -s -D "$WORK/landing.h" -o "$WORK/landing.html" "$BASE/"
grep -q 'id="campus-canvas"' "$WORK/landing.html" && pass "landing page renders the 3D canvas" || fail "landing page"
grep -q "Workshop Git dan GitHub" "$WORK/landing.html" && pass "landing lists published demo events" || fail "landing events"
grep -qi "^content-security-policy: default-src 'self'" "$WORK/landing.h" && pass "CSP header is sent" || fail "missing CSP"
grep -qi "^x-frame-options: DENY" "$WORK/landing.h" && pass "framing is denied" || fail "missing X-Frame-Options"
for asset in /public/assets/vendor/three/three.module.min.js /public/assets/js/landing/campus-scene.js /public/assets/fonts/plus-jakarta-sans.woff; do
    [ "$(curl -s -o /dev/null -w '%{http_code}' "$BASE$asset")" = "200" ] || fail "asset $asset not served"
done
pass "Three.js, scene and fonts are served locally"
size="$(curl -s -o /dev/null -w '%{size_download}' -H 'Accept-Encoding: gzip' --compressed "$BASE/")"
[ "$size" -lt 60000 ] && pass "landing HTML is small ($size bytes)" || fail "landing HTML too large ($size bytes)"

# SQL injection probes on public inputs must not error or leak.
for probe in "' OR '1'='1" "1; DROP TABLE users;--" "\" OR 1=1 --"; do
    status="$(curl -s -o "$WORK/sqli.html" -w '%{http_code}' -G --data-urlencode "kode=$probe" "$BASE/verify")"
    { [ "$status" = "404" ] || [ "$status" = "422" ] || [ "$status" = "200" ]; } || fail "verify returned $status for SQL probe"
    grep -qi "mysqli\|SQL syntax\|Fatal error" "$WORK/sqli.html" && fail "SQL error leaked for probe"
done
pass "SQL injection probes on /verify are handled without errors"

BRUTE="$WORK/brute.jar"
: > "$BRUTE"
for i in 1 2 3 4 5 6; do
    post "$BRUTE" /login /login "username=demo.eka" "password=wrong-password-$i" > /dev/null
done
get "$BRUTE" /login "$WORK/throttled.html"
grep -q "Terlalu banyak percobaan login" "$WORK/throttled.html" && pass "login is throttled after 5 failures" || fail "no login throttling"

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

# --- #10 Generated, verifiable certificates ----------------------------------
post "$PANITIA" /committee/certificates/generate /committee/certificates "id_event=$FINISHED_EVENT" "skkm_points=2" > /dev/null
get "$PANITIA" "/committee/certificates?event=$FINISHED_EVENT" "$WORK/certs.html"
grep -q "3 sertifikat diterbitkan" "$WORK/certs.html" && pass "committee issues certificates to all 3 present students" || fail "bulk issue"
VCODE="$(grep -o 'data-verify-code="[A-Z0-9-]*"' "$WORK/certs.html" | head -1 | sed 's/.*="//; s/"$//')"
[[ "$VCODE" =~ ^[2-9A-HJ-NP-Z]{4}-[2-9A-HJ-NP-Z]{4}-[2-9A-HJ-NP-Z]{4}$ ]] && pass "certificate has a verification code ($VCODE)" || fail "no verification code"

curl -s -o "$WORK/verify.html" "$BASE/verify?kode=${VCODE,,}"
grep -q 'data-verify-status="Terbit"' "$WORK/verify.html" && pass "public /verify confirms the certificate without login" || fail "verify page"
! grep -q "@demo.campushub.test" "$WORK/verify.html" && pass "verify page does not expose e-mail addresses" || fail "verify leaks e-mail"
code="$(curl -s -o /dev/null -w '%{http_code}' "$BASE/verify?kode=AAAA-AAAA-AAAA")"
[ "$code" = "404" ] && pass "unknown code returns 404" || fail "unknown code returned $code"

post "$PANITIA" /committee/certificates/generate /committee/certificates "id_event=$FINISHED_EVENT" "skkm_points=2" > /dev/null
get "$PANITIA" "/committee/certificates?event=$FINISHED_EVENT" "$WORK/certs.html"
grep -q "Tidak ada peserta hadir yang belum memiliki sertifikat" "$WORK/certs.html" && pass "issuing twice creates no duplicates" || fail "duplicate certificates"

get "$AYU" /student/certificates "$WORK/mine.html"
CERT_ID="$(grep -o '/certificates/download?id=[0-9]*' "$WORK/mine.html" | head -1 | sed 's/.*id=//')"
[ -n "$CERT_ID" ] && pass "student sees a download link" || fail "no download link for student"
curl -s -b "$AYU" -o "$WORK/cert.pdf" "$BASE/certificates/download?id=$CERT_ID"
[ "$(head -c 5 "$WORK/cert.pdf")" = "%PDF-" ] && pass "student downloads a real PDF" || fail "download is not a PDF"
grep -qa "Ayu Lestari" "$WORK/cert.pdf" && pass "the PDF is issued to the right student" || fail "PDF has the wrong name"

echo "E2E smoke test passed."
