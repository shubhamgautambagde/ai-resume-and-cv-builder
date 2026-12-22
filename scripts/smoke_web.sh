#!/usr/bin/env bash
# Functional smoke test against a running local server (default http://127.0.0.1:8000).
# Usage: BASE_URL=http://127.0.0.1:8000 bash scripts/smoke_web.sh
set -uo pipefail

BASE="${BASE_URL:-http://127.0.0.1:8000}"
PASS=0
FAIL=0

check_code() {
  local expected="$1" actual="$2" label="$3"
  if [[ "$actual" == "$expected" ]]; then
    PASS=$((PASS + 1)); echo "[ok]   $label ($actual)"
  else
    FAIL=$((FAIL + 1)); echo "[FAIL] $label (expected $expected, got $actual)"
  fi
}

extract_token() {
  local meta input
  meta="$(grep -o 'name="csrf-token" content="[^"]*"' "$1" | head -1 | sed 's/.*content="//; s/"$//')"
  if [[ -n "$meta" ]]; then printf '%s' "$meta"; return; fi
  input="$(grep -o 'name="_csrf" value="[^"]*"' "$1" | head -1 | sed 's/.*value="//; s/"$//')"
  printf '%s' "$input"
}

USER_JAR="$(mktemp)"
ADMIN_JAR="$(mktemp)"
BODY="$(mktemp)"

# ---------- Public pages ----------
for path in / /features /pricing /faq /contact /privacy /terms /login /register /wizard; do
  code="$(curl -s -o /dev/null -w '%{http_code}' "$BASE$path")"
  check_code 200 "$code" "public GET $path"
done

# ---------- Registration ----------
curl -s -c "$USER_JAR" -b "$USER_JAR" "$BASE/register" -o "$BODY"
TOKEN="$(extract_token "$BODY")"
SMOKE_EMAIL="smoke.$(date +%s)@example.test"
code="$(curl -s -o /dev/null -w '%{http_code}' -c "$USER_JAR" -b "$USER_JAR" \
  -d "_csrf=$TOKEN" -d "full_name=Smoke User" -d "email=$SMOKE_EMAIL" \
  -d "password=SmokePass123!" -d "password_confirmation=SmokePass123!" \
  "$BASE/register")"
check_code 302 "$code" "POST /register creates account"

code="$(curl -s -o "$BODY" -w '%{http_code}' -b "$USER_JAR" -c "$USER_JAR" "$BASE/dashboard")"
check_code 200 "$code" "GET /dashboard after register"
code="$(curl -s -o "$BODY" -w '%{http_code}' -b "$USER_JAR" "$BASE/resumes")"
check_code 200 "$code" "GET /resumes"

# ---------- JSON API: create resume ----------
curl -s -b "$USER_JAR" -c "$USER_JAR" "$BASE/resumes" -o "$BODY"
TOKEN="$(extract_token "$BODY")"
code="$(curl -s -o "$BODY" -w '%{http_code}' -b "$USER_JAR" \
  -H "X-CSRF-Token: $TOKEN" -H 'Content-Type: application/json' \
  -d '{"title":"Smoke Resume","full_name":"Smoke User","job_title":"Analyst","email":"smoke.user@example.test","layout_key":"one_column"}' \
  "$BASE/api/resumes")"
check_code 200 "$code" "POST /api/resumes creates resume"
RESUME_ID="$(php -r '$j=json_decode(file_get_contents($argv[1]),true); echo $j["id"] ?? $j["resume"]["id"] ?? "";' "$BODY")"
echo "       resume id = $RESUME_ID"

if [[ -n "$RESUME_ID" ]]; then
  for path in "/resume/$RESUME_ID" "/resume/$RESUME_ID/preview" "/resume/$RESUME_ID/print" \
              "/resume/$RESUME_ID/versions" "/resume/$RESUME_ID/cover-letter" "/billing" \
              "/account/profile" "/account/security" "/account/sessions"; do
    code="$(curl -s -o /dev/null -w '%{http_code}' -b "$USER_JAR" "$BASE$path")"
    check_code 200 "$code" "auth GET $path"
  done

  # Suggestions (local engine; must be pending and never auto-published)
  code="$(curl -s -o "$BODY" -w '%{http_code}' -b "$USER_JAR" \
    -H "X-CSRF-Token: $TOKEN" -H 'Content-Type: application/json' \
    -d '{"section_type":"experience","role_title":"Analyst","company":"ACME","skills":[{"name":"Excel"}]}' \
    "$BASE/api/resumes/$RESUME_ID/suggestions")"
  check_code 200 "$code" "POST suggestions (local provider)"

  # JD match (non-authoritative score)
  code="$(curl -s -o "$BODY" -w '%{http_code}' -b "$USER_JAR" \
    -H "X-CSRF-Token: $TOKEN" -H 'Content-Type: application/json' \
    -d '{"title":"Senior Analyst","description":"Excel, reporting, stakeholder communication, SQL, dashboards, deadlines"}' \
    "$BASE/api/resumes/$RESUME_ID/targets")"
  check_code 200 "$code" "POST JD match target"

  # Version snapshot
  code="$(curl -s -o /dev/null -w '%{http_code}' -b "$USER_JAR" \
    -H "X-CSRF-Token: $TOKEN" -H 'Content-Type: application/json' \
    -d '{"note":"Smoke snapshot"}' "$BASE/api/resumes/$RESUME_ID/versions")"
  check_code 200 "$code" "POST version snapshot"

  # Share link lifecycle
  echo "       sharing resume id=$RESUME_ID"
  code="$(curl -s -o "$BODY" -w '%{http_code}' -b "$USER_JAR" -X POST \
    -H "X-CSRF-Token: $TOKEN" -H 'Content-Type: application/json' -d '{}' \
    "$BASE/api/resumes/$RESUME_ID/shares")"
  echo "       share response: $(cat "$BODY")"
  check_code 200 "$code" "POST share link"
  SHARE_TOKEN="$(php -r '$j=json_decode(file_get_contents($argv[1]),true); echo $j["token"] ?? $j["share"]["token"] ?? "";' "$BODY")"
  if [[ -n "$SHARE_TOKEN" ]]; then
    code="$(curl -s -o /dev/null -w '%{http_code}' "$BASE/share/$SHARE_TOKEN")"
    check_code 200 "$code" "public GET /share/{token}"
  else
    FAIL=$((FAIL + 1)); echo "[FAIL] share token not returned"
  fi

  # JSON export
  code="$(curl -s -o /dev/null -w '%{http_code}' -b "$USER_JAR" "$BASE/api/resumes/$RESUME_ID/export")"
  check_code 200 "$code" "GET JSON export"
fi

# ---------- Admin RBAC ----------
curl -s -c "$ADMIN_JAR" -b "$ADMIN_JAR" "$BASE/login" -o "$BODY"
ATOKEN="$(extract_token "$BODY")"
code="$(curl -s -o /dev/null -w '%{http_code}' -c "$ADMIN_JAR" -b "$ADMIN_JAR" \
  -d "_csrf=$ATOKEN" -d "email=admin@resumeforge.test" -d "password=AdminStrong123!" \
  "$BASE/login")"
check_code 302 "$code" "POST /login administrator"
for path in /admin /admin/users /admin/audits /admin/settings /admin/resumes; do
  code="$(curl -s -o /dev/null -w '%{http_code}' -b "$ADMIN_JAR" "$BASE$path")"
  check_code 200 "$code" "admin GET $path"
done

# ---------- Unauthenticated API must not mutate data ----------
code="$(curl -s -o /dev/null -w '%{http_code}' -X POST -H 'Content-Type: application/json' -d '{}' "$BASE/api/resumes")"
check_code 419 "$code" "guest POST /api/resumes rejected (CSRF required)"

rm -f "$USER_JAR" "$ADMIN_JAR" "$BODY"
echo "----------------------------------------"
echo "Smoke result: PASS=$PASS FAIL=$FAIL"
[[ "$FAIL" -eq 0 ]]
