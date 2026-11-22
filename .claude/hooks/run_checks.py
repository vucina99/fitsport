#!/usr/bin/env python3
"""Portable best-effort QA hooks. Python 3 required. Runs after EACH Claude Write/Edit.
If dependent tools are not installed, emits SKIP (never calls it PASS). For full CI use commands in README.
"""
import json, os, pathlib, subprocess, sys
ROOT = pathlib.Path(__file__).resolve().parents[2]
MODE = sys.argv[1] if len(sys.argv) > 1 else 'edit'
try:
    EVENT = json.load(sys.stdin)
except Exception:
    EVENT = {}

def tell(msg):
    print('[FitSport QA] ' + msg, file=sys.stderr, flush=True)

def cmd(args, name):
    exe = args[0]
    from shutil import which
    if which(exe) is None:
        tell('SKIP ' + name + ': missing executable ' + exe)
        return None
    tell('RUN ' + name + ': ' + ' '.join(args))
    try:
        p = subprocess.run(args, cwd=ROOT, timeout=170)
    except subprocess.TimeoutExpired:
        tell('FAIL ' + name + ': timeout')
        return False
    tell(('PASS ' if p.returncode == 0 else 'FAIL ') + name)
    return p.returncode == 0

def backend():
    if not (ROOT/'artisan').exists() or not (ROOT/'vendor'/'autoload.php').exists():
        tell('SKIP backend tests: Laravel app/vendor not ready')
        return None
    return cmd(['php','artisan','test'], 'Laravel tests')

def frontend():
    if not (ROOT/'package.json').exists() or not (ROOT/'node_modules').exists():
        tell('SKIP frontend tests: package.json/node_modules not ready')
        return None
    data=json.loads((ROOT/'package.json').read_text(encoding='utf8'))
    scripts=data.get('scripts',{})
    result=[]
    for script in ['test:unit','typecheck','build']:
        if script in scripts:
            result.append(cmd(['npm','run',script],script))
    if not result:
        tell('SKIP frontend checks: define test:unit/typecheck/build scripts')
    return False if False in result else (True if result else None)

# This hook sees the latest tool edit path when Claude exposes it.
input_data=EVENT.get('tool_input',{}) if isinstance(EVENT,dict) else {}
path=str(input_data.get('file_path') or input_data.get('path') or '').replace('\\','/').lower()
# Avoid hooks testing their own documentation and edits.
if MODE=='edit':
    if path.endswith(('.php',)):
        results=[backend()]
    elif path.endswith(('.vue','.ts','.tsx','.js','.jsx','.css','.scss','.json')) and not path.startswith('.claude/'):
        results=[frontend()]
    else:
        tell('SKIP: no executable check relevant to this file type')
        results=[]
else:
    results=[backend(),frontend()]
# Failures in a PostToolUse hook provide Claude visible feedback; Stop exit 2 blocks completion.
if False in results:
    tell('One or more quality gates failed. Fix root cause and retry.')
    sys.exit(2)
sys.exit(0)
