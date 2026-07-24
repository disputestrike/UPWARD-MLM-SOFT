# Running Upward locally

The containment stack uses PHP 8.4, Apache, and MySQL 8.

## Prerequisites

- Docker Desktop with the Docker engine running.
- A local, untracked `.env` file.

At minimum, set:

```dotenv
UPWARD_DEV_DB_PASSWORD=generate-a-local-password
APP_SECRET=generate-at-least-32-random-bytes
ADMIN_PASSWORD_HASH=copy-a-php-password-hash-here
```

Never reuse production credentials locally.

## Start

```powershell
docker compose up -d --build
```

The database starts empty. Apply reviewed schema-only migrations and synthetic
fixtures. Production exports and real customer identities are prohibited.

The modern storefront is available at `http://localhost:8080/m/`. Legacy
member, franchise, gateway, and CMS applications are not part of the production
runtime and should not be used for new development.

The local database is available only on `127.0.0.1:9045`, uses the
`upward_local` database, and reads its password from
`UPWARD_DEV_DB_PASSWORD`.

## Stop or reset

```powershell
docker compose down
docker compose down -v
```

The second command removes the local database volume. Use only synthetic data
that can safely be recreated.

## Verification

```powershell
php tests/unit_test.php
php tests/security_invariants.php
```

Run `tests/smoke.sh` from a shell with `curl` after the schema-only migration
package is available. Do not expose a local stack to the public internet.
