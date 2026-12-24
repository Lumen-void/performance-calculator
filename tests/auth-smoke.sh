#!/usr/bin/env bash
# Isolated HTTP smoke test; no existing app data or credentials are accessed.
set -euo pipefail
source_dir="$(cd "$(dirname "$0")/.." && pwd)"
test_dir="$(mktemp -d)"
pid=""
cleanup() {
    if [[ -n "$pid" ]]; then kill "$pid" 2>/dev/null || true; wait "$pid" 2>/dev/null || true; fi
    rm -rf "$test_dir"
}
trap cleanup EXIT
mkdir -p "$test_dir/app/data" "$test_dir/app/uploads" "$test_dir/app/scripts"
cp "$source_dir/"*.php "$test_dir/app/"
cp -R "$source_dir/assets" "$source_dir/includes" "$source_dir/partials" "$test_dir/app/"
cp "$source_dir/scripts/create-owner.php" "$test_dir/app/scripts/"
cd "$test_dir/app"
port="$(php -r '$s = stream_socket_server("tcp://127.0.0.1:0"); $name = stream_socket_get_name($s, false); echo substr(strrchr($name, ":"),1);')"
base="http://127.0.0.1:$port"
php -S "127.0.0.1:$port" router.php > "$test_dir/server.log" 2>&1 &
pid=$!
for i in {1..30}; do if curl -fsS "$base/login.php" > /dev/null 2>&1; then break; fi; sleep .1; done

status() { curl -sS -o "$test_dir/response" -w '%{http_code}' "$@"; }
[[ "$(status "$base/")" == "302" ]]
[[ "$(status -d 'username=owner&password=wrong' "$base/login.php")" == "200" ]]
grep -q 'Invalid credentials' "$test_dir/response"
[[ ! -e data/users.json ]]
[[ "$(status "$base/scripts/create-owner.php")" == "404" ]]
php scripts/create-owner.php test-owner > "$test_dir/setup"
generated="$(sed -n 's/^Password: //p' "$test_dir/setup")"
[[ ${#generated} == 32 ]]
php -r '$u = json_decode(file_get_contents("data/users.json"), true); exit(count($u) === 1 && $u[0]["role"] === "owner" && password_verify($argv[1], $u[0]["password_hash"]) ? 0 : 1);' "$generated"
cp data/users.json "$test_dir/existing.json"
if php scripts/create-owner.php another-owner > /dev/null 2>&1; then exit 1; fi
cmp -s data/users.json "$test_dir/existing.json"
[[ "$(status "$base/data/users.json")" == "404" ]]
printf 'sample private upload' > uploads/example.txt
[[ "$(status "$base/uploads/example.txt")" == "404" ]]
[[ "$(status "$base/.git/config")" == "404" ]]
[[ "$(status "$base/assets/style.css")" == "200" ]]
[[ "$(status -d 'username=test-owner&password=wrong' "$base/login.php")" == "200" ]]
grep -q 'Invalid credentials' "$test_dir/response"
[[ "$(status -c "$test_dir/cookies" --data-urlencode "username=test-owner" --data-urlencode "password=$generated" "$base/login.php")" == "302" ]]
[[ "$(status -b "$test_dir/cookies" "$base/index.php")" == "200" ]]
grep -q 'Task Overview' "$test_dir/response"
[[ "$(status -b "$test_dir/cookies" "$base/performance_data.php")" == "200" ]]
# Damaged storage must never be silently overwritten or seed a new account.
printf '{invalid' > data/users.json
cp data/users.json "$test_dir/bad.json"
[[ "$(status -d 'username=test-owner&password=wrong' "$base/login.php")" == "503" ]]
if php scripts/create-owner.php another-owner > /dev/null 2>&1; then exit 1; fi
cmp -s data/users.json "$test_dir/bad.json"
echo 'PASS: bootstrap, repeat protection, invalid storage, login/dashboard, and protected local routes.'
