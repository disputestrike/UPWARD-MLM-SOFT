# Running Upward locally (Docker)

This repo ships with a self-contained local stack: **PHP 7.4 + Apache** for the
app and **MySQL 8** for the database. Nothing is installed on your machine
except Docker; everything else lives in containers.

## Prerequisites
- Docker Desktop (running).

## Start it
```powershell
docker compose up -d --build
```
The **first** run builds the PHP image and imports the ~27 MB database, so give
it 1–2 minutes. Watch progress with `docker compose logs -f db`.

## Open it
| Area | URL |
|---|---|
| Frontend / store | http://localhost:8080/ |
| Admin panel (CMS) | http://localhost:8080/cmsadmin/ |
| Member / distributor dashboard | http://localhost:8080/dashboard/ |
| Customer area | http://localhost:8080/customer/ |
| Franchise panel | http://localhost:8080/franchisepanel/ |

Database, for tools like DBeaver / TablePlus / Adminer:
`Host 127.0.0.1  Port 9045  User root  Password root@max05  Database upwardint24_upward`

## Stop / reset
```powershell
docker compose down            # stop (keeps the database)
docker compose down -v         # stop AND wipe the database (re-imports on next up)
```

## What was changed to make it run locally
Only connection settings — everything else is the original code. To see or
revert the originals: `git show pristine-delivery:lib/config.php`.
- `lib/config.php`: `HOSTNAME` `localhost:9045` → `db`; `SITE_URL` → `http://localhost:8080/`
- `stripe/constants.php`: `DB_HOST` `localhost` → `db`

The Docker MySQL is seeded with the same credentials the code expects
(root / root@max05, database `upwardint24_upward`), so no other edits are needed.

## Security note
This code came from a previously-compromised server. **Do not expose it to the
public internet** until the items in `SECURITY-FINDINGS.md` are addressed
(rotate the live Stripe/DB keys, hash admin passwords, fix file-upload
validation). Local Docker use is fine.
