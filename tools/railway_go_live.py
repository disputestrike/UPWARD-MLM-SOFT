"""
Upward go-live on Railway, in one run. Needs: the Railway CLI logged in (railway whoami), this folder linked to the
UPWARD project (railway link), an active Railway plan, and the old database export at --export. Payment and email
keys are set separately (railway variable set PAYSTACK_SECRET_KEY ... etc.); the site works without them (reserved
orders) and starts taking cards the moment they are set.

    python tools/railway_go_live.py --export "C:/path/full.sql" [--skip-export]

Steps: 1 start the MySQL service and wait; 2 load the export over the public TCP proxy (mysql client from the
upward-dev-mysql Docker container); 3 deploy the web service (railway up; the pre-deploy step migrates, sets stock
and publishes); 4 wait for /health.php; 5 run the preservation import, the network repair and the data checks
inside the web container; 6 print what is left for the owner. Nothing secret is printed.
"""
import argparse, base64, json, os, re, secrets, subprocess, sys, time, urllib.parse, urllib.request

RW = os.environ.get('RAILWAY_CLI', r'C:\Users\benxp\AppData\Roaming\npm\railway.cmd')
# The live project since 2026-12-03 is "intelligent-courage" in the upwardbio workspace (the older "UPWARD" project,
# e7425b56-..., never went live). Another project can be named without editing this file.
PROJECT = os.environ.get('UPWARD_RAILWAY_PROJECT', '2d3d6eb3-35af-4b6d-a606-cb7cddc081be')
ENV = os.environ.get('UPWARD_RAILWAY_ENVIRONMENT', '765521b8-0444-43d0-9b58-0511781b57f5')
MYSQL_SERVICE = os.environ.get('UPWARD_RAILWAY_MYSQL_SERVICE', 'b966a620-53d5-4786-b151-ab6c202adc0b')
WEB = os.environ.get('UPWARD_RAILWAY_WEB_SERVICE', 'UPWARD-MLM-SOFT')
API = 'https://backboard.railway.com/graphql/v2'

def token():
    d = json.load(open(os.path.expanduser('~/.railway/config.json'), encoding='utf-8'))
    return (d.get('user') or {}).get('accessToken') or ''

def gql(q, v=None):
    req = urllib.request.Request(API, data=json.dumps({'query': q, 'variables': v or {}}).encode(),
                                 headers={'Content-Type': 'application/json', 'Authorization': 'Bearer ' + token(), 'User-Agent': 'railway-cli/5.4.1'})
    with urllib.request.urlopen(req, timeout=90) as r: return json.loads(r.read().decode())

def cli(*args, stdin=None, timeout=900):
    r = subprocess.run([RW, *args], input=stdin, capture_output=True, text=True, timeout=timeout)
    return r.returncode, (r.stdout or '') + (r.stderr or '')

def say(s): print(s, flush=True)

def deployment_status(service_id):
    d = gql('query($s:String!,$e:String!){ deployments(input:{serviceId:$s, environmentId:$e}, first:1){ edges { node { status } } } }', {'s': service_id, 'e': ENV})
    try: return d['data']['deployments']['edges'][0]['node']['status']
    except Exception: return 'NONE'

def mysql_public():
    code, out = cli('variable', 'list', '--service', 'MySQL', '--json')
    d = json.loads(out[out.index('{'):]) if '{' in out else {}
    m = re.match(r'mysql://([^:]+):([^@]+)@([^:/]+):(\d+)/(.+)', d.get('MYSQL_PUBLIC_URL', ''))
    return m.groups() if m else None

def mysql_exec(creds, sql, infile=None):
    user, pw, host, port, db = creds
    cmd = ['docker', 'exec', '-i', '-e', 'MYSQL_PWD=' + pw, 'upward-dev-mysql', 'mysql', '-h', host, '-P', port, '-u', user, '--connect-timeout=30', db]
    if infile:
        with open(infile, 'rb') as f: r = subprocess.run(cmd, stdin=f, capture_output=True, text=True, timeout=3600)
    else:
        r = subprocess.run(cmd + ['-N', '-e', sql], capture_output=True, text=True, timeout=300)
    return r.returncode, (r.stdout + r.stderr).replace(pw, '***')

