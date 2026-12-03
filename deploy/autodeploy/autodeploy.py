"""Deploy `main` to the Upward web service on Railway whenever `main` moves.

Runs as a Railway cron service every few minutes. Merges to main do not deploy by themselves on the live project
(2026-12-03): Railway's GitHub app cannot see disputestrike/UPWARD-MLM-SOFT from the upwardbio workspace, so no
deployment trigger can be created, and GitHub Actions are locked on the account. Each run reads main's commit from
GitHub, looks at the web service's recent deployments, and deploys that commit once if none of them is that commit.
A deployment that fails is not retried: the next commit on main deploys. Standard library only.

Settings (Railway variables on the cron service):
  RAILWAY_DEPLOY_TOKEN   a project token for the production environment (Project settings > Tokens)
  TARGET_SERVICE_ID      the web service to deploy
  TARGET_ENVIRONMENT_ID  its environment (defaults to the cron service's own RAILWAY_ENVIRONMENT_ID)
  SOURCE_REPO            owner/name on GitHub, default disputestrike/UPWARD-MLM-SOFT
  SOURCE_BRANCH          default main
`python autodeploy.py --self-test` checks the parsing without the network.
"""
import json
import os
import re
import sys
import urllib.request

API = 'https://backboard.railway.com/graphql/v2'
AGENT = {'User-Agent': 'upward-autodeploy'}


def branch_commit(advertisement, branch):
    """The commit a branch points at, from git's smart-HTTP ref advertisement (/info/refs?service=git-upload-pack)."""
    match = re.search(r'([0-9a-f]{40}) refs/heads/' + re.escape(branch) + r'(?:\n|\x00)', advertisement)
    return match.group(1) if match else ''


def head_commit(repo, branch):
    url = 'https://github.com/' + repo + '.git/info/refs?service=git-upload-pack'
    with urllib.request.urlopen(urllib.request.Request(url, headers=AGENT), timeout=30) as response:
        return branch_commit(response.read().decode('latin-1'), branch)


def already_deployed(deployments, sha):
    """The first deployment (newest first) built from this commit, in any state, or None."""
    for node in deployments:
        if ((node.get('meta') or {}).get('commitHash') or '') == sha:
            return node
    return None


def railway(token, query, variables):
    body = json.dumps({'query': query, 'variables': variables}).encode()
    headers = dict(AGENT, **{'Content-Type': 'application/json', 'Project-Access-Token': token})
    with urllib.request.urlopen(urllib.request.Request(API, data=body, headers=headers), timeout=60) as response:
        out = json.loads(response.read().decode())
    if out.get('errors'):
        raise RuntimeError(out['errors'][0].get('message', 'Railway API error'))
    return out['data']


def main():
    token = os.environ.get('RAILWAY_DEPLOY_TOKEN', '')
    service = os.environ.get('TARGET_SERVICE_ID', '')
    environment = os.environ.get('TARGET_ENVIRONMENT_ID') or os.environ.get('RAILWAY_ENVIRONMENT_ID', '')
    repo = os.environ.get('SOURCE_REPO', 'disputestrike/UPWARD-MLM-SOFT')
    branch = os.environ.get('SOURCE_BRANCH', 'main')
    if not (token and service and environment):
        print('autodeploy: set RAILWAY_DEPLOY_TOKEN, TARGET_SERVICE_ID and TARGET_ENVIRONMENT_ID')
        return 2
    sha = head_commit(repo, branch)
    if not sha:
        print('autodeploy: branch ' + branch + ' not found in ' + repo)
        return 1
    data = railway(token, 'query($s:String!,$e:String!){ deployments(first: 20, input:{serviceId:$s, environmentId:$e})'
                          '{ edges { node { id status meta } } } }', {'s': service, 'e': environment})
    found = already_deployed([edge['node'] for edge in data['deployments']['edges']], sha)
    if found:
        print('autodeploy: ' + branch + ' ' + sha[:7] + ' already deployed (' + str(found.get('status')) + ')')
        return 0
    data = railway(token, 'mutation($s:String!,$e:String!,$c:String!){ serviceInstanceDeployV2(serviceId:$s, '
                          'environmentId:$e, commitSha:$c) }', {'s': service, 'e': environment, 'c': sha})
    print('autodeploy: deploying ' + branch + ' ' + sha[:7] + ' as ' + str(data['serviceInstanceDeployV2']))
    return 0


def self_test():
    sha_main, sha_other = 'a' * 40, 'b' * 40
    ad = ('001e# service=git-upload-pack\n0000015b' + sha_other + ' HEAD\x00multi_ack thin-pack\n'
          '003f' + sha_main + ' refs/heads/main\n0047' + sha_other + ' refs/heads/main-old\n0000')
    checks = [
        ('main is read from the advertisement', branch_commit(ad, 'main') == sha_main),
        ('a branch whose name starts with main is not taken for main', branch_commit(ad, 'main-old') == sha_other),
        ('a missing branch gives nothing', branch_commit(ad, 'release') == ''),
        ('a commit with a deployment in any state is not deployed again',
         already_deployed([{'status': 'FAILED', 'meta': {'commitHash': sha_main}}], sha_main) is not None),
        ('a new commit is deployed', already_deployed([{'status': 'SUCCESS', 'meta': {'commitHash': sha_other}},
                                                         {'status': 'REMOVED', 'meta': None}], sha_main) is None),
    ]
    for name, ok in checks:
        print(('PASS' if ok else 'FAIL') + ' - ' + name)
    return 0 if all(ok for _, ok in checks) else 1


if __name__ == '__main__':
    sys.exit(self_test() if '--self-test' in sys.argv else main())
