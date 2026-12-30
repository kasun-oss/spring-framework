"""Run from the repository root after composer install. Uses disposable data only."""
import base64, http.client, json, os, pathlib, re, secrets, socket, sqlite3, subprocess, tempfile, time
from urllib.parse import urlencode

php = os.getenv('PHP_BINARY', 'php')
root = pathlib.Path(__file__).resolve().parents[1]
os.chdir(root)
password = secrets.token_hex(18)

def command(*args, data=None, fail=False, target=None):
    env = {**os.environ, 'SPRIG_DATA':str(target or store)}
    p = subprocess.run([php,'sprig','security',*map(str,args)], env=env,
                       input=data, capture_output=True, text=True)
    assert (p.returncode != 0) == fail, (args, p.stderr)
    return p.stdout.strip()

def add(login, role):
    key = command('user',login,role,data=password+'\n').split()[-1]
    return subprocess.check_output([php,'-r',r"""require 'vendor/autoload.php';
        echo (new PragmaRX\Google2FA\Google2FA)->getCurrentOtp(trim(fgets(STDIN)));"""],
        text=True,input=key).strip()

class Client:
    cookie = ''
    csrf = ''
    def request(self, action='', data=None, status=200, source=None, image=None):
        conn = http.client.HTTPConnection('127.0.0.1',port,timeout=5)
        headers={'Cookie':self.cookie}
        body=None
        if data is not None:
            fields={'csrf':self.csrf,**data}
            headers['Origin']=source or origin
            headers['Content-Type']='application/x-www-form-urlencoded'
            body=urlencode(fields)
            if image is not None:
                headers['Content-Type']='multipart/form-data; boundary=BoundarySprig'
                body=('--BoundarySprig\r\nContent-Disposition: form-data; name="csrf"\r\n\r\n'+self.csrf+
                      '\r\n--BoundarySprig\r\nContent-Disposition: form-data; name="image"; filename="a.png"\r\nContent-Type: image/png\r\n\r\n').encode()+image+b'\r\n--BoundarySprig--\r\n'
        conn.request('POST' if data is not None else 'GET','/app/'+('?action='+action if action else ''),body,headers)
        r=conn.getresponse()
        text=r.read()
        assert r.status==status,(action,r.status,text[:120])
        assert r.getheader('X-Frame-Options')=='DENY' and 'no-store' in r.getheader('Cache-Control')
        if r.getheader('Set-Cookie'):
            cookie=r.getheader('Set-Cookie')
            assert 'httponly' in cookie.lower() and 'samesite=strict' in cookie.lower()
            self.cookie=cookie.split(';')[0]
        match=re.search(b'name="csrf" value="([a-f0-9]+)"',text)
        if match:self.csrf=match[1].decode()
        conn.close()
        return text

with tempfile.TemporaryDirectory() as tmp:
    store=pathlib.Path(tmp)/'private'
    command('init')
    command('init',fail=True)
    command('user','short','member',data='tiny',fail=True)
    alice,bob=Client(),Client()
    with socket.socket() as s:
        s.bind(('127.0.0.1',0))
        port=s.getsockname()[1]
    origin=f'http://127.0.0.1:{port}'
    env={**os.environ,'SPRIG_DATA':str(store),'SPRIG_ORIGIN':origin}
    server=subprocess.Popen([php,'-S',f'127.0.0.1:{port}','-t','public','core/preview.php'],env=env,
                            stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
    try:
        for i in range(50):
            try: alice.request(); break
            except ConnectionRefusedError: time.sleep(.1)
        else: raise RuntimeError('Server failed to start')
        old=alice.cookie
        login=dict(login='alice',password=password,otp=add('alice','admin'))
        alice.request('login',login,403,'https://example.org')
        alice.request('login',{**login,'csrf':'invalid'},403)
        alice.request('login',{**login,'extra':'unused'},422)
        alice.request('login',login,303)
        assert alice.cookie!=old and b'Security alerts' in alice.request()
        bob.request()
        bob.request('login',login,401)
        bob.request('login',dict(login='bob',password=password,otp=add('bob','member')),303)
        bob.request()
        bob.request('audit',status=403)
        bob.request('revoke',{'id':'1'},403)
        bob.request('logout',status=405)
        bob.request('upload',{},422,image=b'not an image')
        png=base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')
        bob.request('upload',{},303,image=png)
        assert bob.request('download&id=1')==png
        alice.request('download&id=1',status=404)
        alice.request('revoke',{'id':'2'},303)
        assert b'Sign in' in bob.request()
        for _ in range(6):
            bob.request('login',dict(login='bob',password='definitely-incorrect',otp='123456'),401)
        assert b'login failed' in alice.request('alerts')
        alice.request('audit')
        eve=Client()
        eve.request()
        eve.request('login',dict(login='eve',password=password,otp=add('eve','member')),303)
        with sqlite3.connect(store/'app.sqlite') as session_db:
            session_db.execute("UPDATE sessions SET seen=0 WHERE uid=(SELECT id FROM users WHERE login='eve')")
        assert b'Sign in' in eve.request()
        alice.request('logout',{},303)
        alice.request('audit',status=403)
        print('PASS origin, CSRF, MFA and replay, grants, uploads, ownership, logout, alerts, revocation')
    finally:
        server.terminate()
        server.wait()
    command('baseline','--trusted')
    command('schedule')
    command('schedule')
    archive,=store.glob('backup-*.enc')
    target=pathlib.Path(tmp)/'restored'
    command('restore',archive,store/'master.key',target=target)
    db=sqlite3.connect(target/'app.sqlite')
    assert db.execute('SELECT count(*) FROM sessions').fetchone()==(0,)
    assert db.execute('SELECT count(*) FROM uploads').fetchone()==(1,)
    assert db.execute('SELECT count(*) FROM failures WHERE login=\'bob\'').fetchone()==(5,)
    db.close()
    command('restore',archive,store/'master.key',target=target,fail=True)
    archive.write_bytes(archive.read_bytes()[:-1])
    command('restore',archive,store/'master.key',target=target.parent/'invalid',fail=True)
    (store/'baseline').write_text('changed')
    command('check',fail=True)
    command('baseline','--trusted')
    db=sqlite3.connect(store/'app.sqlite')
    db.executescript("DROP TRIGGER audit_update; UPDATE audit SET detail='changed' WHERE id=1;")
    db.close()
    command('check',fail=True)
    print('PASS throttling, scheduled encrypted backup, clean restore, damaged archive, file and audit alerts')