def with_authenticators(operators_json, credentials_file):
    """Every admin sign-in on the live site needs an authenticator code (go-live audit 2026-11-12, #9). Gives each
    operator in ADMIN_OPERATORS_JSON that has no "totp_secret" a new one and appends its setup link to the credentials
    file, next to the passwords. Returns (json text, how many were added). Nothing here is printed or logged."""
    ops = json.loads(operators_json) if isinstance(operators_json, str) else operators_json
    if not isinstance(ops, list): raise ValueError('ADMIN_OPERATORS_JSON is not a list of operators')
    added = []
    for op in ops:
        if not isinstance(op, dict) or str(op.get('totp_secret') or '').strip(): continue
        op['totp_secret'] = base64.b32encode(secrets.token_bytes(20)).decode('ascii').rstrip('=')
        added.append((str(op.get('email', '')), op['totp_secret']))
    if not added: return (operators_json if isinstance(operators_json, str) else json.dumps(ops, separators=(',', ':'))), 0
    q = urllib.parse.quote
    lines = ['', 'Authenticator setup, added ' + time.strftime('%Y-%m-%d') + '. Every admin sign-in asks for the six-digit code.',
             'Each person adds their own account to an authenticator app (Google Authenticator, Microsoft Authenticator, Authy, 1Password):',
             'paste the setup link into the app, or choose "enter a setup key" and type the key. Keep this file private.']
    for email, secret in added:
        lines += ['  ' + email, '    setup link: otpauth://totp/' + q('Upward Admin:' + email) + '?secret=' + secret + '&issuer=' + q('Upward Admin') + '&algorithm=SHA1&digits=6&period=30', '    setup key:  ' + secret]
    with open(credentials_file, 'a', encoding='utf-8') as f: f.write('\n'.join(lines) + '\n')
    return json.dumps(ops, separators=(',', ':')), len(added)

