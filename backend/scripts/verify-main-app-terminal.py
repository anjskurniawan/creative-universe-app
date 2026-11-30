import base64, os, pathlib, queue, re, shutil, sqlite3, subprocess, tempfile, threading, uuid
origin = pathlib.Path(__file__).resolve().parents[1]
token = uuid.uuid4().hex
with tempfile.TemporaryDirectory(prefix='cu-leadership-live-') as folder:
    work = pathlib.Path(folder)
    for name in ('app', 'bootstrap', 'config', 'database', 'public', 'resources', 'routes', 'scripts'):
        shutil.copytree(origin / name, work / name, ignore=shutil.ignore_patterns('*.sqlite','*.sqlite-*','packages.php','services.php'))
    for name in ('artisan','composer.json'):
        shutil.copy2(origin/name,work/name)
    for name in ('storage/framework/sessions','storage/framework/views','storage/framework/cache','storage/logs'):
        (work/name).mkdir(parents=True, exist_ok=True)
    vendor = (origin/'vendor').as_posix()
    # Use the installed dependencies and the normal PHP server router.
    (work/'vendor/composer').mkdir(parents=True)
    (work/'vendor/autoload.php').write_text("<?php return require '"+vendor+"/autoload.php';")
    shutil.copy2(origin/'vendor/composer/installed.json', work/'vendor/composer/installed.json')
    server_path = 'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'
    (work/server_path).parent.mkdir(parents=True)
    shutil.copy2(origin/server_path, work/server_path)
    # Only the isolated copy intercepts Doran and disables external realtime.
    for worker in ('messages-realtime.cjs','notifications-realtime.cjs'):
        (work/'scripts'/worker).write_text('process.stdin.resume();')
    index = work/'public/index.php'
    marker = '$kernel = $app->make(Kernel::class);'
    hook = """$app->booted(function () {
    Illuminate\\Support\\Facades\\Http::preventStrayRequests();
    Illuminate\\Support\\Facades\\Http::fake(['https://doran-fixture.invalid/*' => function ($request) {
        $user = $request['username'];
        if (! in_array($user, ['live-manager', 'live-supervisor'], true) || $request['password'] !== getenv('CU_LIVE_PASSWORD')) {
            return Illuminate\\Support\\Facades\\Http::response(['status' => false], 401);
        }
        return Illuminate\\Support\\Facades\\Http::response(['status' => true, 'employee_id' => $user, 'username' => $user]);
    }]);
});
"""
    index.write_text(index.read_text(encoding='utf-8').replace(marker, hook+marker),encoding='utf-8')
    entry=work/'terminal-live.php'
    entry.write_text("""<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\\Contracts\\Console\\Kernel::class);
$kernel->bootstrap();
$kernel->registerCommand(new class extends App\\Console\\Commands\\ReviewOnboarding {
    public function secret($question, $fallback = true) { return getenv('CU_LIVE_PASSWORD'); }
});
exit($kernel->handle(new Symfony\\Component\\Console\\Input\\ArgvInput));
""")
    db = work/'fixture.sqlite'
    db.touch()
    env = dict(os.environ, APP_ENV='local', APP_KEY='base64:'+base64.b64encode(os.urandom(32)).decode(),
        DB_CONNECTION='sqlite', DB_DATABASE=db.as_posix(), SESSION_DRIVER='file', CACHE_DRIVER='file',
        BROADCAST_DRIVER='null', DORAN_API_URL='https://doran-fixture.invalid/login', DORAN_API_KEY='fixture',
        DORAN_SUBJECT_FIELD='employee_id', CU_LIVE_PASSWORD=token)
    for key in ('DB_URL','DATABASE_URL','APP_BASE_PATH','SESSION_DOMAIN'):
        env.pop(key,None)
    migration = subprocess.run(['php','artisan','migrate','--force'],cwd=work,env=env,capture_output=True,text=True)
    if migration.returncode: raise RuntimeError(migration.stdout+migration.stderr)
    joined = '2026-10-10 09:00:00'
    with sqlite3.connect(db) as conn:
        dept = conn.execute("select id from departments where code='creative'").fetchone()[0]
        def account(name,role,login=None):
            id = conn.execute('insert into users(name,password,department_id) values(?,?,?)',(name,'',dept)).lastrowid
            role_id = conn.execute('select id from roles where code=?',(role,)).fetchone()[0]
            conn.execute('insert into user_roles(user_id,role_id,assigned_at) values(?,?,?)',(id,role_id,joined))
            conn.execute('insert into creative_memberships(user_id,joined_at) values(?,?)',(id,joined))
            if login:
                conn.execute("insert into auth_identities(user_id,provider,provider_subject,username) values(?,'doran',?,?)",(id,login,login))
                conn.execute("insert into onboarding_states(user_id,status,submitted_at,completed_at) values(?,'completed',?,?)",(id,joined,joined))
            return id
        account('Fixture Manajer','manager_creative_production','live-manager')
        account('Fixture Supervisor','spv_creative_designer','live-supervisor')
        designer = account('Fixture Designer','creative_designer')
        video = account('Fixture Video','creative_video')
        applicant = conn.execute('insert into users(name,password,department_id) values(?,?,?)',('Fixture Pemohon','',dept)).lastrowid
        conn.execute("insert into creative_approval_requests(user_id,pending_user_id,department_id,submitted_name,status,created_at) values(?,?,?,?,'pending',?)",(applicant,applicant,dept,'Fixture Pemohon',joined))
        ticket = conn.execute("insert into support_tickets(reporter_user_id,client_request_id,module_code,summary,description,status,created_at,updated_at) values(?,?,?,?,?,'open',?,?)",(designer,str(uuid.uuid4()),'home','Fixture tiket bersama','Deskripsi tiket pengujian',joined,joined)).lastrowid

    conn.close()

    class Terminal:
        def __init__(self):
            self.p = subprocess.Popen(['php',str(entry),'creative:terminal','--no-ansi'],cwd=work,env=env,
                stdin=subprocess.PIPE,stdout=subprocess.PIPE,stderr=subprocess.STDOUT)
            self.queue=queue.Queue()
            self.log=''
            def reader():
                while True:
                    data=self.p.stdout.read(1)
                    self.queue.put(data)
                    if not data: break
            threading.Thread(target=reader,daemon=True).start()
        def wait(self,mark):
            out=bytearray()
            match=mark.encode()
            try:
                while not out.endswith(match):
                    n=self.queue.get(timeout=10)
                    if not n: raise RuntimeError('EOF')
                    out+=n
            except (RuntimeError,queue.Empty):
                log = self.log[-1800:] + out.decode(errors='replace')
                raise RuntimeError(f'Waiting for {mark!r}: {log}') from None
            result=out.decode(errors='replace')
            self.log+=result
            return result
        def enter(self,value):
            self.p.stdin.write((str(value)+'\n').encode()); self.p.stdin.flush()
        def choice(self,label):
            menu=self.wait('Nomor pilihan')
            found=re.search(r'\[(\d+)\] '+re.escape(label)+r'\s*\r?\n',menu)
            if not found: raise RuntimeError(f'Choice {label!r} missing: {menu}')
            return found.group(1),menu
        def choose(self,label):
            option,menu=self.choice(label)
            self.enter(option)
            return menu
        def prompt(self,mark,value):
            before=self.wait(mark)
            self.enter(value)
            return before
        def login(self,name):
            self.choose('Doran')
            self.prompt('Username',name)
            self.choose('Dashboard Pimpinan Creative')
        def close(self):
            self.p.stdin.close()
            try:
                self.p.wait(timeout=3)
            except subprocess.TimeoutExpired:
                if os.name == 'nt':
                    subprocess.run(['taskkill','/PID',str(self.p.pid),'/T','/F'],capture_output=True)
                else:
                    self.p.terminate()
                self.p.wait(timeout=10)

    def check(text,*values):
        for value in values:
            if value not in text: raise AssertionError(f'Missing {value}: {text}')
    for is_manager, username in ((True,'live-manager'),(False,'live-supervisor')):
        term=Terminal()
        try:
            term.login(username)
            summary=term.choose('Antrean persetujuan Creative')
            check(summary,'Tiket bantuan','Creative Agent aktif dalam cakupan', 'Manajer Creative Production' if is_manager else 'SPV Design')
            term.choose('Lihat antrean')
            check(term.choose('Kembali'),'Fixture Pemohon')
            term.choose('Antrean tiket bantuan')
            check(term.choose('Buka tiket'),'Fixture tiket bersama')
            term.prompt('ID tiket',ticket)
            if is_manager:
                check(term.choose('Proses kendala'),'Deskripsi tiket pengujian')
                term.choose('Kembali')
                check(term.choose('Kembali'),'Buka percakapan tiket','Diproses')
            else:
                detail=term.choose('Kembali')
                check(detail,'Deskripsi tiket pengujian','Diproses')
                assert 'Proses kendala' not in detail and 'Buka percakapan tiket' not in detail, detail
            term.choose('Kembali')
            term.choose('Rekam kerja Creative Agent')
            term.prompt('Cari nama Creative Agent','Fixture')
            roster=term.choose('Buka rekam kerja anggota')
            check(roster,'Fixture Designer')
            assert ('Fixture Video' in roster) == is_manager, roster
            term.prompt('ID anggota',designer)
            term.prompt('Periode YYYY-MM','2026-10')
            check(term.choose('Kembali'),'2026-10-10','Data belum tersedia')
            if not is_manager:
                term.choose('Buka rekam kerja anggota')
                term.prompt('ID anggota',video)
                term.prompt('Periode YYYY-MM','2026-10')
                check(term.choose('Kembali'),'HTTP 404')
            else:
                term.choose('Kembali')
            term.choose('Ringkasan aktivitas Sub App')
            modules=term.choose('Assessment bulanan')
            check(modules,'ODCS Design','Data belum tersedia')
            assert ('Retail Store' in modules)==is_manager, modules
            term.prompt('Periode Assessment YYYY-MM','2026-10')
            assessment=term.choose('Kembali')
            check(assessment,'Penilaian dan penerbitan belum tersedia','Fixture Designer')
            assert ('Fixture Video' in assessment)==is_manager, assessment
            assert ('Fixture Supervisor' in assessment)==is_manager, assessment
            term.choose('Kembali')
            term.choose('Keluar')
            assert term.p.wait(timeout=10)==0
            print(('Manajer' if is_manager else 'SPV') + ': terminal lulus')
        finally:
            term.close()
    conn = sqlite3.connect(db)
    try:
        assert conn.execute("select status from support_tickets where id=?",(ticket,)).fetchone() == ('in_progress',)
        assert conn.execute("select count(*) from conversations where kind='support'").fetchone() == (1,)
    finally:
        conn.close()
    conn = sqlite3.connect(db)
    try:
        with conn:
            race_ticket = conn.execute(
                "insert into support_tickets(reporter_user_id,client_request_id,module_code,summary,description,status,created_at,updated_at) values(?,?,?,?,?,'open',?,?)",
                (designer, str(uuid.uuid4()), 'home', 'Fixture rebutan tiket', 'Pengujian klaim bersamaan', joined, joined),
            ).lastrowid
    finally:
        conn.close()

    terminals = {name: Terminal() for name in ('live-manager','live-supervisor')}
    try:
        options = {}
        for name, term in terminals.items():
            term.login(name)
            term.choose('Antrean tiket bantuan')
            term.choose('Buka tiket')
            term.prompt('ID tiket',race_ticket)
            options[name], _ = term.choice('Proses kendala')
        for name, term in terminals.items():
            term.enter(options[name])

        outcomes = {}
        for name, term in terminals.items():
            option, menu = term.choice('Kembali')
            outcomes[name] = (option, 'HTTP 409' not in menu)
        winners = [name for name, (_, won) in outcomes.items() if won]
        assert len(winners) == 1, outcomes
        winner = winners[0]
        conn = sqlite3.connect(db)
        try:
            with conn:
                chat, assignee = conn.execute('select conversation_id,assignee_user_id from support_tickets where id=?', (race_ticket,)).fetchone()
                assert conn.execute('select provider_subject from auth_identities where user_id=?', (assignee,)).fetchone() == (winner,)
                assert conn.execute('select count(*) from conversations where kind=?', ('support',)).fetchone() == (2,)
                assert conn.execute('select count(*) from conversation_members where conversation_id=? and left_at is null', (chat,)).fetchone() == (2,)
                conn.execute("update user_roles set ended_at=datetime('now') where user_id=? and ended_at is null", (assignee,))
        finally:
            conn.close()

        active = terminals[winner]
        history = re.search(r'\[(\d+)\] Lihat riwayat', active.log.rsplit('Nomor pilihan',1)[0].rsplit('Percakapan',1)[1])
        assert history, active.log[-1200:]
        active.enter(history.group(1))
        active.prompt('Halaman riwayat',1)
        check(active.choose('Kembali'),'HTTP 404')
        # The old queue session is refused after the role change and returns to Home.
        active.choose('Keluar')
        assert active.p.wait(timeout=10)==0
        loser = next(name for name in terminals if name != winner)
        other = terminals[loser]
        other.enter(outcomes[loser][0])
        other.choose('Kembali')
        other.choose('Kembali')
        other.choose('Keluar')
        assert other.p.wait(timeout=10)==0
        print('Klaim bersamaan: satu petugas dan satu percakapan. Pencabutan role: riwayat chat ditolak saat terminal masih terbuka.')
    finally:
        for term in terminals.values():
            term.close()
    print('Uji terminal lulus. Doran menggunakan fixture, Pusher dinonaktifkan, SQLite terisolasi.')
