#!/usr/bin/env bash
# Fast developer test loop against a real MySQL, without the full CI build.
#
# One shared MySQL server (container upward-dev-mysql) serves every workspace; each run
# gets its own fresh database, so several people or agents can test at once.
#
#   DEV_DB=upward_pricing bash tests/dev_test.sh                      # all integration tests
#   DEV_DB=upward_pricing bash tests/dev_test.sh tests/foo_integration_test.php
#
# The app image (default upward-containment:test, built with `docker build -t
# upward-containment:test .`) only supplies PHP and its extensions. Code, migrations and
# tests all come from THIS working tree, mounted read-only at /workspace.
set -euo pipefail
export MSYS_NO_PATHCONV=1

network='upward-dev'
database='upward-dev-mysql'
root_password='upward-dev-only'
image="${DEV_IMAGE:-upward-containment:test}"
db_name="${DEV_DB:-upward_dev}"
if ! [[ "${db_name}" =~ ^[a-z0-9_]{3,48}$ ]]; then echo "DEV_DB must be 3-48 of [a-z0-9_]"; exit 2; fi
workspace="${DEV_WORKSPACE:-$(pwd -W 2>/dev/null || pwd)}"

docker network inspect "${network}" >/dev/null 2>&1 || docker network create "${network}" >/dev/null
if ! docker ps --format '{{.Names}}' | grep -qx "${database}"; then
  docker rm -f "${database}" >/dev/null 2>&1 || true
  docker run -d --name "${database}" --network "${network}" -e MYSQL_ROOT_PASSWORD="${root_password}" \
    mysql:9.4 --max-connections=600 >/dev/null
fi
for n in $(seq 1 60); do
  docker exec "${database}" mysqladmin ping -h 127.0.0.1 -uroot -p"${root_password}" --silent >/dev/null 2>&1 && break
  sleep 2
done
sleep 1
docker exec "${database}" mysql -uroot -p"${root_password}" -e \
  "DROP DATABASE IF EXISTS \`${db_name}\`; CREATE DATABASE \`${db_name}\` CHARACTER SET utf8mb4;" 2>/dev/null

run_app() {
  docker run --rm --network "${network}" \
    -e APP_ENV=test -e APP_URL=http://upward.test \
    -e APP_SECRET=dev-test-secret-at-least-32-characters-long \
    -e DB_HOST="${database}" -e DB_USER=root -e DB_PASS="${root_password}" -e DB_NAME="${db_name}" \
    -v "${workspace}:/workspace:ro" "${image}" "$@"
}

echo "== migrate (${db_name})"
run_app php /workspace/bin/migrate.php
echo "== migrate again (must only SKIP)"
second="$(run_app php /workspace/bin/migrate.php)"
if printf '%s\n' "${second}" | grep -q '^APPLY '; then echo 'FAIL - second migrate run applied something'; exit 1; fi

tests=("$@")
if [ ${#tests[@]} -eq 0 ]; then tests=(tests/*_integration_test.php); fi
status=0
for test_path in "${tests[@]}"; do
  echo "== ${test_path}"
  run_app php "/workspace/${test_path}" || status=1
done
exit "${status}"
