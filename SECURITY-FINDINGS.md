# Security findings — Upward platform handoff

**Date reviewed:** 2026-06-01
**Reviewed from:** vendor delivery `upward_19may.zip` (committed untouched as git tag `pristine-delivery`).

## TL;DR

This code was copied from a **live production server that had been compromised
at some point.** It is real, working software, but the delivery contained
active web-shells (attacker backdoors), the debris of automated hacking-tool
scans, and an injected-file footprint across the whole tree. None of this
stops the app from running — but the site **must not be put back online** until
the items in "Must fix before going live" below are done.

The historical `pristine-delivery` tag preserved the compromised delivery and
must be removed from every public or production-accessible Git ref. Preserve
forensic evidence only in a restricted, access-logged incident archive under
counsel and incident-owner direction. Do not restore files from that tag into
an application tree.

---

## 1. Malware / compromise artifacts found and REMOVED

| What | Where | Notes |
|---|---|---|
| `up.php` (143 KB) | `assets/img/gallery/` | **Active backdoor.** "22XploiterCrew Hidden Uploader" disguised as a JPEG — lets an attacker upload arbitrary files. |
| `admin.php` (945 KB) | `assets/img/gallery/` | Large PHP web-shell (file size is typical of full-featured shells like b374k / WSO / ALFA). |
| `cmd.php`, `mex.php`, `uppp.pHp`, `ups.phP` | `assets/img/gallery/` | 0-byte / neutralized shells (note the case-juggled extensions used to bypass upload filters). |
| `ls.shtml` | `assets/img/gallery/` | Server-Side-Include probe. |
| `shellllalfa32.php` | site root | Neutralized "ALFA" shell stub — the file itself notes a prior malicious infection. |
| 93 × `.{foldername}.php` | every directory | **All exactly 0 bytes.** Mass-injection footprint (a hidden PHP planted in every folder). Harmless now, but a clear sign of a tree-wide infection. |
| 57 scanner artifacts | `cmsadmin/images/` | Web-vuln-scanner debris: `acunetix.txt`, `/etc/passwd` & `win.ini` traversal probes, `ZZZTest*.php/.asp/.jsp/.phtml` upload-bypass tests, code-injection filenames. |
| 23 scanner payloads | (filenames illegal on Windows) | Same attack-scanner family; their filenames can't be written to NTFS, so they were deleted outright. They survive only inside the `pristine-delivery` git commit. |

**Root cause:** the admin image-upload form accepted arbitrary file types and
let them be written into web-served folders. That is how the shells and scanner
files got there. See "unrestricted file upload" below.

## 2. Secrets that must be rotated (treat ALL as compromised)

Because these sat in plaintext on a hacked server, assume they are public:

- **Stripe LIVE keys** — hardcoded in `lib/config.php` (`sk_live_…`, `pk_live_…`). Roll them in the Stripe dashboard.
- **Database password** — a plaintext credential in `lib/config.php` (redacted and removed).
- A Stripe **test** key and a second DB password also appear in `stripe/constants.php`.
- Any SMTP / Razorpay / CCAvenue / Paytm credentials in `mailer/`, `razorpay/`, `stripe/`, and the `ccavenuegateway` DB table.

## 3. Code-level issues to fix BEFORE going live

1. **Passwords were stored in plaintext.**
   - ✅ **Admin — FIXED:** `cmsadmin/check-point.php` now verifies with `password_verify()` and transparently upgrades each admin password to a **bcrypt** hash on first successful login (backward-compatible, no lockout). The debug line that echoed the submitted password was removed.
   - ⏳ **Members / customers / franchise — TODO (coordinated change):** their logins in `post-action.php` use the same plaintext pattern, but the "forgot password" features (`_ForgotPasswordPOC`, etc.) currently **email the user their plaintext password**. Hashing these safely requires first replacing that with a password-reset-link / OTP flow (needs SMTP). Must be done together so ~1,700 members don't lose password recovery.
2. **Unrestricted file upload** (the cause of the breach). Validate file type/extension server-side, store uploads outside the web root, and block PHP execution in upload dirs.
3. **SQL built by string concatenation** throughout (e.g. `"... where user_id='".$id."'"`). SQL-injection risk; move to parameterized queries over time.
4. **`display_errors` is ON** in `lib/config.php`/`.user.ini` — leaks paths and query errors to visitors. Turn off in any public environment.
5. Stale third-party DB credentials are left in unused config files (`lib/classes/config.php`, `dashboard/includes/lib/config.php`) referencing other clients' databases — delete or scrub.

## 4. Good news

- The site's own pages (web root) scanned **clean** of web-shell code signatures — the malware was confined to upload folders, not injected into the application logic.
- The developers had already added hardening (`.htaccess` "MAXTRA SECURITY" rules blocking many shell/scan patterns) and neutralized several shells.
- All commission/business logic and the full 172-table database are intact.
