# Deploying Upward to Railway

This is the go-live runbook. The app runs as **two Railway services** in one project:

1. **web** — the PHP/Apache app (built from the root `Dockerfile`, app code baked in).
2. **MySQL** — Railway's managed MySQL 8 plugin (the only database we need — no Postgres, no Redis).

Plus one scheduled **cron** that drives the email lifecycle engine.

---

## What you need to supply
| Thing | Why |
|---|---|
| Railway account | hosting |
| Your domain | point it at the web service |
| **Resend** API key + a verified sending domain | transactional + lifecycle email |
| (optional) GA4 Measurement ID + Meta Pixel ID | analytics |
| (optional) Telepress / OpenAI / Anthropic key | live AI concierge |

---

## Step 1 — Create the project + MySQL
1. New Project → **Deploy from GitHub repo** → `disputestrike/UPWARD-MLM-SOFT`.
2. In the project, **+ New → Database → Add MySQL**. This creates a `MySQL` service exposing `MYSQLHOST`, `MYSQLPORT`, `MYSQLUSER`, `MYSQLPASSWORD`, `MYSQLDATABASE`.

## Step 2 — Import the database
The schema + data live in `databse/upwardint24_upward__mysqldump.sql` (kept out of the image on purpose).

```bash
# from your machine, with the Railway CLI installed and linked to the project
railway link
railway connect MySQL          # opens a mysql shell to the managed DB
# then, in another terminal, pipe the dump in:
railway run --service MySQL mysql < databse/upwardint24_upward__mysqldump.sql
# (or use the connection string Railway shows: mysql -h <host> -P <port> -u <user> -p<pass> <db> < dump.sql)
```

## Step 3 — Configure the web service variables
On the **web** service → Variables, add these. Use Railway **reference variables** (`${{MySQL.VAR}}`) so they auto-fill from the DB plugin:

| Variable | Value |
|---|---|
| `DB_HOST` | `mysql.railway.internal` — **private networking**. The legacy code connects port-less, so use the internal host on 3306, NOT the public proxy (`MYSQLHOST`) which uses a random port. (If your DB service isn't named "MySQL", it's `<service-name>.railway.internal`.) |
| `DB_PORT` | `3306` |
| `DB_USER` | `${{MySQL.MYSQLUSER}}` |
| `DB_PASS` | `${{MySQL.MYSQLPASSWORD}}` |
| `DB_NAME` | `${{MySQL.MYSQLDATABASE}}` |
| `ADMIN_PASS` | a strong password for the new `/m/admin` (defaults to `upward-admin-2026`) |
| `PAYPAL_CLIENT_ID` / `PAYPAL_SECRET` / `PAYPAL_ENV` | live checkout (`PAYPAL_ENV` = `live` or `sandbox`) |
| `COMMISSION_RATE` | ambassador commission, e.g. `0.15` (default 15%) |
| `APP_URL` | `https://your-domain.com` (full URL, used in email links) |
| `APP_SECRET` | a long random string (signs unsubscribe links) |
| `RESEND_API_KEY` | `re_...` from Resend |
| `RESEND_FROM` | `Upward <hello@your-domain.com>` (domain must be verified in Resend) |
| `CRON_SECRET` | a long random string (guards the cron URL) |
| `GA4_ID` | `G-XXXX` (optional) |
| `META_PIXEL_ID` | `XXXXXXXXXX` (optional) |
| `AI_PROVIDER` | `openai` \| `anthropic` \| `cerebras` (optional) |
| `AI_API_KEY` | the LLM key (optional) |
| `AI_MODEL` | model name (optional) |
| `LIFECYCLE_SCANS` | `1` only when you're ready to send replenishment/win-back to real customers (leave unset at first) |

> The build uses the root `Dockerfile`; `railway.json` rebinds Apache to Railway's `$PORT` automatically. No extra port config needed.

## Step 4 — Schedule the lifecycle cron
Add a **cron** to the web service (Settings → Cron Schedule) — or a separate service using the same image:

- **Schedule:** `*/15 * * * *` (every 15 min)
- **Command:** `php /var/www/html/m/cron.php`

This sends queued emails and generates abandoned-cart reminders. (Alternatively hit `https://your-domain.com/m/cron.php?key=$CRON_SECRET` from any external scheduler.)

## Step 5 — Custom domain
web service → Settings → **Networking → Custom Domain** → enter your domain → add the **CNAME** Railway shows to your DNS. Wait for the green check, then set `APP_URL` to that domain and redeploy.

---

## Post-deploy checklist
- [ ] `https://your-domain.com/m/` loads (the premium store)
- [ ] Register a test account → lands on `/m/account.php`, password stored as bcrypt
- [ ] Log in / log out works; existing accounts still log in (auto-upgraded to bcrypt)
- [ ] Add to cart → cart math, discount codes, free-ship bar, Subscribe & Save all correct
- [ ] Popup capture returns `WELCOME10`; a welcome email arrives (Resend live)
- [ ] `forgot.php` sends a real reset email; the link resets the password
- [ ] Cron run shows `sent>0` once `RESEND_API_KEY` is set
- [ ] `display_errors` is Off (no PHP errors leak)

## Notes & decisions still open
- **Homepage:** `/` currently serves the **legacy** site; the new store is `/m/`. To make the new store the front door, add a root redirect (one line) — flagged for your go-ahead, since it changes what every visitor sees.
- **Member/franchise passwords** (the MLM `user_registration` table) are still plaintext. Customer passwords (storefront) are now hashed-on-login. If you keep those panels, they should get the same bcrypt treatment.
- **Secrets:** never commit real keys. They live only in Railway Variables.
