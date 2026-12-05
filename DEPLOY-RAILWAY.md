# Deploying Upward to Railway

The server side of [docs/GO-LIVE.md](docs/GO-LIVE.md). Both documents name the same settings and the same order.
The old export is loaded into the production database before the first deploy (owner decision, 2026-10-11) and is
never committed to the repository or copied into the image.

## The release, every time
1. **Check the image.** It needs Docker only:

       docker build --tag upward-containment:test .
       CI_IMAGE_ONLY=1 bash tests/ci_integration.sh

   The script runs the pre-deploy command from `railway.json`, starts the site the way Railway starts it (with an
   empty volume at `/var/www/data`) and checks the health endpoint, the shop, a product page, a Learn article, the
   scheduler and the upload folders. It must end with `PRODUCTION IMAGE PASS`. Leave `CI_IMAGE_ONLY` out to run every
   integration test as well.
2. **Merge to `main`.** Changes reach `main` through a pull request. On the live project the `autodeploy` cron
   service (below) deploys `main` within five minutes of a merge.
3. **Back up** the database (`mysqldump --single-transaction`) before any deploy that carries a new migration, and
   keep Railway's own database backups on.
4. **Deploy from `main`.** `tools/railway_go_live.py` runs `railway up` from the folder it is started in, so start it
   from a checkout of `main` at the merged commit. Never deploy `main` as it was before the merge.

## Services
- **MySQL 9.4**, private networking. Create it first and load the old export from your own computer
  (`mysql -h HOST -P PORT -u USER -p DATABASE < export.sql`) before the first deploy: the migrations adopt the old
  products and carry the old data forward.
- **Web**, built from the root `Dockerfile`, with a volume mounted at `/var/www/data` (product photos, payment
  proofs, support files and lab reports live there and must survive a deploy).
- **www-redirect**: the `nginx:1.27-alpine` image with a start command that answers every request with a 301 to
  `https://livingupward.com` plus the path. It holds `www.livingupward.com`: the trial plan allows one custom domain
  per service, and the web service holds `livingupward.com`.
- **autodeploy**: a cron service (`*/5 * * * *`) built from `deploy/autodeploy`. Railway's GitHub app cannot see this
  repository from the live workspace, so merges do not deploy by themselves; it deploys `main` once when `main` moves.
  Variables: `RAILWAY_DEPLOY_TOKEN` (project token), `TARGET_SERVICE_ID`, `TARGET_ENVIRONMENT_ID`.
- **Scheduler**: runs inside the web service every 15 minutes (`CRON_IN_CONTAINER`, on unless set to `0`;
  `CRON_INTERVAL_SECONDS`, default 900). A separate Railway cron that runs `php m/cron.php` also works; a database
  lock keeps two runs from overlapping. An HTTP call to `m/cron.php` must be a POST with `CRON_SECRET` in the
  `X-Cron-Secret` header.

`railway.json` runs `php /opt/upward/bin/migrate.php && php /opt/upward/bin/launch-prepare.php` before each deploy
and uses `/health.php` as the health check. Railway reads it only for services that used it before 2026-08-28; on a
newer service (the live one) set both in the service's Settings > Deploy instead; its health check path is
`/health`, because that field refuses a dot (`.htaccess` maps `/health` to `/health.php`). A migration that fails blocks the release. An applied migration file is
never edited: add a new one. The pre-deploy step refuses a database without the old export unless `FRESH_DB=1` is
set for a deliberately fresh install. `start.sh` runs the same two scripts again on every start, before Apache
(`MIGRATE_ON_BOOT`, on unless `0`): on 2026-12-03 no deploy ran the pre-deploy step or the health check, and the
site ran for hours on an empty database. `/health.php` answers 200 only with a reachable
database holding every migration (`"schema":true`), an https `APP_URL`, an `APP_SECRET` of 32 characters or more and
at least one named admin.

## Settings on the server
**Required before the first deploy**

| Variable | Value |
|---|---|
| `APP_ENV` | `production` |
| `APP_URL` | The https address of the site. Use the address Railway gives the service at first (the health check needs it), then the real domain |
| `APP_SECRET` | 32 or more random characters (`openssl rand -hex 32`) |
| `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASS`, `DB_NAME` | The MySQL service's values |
| `ADMIN_OPERATORS_JSON` | Two named admins, each with a `"totp_secret"` (the go-live run adds the secrets and writes each setup link to the credentials file). More people are invited in Admin > Admin users |
| `CRON_SECRET` | 32 or more random characters |
| `TRUST_PROXY_HEADERS` | `1` on Railway. `cloudflare` when the site is behind Cloudflare. Without it every visitor shares one address: sign-in limits count the whole site as one visitor and prices cannot follow the visitor's country |

**Keys** (the site runs without them: shoppers can only reserve an order, and no email leaves)