def main():
    ap = argparse.ArgumentParser(); ap.add_argument('--export', default=''); ap.add_argument('--skip-export', action='store_true')
    ap.add_argument('--reimport', action='store_true', help='run the old-member import again even though an earlier run is reconciled')
    a = ap.parse_args()
    code, out = cli('whoami'); say('railway: ' + out.strip().splitlines()[0] if out.strip() else 'railway: not logged in');
    if code != 0: sys.exit('log in first: railway login')

    say('0. web service variables (from C:/Users/benxp/upward-launch-secrets.json, written by the launch session; values are never printed)')
    secrets_file = os.environ.get('UPWARD_SECRETS', 'C:/Users/benxp/upward-launch-secrets.json')
    sec = json.load(open(secrets_file)) if os.path.isfile(secrets_file) else {}
    # The two admin operators each get an authenticator secret. The setup links go into the credentials file beside the
    # passwords (written first, so a secret is never set that the owner cannot read) and the secrets file is saved, so a
    # second run keeps the same secrets. Neither the secrets nor the links are printed.
    if sec.get('ADMIN_OPERATORS_JSON'):
        credentials_file = os.environ.get('UPWARD_CREDENTIALS', 'C:/Users/benxp/upward-launch-credentials.txt')
        try: sec['ADMIN_OPERATORS_JSON'], added = with_authenticators(sec['ADMIN_OPERATORS_JSON'], credentials_file)
        except Exception as e: sys.exit('the admin operators could not be given authenticator secrets (' + type(e).__name__ + '); nothing was changed on Railway')
        if added:
            with open(secrets_file, 'w', encoding='utf-8') as f: json.dump(sec, f, indent=1)
            say('   authenticator secrets added for ' + str(added) + ' admin operator(s): the setup links are in ' + credentials_file + ' (not shown here)')
    fixed = {'APP_ENV': 'production', 'TRUST_PROXY_HEADERS': '1', 'CRON_IN_CONTAINER': '1', 'UPLOAD_DIR': '/var/www/data/product-images', 'PAYMENT_CURRENCY': 'USD',
             'DB_HOST': '${{MySQL.MYSQLHOST}}', 'DB_PORT': '${{MySQL.MYSQLPORT}}', 'DB_USER': '${{MySQL.MYSQLUSER}}', 'DB_PASS': '${{MySQL.MYSQLPASSWORD}}', 'DB_NAME': '${{MySQL.MYSQLDATABASE}}'}
    for k in ('APP_SECRET', 'CRON_SECRET', 'ADMIN_OPERATORS_JSON'):
        if sec.get(k): fixed[k] = sec[k]
    code, out = cli('variable', 'list', '--service', WEB, '--json')
    have = json.loads(out[out.index('{'):]) if '{' in out else {}
    # /health.php is the deploy's health check (railway.json) and answers 503 without an https APP_URL, an APP_SECRET
    # and an admin login. All three are therefore in place BEFORE railway up: a first deploy that fails its health
    # check is never retried, and this script would wait 15 minutes and stop at "health not yet".
    if not (fixed.get('APP_SECRET') or have.get('APP_SECRET')): sys.exit('APP_SECRET is neither in the secrets file nor on the web service: /health.php would answer 503 and the deploy would fail')
    if not (fixed.get('ADMIN_OPERATORS_JSON') or have.get('ADMIN_OPERATORS_JSON')): say('   WARNING: no ADMIN_OPERATORS_JSON in the secrets file or on the web service. /health.php answers 503, and the deploy fails, unless the database already holds an active admin operator')
    try: no_code = [op for op in json.loads(fixed.get('ADMIN_OPERATORS_JSON') or have.get('ADMIN_OPERATORS_JSON') or '[]') if not str(op.get('totp_secret') or '').strip()]
    except Exception: no_code = []
    if no_code: say('   WARNING: ' + str(len(no_code)) + ' admin operator(s) have no totp_secret. On the live site a password-only sign-in opens Admin > Admin users only (to invite named operators who add an authenticator)')
    domain = have.get('RAILWAY_PUBLIC_DOMAIN', '')
    if not domain:
        cli('domain', '--service', WEB); code, out = cli('variable', 'list', '--service', WEB, '--json')
        domain = (json.loads(out[out.index('{'):]) if '{' in out else {}).get('RAILWAY_PUBLIC_DOMAIN', '')
    if not domain: sys.exit('the web service has no public address yet (railway domain --service ' + WEB + '): APP_URL cannot be set, and /health.php needs it')
    url = 'https://' + domain
    if not str(have.get('APP_URL', '')).startswith('https://'): fixed['APP_URL'] = url   # an https APP_URL already there (the real domain) is kept
    for k, v in fixed.items():
        if have.get(k) == v: continue
        c, o = cli('variable', 'set', k, '--stdin', '--service', WEB, '--skip-deploys', '--json', stdin=v)
        say('   ' + k + (' set' if c == 0 else ' FAILED'))
    # the old on/off variables: gone, so Admin > Switches decides
    for k in ['STOREFRONT_ENABLED', 'CHECKOUT_ENABLED', 'COMMISSIONS_ENABLED', 'PAYOUTS_ENABLED', 'SUBSCRIPTIONS_ENABLED', 'CONCIERGE_ENABLED', 'LIFECYCLE_SCANS', 'CHALLENGES_ENABLED',
              'CHALLENGE_COMMUNITY_ENABLED', 'CHALLENGE_ENROLLMENT_ENABLED', 'CHALLENGE_PHOTOS_ENABLED', 'CHALLENGE_PUBLIC_RESULTS_ENABLED', 'CHALLENGE_APPROVAL_REF',
              'CHALLENGE_COMMUNITY_APPROVAL_REF', 'CHALLENGE_PRIVACY_REF', 'CHALLENGE_PUBLIC_RESULTS_APPROVAL_REF', 'ADMIN_PASSWORD_HASH', 'DATABASE_URL',
              'MYSQL_DATABASE', 'MYSQL_HOST', 'MYSQL_PASSWORD', 'MYSQL_PORT', 'MYSQL_USER']:
        if k in have: cli('variable', 'delete', k, '--service', WEB, '--skip-deploys', '--json'); say('   ' + k + ' removed')

    say('1. MySQL service')
    if deployment_status(MYSQL_SERVICE) != 'SUCCESS':
        d = gql('mutation($s:String!,$e:String!){ serviceInstanceDeployV2(serviceId:$s, environmentId:$e) }', {'s': MYSQL_SERVICE, 'e': ENV})
        if d.get('errors'): sys.exit('MySQL could not start: ' + d['errors'][0]['message'])
        for _ in range(60):
            time.sleep(10); st = deployment_status(MYSQL_SERVICE); say('   ' + st)
            if st in ('SUCCESS', 'FAILED', 'CRASHED'): break
        if deployment_status(MYSQL_SERVICE) != 'SUCCESS': sys.exit('MySQL did not start')
    creds = mysql_public()
    if not creds: sys.exit('no MYSQL_PUBLIC_URL on the MySQL service')
    for _ in range(12):
        code, out = mysql_exec(creds, 'select 1')
        if code == 0: break
        time.sleep(10)
    if code != 0: sys.exit('MySQL is not reachable over the public proxy: ' + out[:200])
    say('   reachable')

    say('2. the old export')
    code, out = mysql_exec(creds, "select count(*) from information_schema.tables where table_schema=database() and table_name='user_registration'")
    has = out.strip().endswith('1')
    if has: say('   already loaded')
    elif a.skip_export: sys.exit('the database has no export and --skip-export was given')
    else:
        if not os.path.isfile(a.export): sys.exit('--export file not found')
        say('   loading ' + os.path.basename(a.export) + ' (a few minutes)')
        code, out = mysql_exec(creds, '', infile=a.export)
        if code != 0: sys.exit('export load failed: ' + out[:300])
        say('   loaded')

    say('3. web service: railway up')
    code, out = cli('up', '--service', WEB, '--detach', '--yes', timeout=1800)
    say('   ' + out.strip().splitlines()[-1] if out.strip() else '   started')

    say('4. waiting for ' + url + '/health.php')
    ok = False
    for _ in range(90):
        time.sleep(10)
        try:
            with urllib.request.urlopen(url + '/health.php', timeout=20) as r: ok = r.status == 200
        except Exception: ok = False
        if ok: break
    say('   health ' + ('200' if ok else 'not yet; check railway logs'))
    if not ok: sys.exit(1)

    say('5. import, repair, checks (inside the web container)')
    # The import runs once. When an earlier run is already reconciled it is not repeated (ask with --reimport); the
    # old system's passwords and transaction codes are still blanked, in case that run predates the step.
    code, out = mysql_exec(creds, "select count(*) from m_legacy_import_runs where mode='apply' and status='reconciled'")
    done = code == 0 and out.strip().split()[-1:] not in ([], ['0'])
    if done and not a.reimport:
        say('   an import run is already reconciled: not repeated (use --reimport to run it again)')
        first = 'LEGACY_IMPORT_ENABLED=1 php /opt/upward/bin/legacy-preservation.php --blank-old-secrets'
    else:
        first = 'LEGACY_IMPORT_ENABLED=1 php /opt/upward/bin/legacy-preservation.php --apply'
    for cmd in [first, 'php /opt/upward/bin/legacy-repair.php', 'php /opt/upward/bin/launch-prepare.php', 'php /opt/upward/tools/legacy_data_checks.php']:
        code, out = cli('ssh', '--service', WEB, '--', 'sh', '-c', cmd, timeout=1800)
        say('   $ ' + cmd); say('   ' + out.strip()[-800:].replace('\n', '\n   '))

    say('6. live at ' + url)
    say('   left for the owner: payment and email keys (railway variable set PAYSTACK_SECRET_KEY ... PAYSTACK_PUBLIC_KEY ... PAYPAL_CLIENT_ID ... PAYPAL_SECRET ... PAYPAL_WEBHOOK_ID ... PAYPAL_MERCHANT_ID ... PAYPAL_ENV=live ... RESEND_API_KEY ... RESEND_FROM ... RESEND_WEBHOOK_SECRET ... EMAIL_SENDING_ENABLED is on in Admin > Switches), the real domain (railway domain www.livingupward.com, then APP_URL=https://www.livingupward.com), and the second named operator.')

if __name__ == '__main__': main()
