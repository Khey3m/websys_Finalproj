"""Run real two-instance/restart acceptance against an isolated local PostgreSQL demo."""
import html
import importlib.util
import json
import os
from pathlib import Path
import re
import socket
import subprocess
import tempfile
import time
import urllib.parse

ROOT = Path(__file__).resolve().parent.parent
if os.environ.get('STUDENT_TRACK_DB_DRIVER') != 'pgsql' or os.environ.get('STUDENT_TRACK_DB_HOST') not in ('127.0.0.1','localhost') or not os.environ.get('STUDENT_TRACK_DB_NAME','').startswith('student_track_portfolio'):
    raise SystemExit('Use only the isolated loopback PostgreSQL portfolio database.')

spec = importlib.util.spec_from_file_location('http_smoke', ROOT/'tests/http-smoke.py')
smoke = importlib.util.module_from_spec(spec)
spec.loader.exec_module(smoke)
processes = []
logs = []
checks = []

def start():
    with socket.socket() as reserve:
        reserve.bind(('127.0.0.1',0)); port = reserve.getsockname()[1]
    log = tempfile.TemporaryFile(); logs.append(log)
    process = subprocess.Popen([os.environ.get('STUDENT_TRACK_TEST_PHP','php'), *json.loads(os.environ.get('STUDENT_TRACK_TEST_PHP_ARGS','[]')), '-S',f'127.0.0.1:{port}','router.php'], cwd=ROOT, stdout=log, stderr=log)
    processes.append(process)
    origin = f'http://127.0.0.1:{port}'
    smoke.ORIGIN = origin
    for _ in range(40):
        if process.poll() is not None: raise RuntimeError('PHP instance could not start.')
        try:
            if smoke.Client().request('/login.php')[0] == 200: return process, origin
        except OSError: pass
        time.sleep(.1)
    raise RuntimeError('PHP instance did not become ready.')

def passed(message):
    checks.append(message); print('PASS: '+message,flush=True)

try:
    first, one = start(); second, two = start()
    smoke.ORIGIN = one
    reviewer = smoke.Client(); token = reviewer.login()
    for path in ['/lib/Postgres.php','/lib/Documents.php','/database/postgres.sql','/deploy/php.ini','/Dockerfile']:
        assert smoke.Client().request(path)[0] == 404
    passed('Internal database/storage/deployment files are not public')
    assert smoke.Client().request('/creatuser.php')[0] == 403
    assert reviewer.request('/settings.php',{'save_settings':'1','username':'blocked','email':'blocked@example.test','csrf_token':token})[0] == 403
    passed('Shared demo accounts cannot be created or renamed through public forms')
    content = b'%PDF-1.4\nFictional restart acceptance\n%%EOF\n'
    code, body = reviewer.multipart('/profile.php?id=1',{'student_id':'1','csrf_token':token},'restart-check.pdf',content)
    assert code == 200 and 'Document uploaded successfully' in body
    profile = reviewer.request('/profile.php?id=1')[1]
    link = next(html.unescape(item) for item in re.findall(r'href="(download_document.php[^\"]+)"',profile) if 'restart-check.pdf' in item)
    passed('Document upload is persisted in PostgreSQL')
    smoke.ORIGIN = two
    assert 'Recent student records' in reviewer.request('/dashboard.php')[1]
    assert reviewer.request('/'+link)[1] == content.decode()
    passed('Another PHP instance accepts the same session and reads the same document')
    other = smoke.Client(); other.login('second-reviewer')
    assert other.request('/'+link)[0] == 403
    passed('Another account cannot download the persisted document')
    first.terminate(); first.wait(timeout=10)
    _, restarted = start()
    assert 'Recent student records' in reviewer.request('/dashboard.php')[1]
    assert reviewer.request('/'+link)[1] == content.decode()
    passed('A restarted PHP process retains the session and the document')
    filename = urllib.parse.parse_qs(urllib.parse.urlsplit(link).query)['file'][0]
    assert reviewer.request('/profile.php?id=1',{'student_id':'1','delete_doc':'1','doc_name':filename,'csrf_token':token})[0] == 200
    smoke.ORIGIN = two
    assert reviewer.request('/'+link)[0] == 404
    passed('Document deletion is visible across instances')
    reviewer.request('/logout.php',{'csrf_token':token})
    smoke.ORIGIN = restarted
    assert reviewer.request('/get_student.php?id=1')[0] == 401
    passed('Sign-out revokes the session across instances')
    print(f'{len(checks)} PostgreSQL cloud acceptance checks passed.')
finally:
    for process in processes:
        if process.poll() is None:
            process.terminate(); process.wait(timeout=10)
    for log in logs: log.close()