| Variable | For |
|---|---|
| `PAYSTACK_SECRET_KEY`, `PAYSTACK_PUBLIC_KEY` | Paystack, live keys (test keys are refused in production) |
| `PAYPAL_CLIENT_ID`, `PAYPAL_SECRET`, `PAYPAL_WEBHOOK_ID`, `PAYPAL_MERCHANT_ID`, `PAYPAL_ENV=live` | PayPal for US-dollar orders. `PAYPAL_MERCHANT_ID` is the account that must receive the money: a payment that names another merchant waits in Payments to review |
| `RESEND_API_KEY`, `RESEND_FROM`, `RESEND_WEBHOOK_SECRET` | Email. Needed for sign-in: carried-over members set their password from an emailed link |

**Optional**

| Variable | For |
|---|---|
| `TAX_STATE`, `TAX_RATE` | US sales tax on orders shipped to one state. Without them none is charged, and the owner records "none" in Admin > Switches |
| `MONEY_BACK_DAYS` | The money-back guarantee, 30 by default; 0 switches it off everywhere |
| `META_CAPI_TOKEN` | Purchases and sign-ups sent to Meta from the server (the Conversions API). A secret, so a server variable only. The public IDs (`GA4_ID`, `META_PIXEL_ID`, `GOOGLE_ADS_ID`, `GOOGLE_ADS_PURCHASE_LABEL`, `TIKTOK_PIXEL_ID`) are entered in Admin > Switches > Values; a server variable of the same name still wins. All of them load only after a visitor accepts cookies, never with Global Privacy Control |
| `SMS_PROVIDER=termii`, `TERMII_API_KEY`, `TERMII_SENDER_ID` | Nigerian order texts (shipped, out for delivery, delivered), phone codes, pickup codes. Without them SMS is only logged |
| `TERMII_BASE_URL`, `TERMII_CHANNEL` (optional) | API base URL from the Termii dashboard (blank = https://api.ng.termii.com); route `generic` (default) or `dnd` |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | "Continue with Google" for shoppers (never the Business Center or admin). Both or the button stays hidden. Create a Web application OAuth client in Google Cloud Console with the redirect URI `https://livingupward.com/m/google-callback.php`; Admin > Launch checklist has the steps. The secret is a server variable only |
| `GEOIP_SOURCE_URL=off` | Stops the monthly download of the free IP-to-country list (not needed behind Cloudflare) |
| `UPLOAD_DIR`, `MANUAL_PAYMENT_UPLOAD_DIR`, `SUPPORT_UPLOAD_DIR`, `LAB_REPORT_DIR` | Only to move a data folder. The image defaults all four to folders under `/var/www/data` |

**Do not set on the server.** The owner sets these in Admin > Switches, where every change is recorded. A server
variable of the same name wins and leaves the admin with no button for it. The go-live run removes the old ones.
- Every switch: `STOREFRONT_ENABLED`, `CHECKOUT_ENABLED`, `PROMOTIONS_ENABLED`, `SUBSCRIPTIONS_ENABLED`,
  `COMMISSIONS_ENABLED`, `PAYOUTS_ENABLED`, `EMAIL_SENDING_ENABLED`, `PARTNER_EMAIL_ENABLED`, `BROADCASTS_ENABLED`,
  `LIFECYCLE_SCANS`, `NEW_ORDER_ALERTS`, `CHALLENGES_ENABLED`, `CONCIERGE_ENABLED`, `IMPACT_PROGRAM_ENABLED`,
  `PARTNER_PROGRAM_ENABLED`, `PARTNER_APPLICATIONS_ENABLED`.
- Every approval (`PRODUCT_APPROVAL_REF`, `CLAIMS_APPROVAL_REF`, `PRICING_APPROVAL_REF`, `FULFILLMENT_APPROVAL_REF`
  and the others listed on that page) and the values there (`OWNER_ALERT_EMAIL`, `SUBSCRIPTION_DISCOUNT_PERCENT`,
  `WELCOME_OFFER_CODE`, `CHALLENGE_PRIVACY_REF`, `US_SALES_TAX` and the rest).
- `ADMIN_PASSWORD_HASH`: a setup login for a site with no named admin. The go-live run removes it.
- `SHIPPING_FLAT_RATE`, `FREE_SHIPPING_THRESHOLD`, `PUBLIC_PRODUCT_IDS`: no longer needed. Delivery prices are in
  Admin > Shipping and the shop shows the products published in Admin > Products.

## By hand, in this order
1. MySQL service, then load the old export.
2. Web service from the repository with the volume at `/var/www/data`, and the required settings above.
3. Check the image, merge, back up, deploy from `main`. `/health.php` must answer 200.
4. In a Railway shell: `LEGACY_IMPORT_ENABLED=1 php /opt/upward/bin/legacy-preservation.php` (dry run), the same with
   `--apply`, then `php /opt/upward/bin/legacy-repair.php` and `php /opt/upward/tools/legacy_data_checks.php`.
5. Add the keys, point the domain, set `APP_URL` to it. `livingupward.com` is on the web service and
   `www.livingupward.com` on www-redirect (CNAME and `_railway-verify.www` TXT at the registrar); on a plan with two
   domains per service both can sit on the web service, which sends the other one to the `APP_URL` host.
6. Continue with docs/GO-LIVE.md from "After the run".
