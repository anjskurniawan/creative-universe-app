<?php

namespace App\Console\Commands;

use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Console\Exception\RuntimeException;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Process\Process;

class ReviewOnboarding extends Command
{
    protected $signature = 'creative:terminal';

    protected $aliases = ['onboarding:review'];

    protected $description = 'Buka menu Creative Universe dari terminal lokal';

    private CookieJar $cookies;

    private string $base;

    private ?int $adminId = null;

    public function choice($question, array $choices, $default = null, $attempts = null, $multiple = false)
    {
        if ($multiple || $choices === [] || ! $this->input->isInteractive()) {
            return parent::choice($question, $choices, $default, $attempts, $multiple);
        }

        $keys = array_keys($choices);
        $labels = array_values($choices);
        $initial = array_search((string) $default, array_map('strval', $keys), true);
        $payload = base64_encode(json_encode([$question, $labels, $initial === false ? 0 : $initial], JSON_THROW_ON_ERROR));
        $process = stream_isatty(STDIN) && stream_isatty(STDERR) ? @proc_open(
            ['node', base_path('scripts/terminal-menu.cjs'), $payload],
            [0 => STDIN, 1 => ['pipe', 'w'], 2 => STDERR],
            $pipes,
            base_path(),
            null,
            ['bypass_shell' => true],
        ) : false;

        if (is_resource($process)) {
            $index = trim(stream_get_contents($pipes[1]));
            fclose($pipes[1]);
            $status = proc_close($process);
            if ($status === 130) {
                throw new RuntimeException('Pemilihan menu dibatalkan.', 130);
            }
            if ($status === 0 && ctype_digit($index) && isset($keys[(int) $index])) {
                return array_is_list($choices) ? $labels[(int) $index] : (string) $keys[(int) $index];
            }
        }

        $this->line($question);
        foreach ($labels as $index => $label) {
            $this->line(sprintf('  [%d] %s', $index + 1, $label));
        }
        $this->line('Gunakan nomor pilihan jika tombol panah tidak tersedia.');
        $prompt = new Question('Nomor pilihan', $initial === false ? null : $initial + 1);
        $prompt->setMaxAttempts($attempts)->setValidator(function ($number) use ($labels): int {
            if (! ctype_digit((string) $number) || ! isset($labels[(int) $number - 1])) {
                throw new \InvalidArgumentException('Masukkan nomor yang tersedia.');
            }

            return (int) $number - 1;
        });
        $index = $this->output->askQuestion($prompt);
        if (! is_int($index)) {
            throw new RuntimeException('Pemilihan menu dibatalkan.', 130);
        }

        return array_is_list($choices) ? $labels[$index] : (string) $keys[$index];
    }

    public function confirm($question, $default = false)
    {
        return $this->choice($question, ['no' => 'Tidak', 'yes' => 'Ya'], $default ? 'yes' : 'no') === 'yes';
    }

    public function handle(): int
    {
        if (! app()->environment('local') || ! $this->input->isInteractive()) {
            $this->error('Gunakan terminal interaktif di lingkungan lokal.');

            return self::FAILURE;
        }

        $listener = stream_socket_server('tcp://127.0.0.1:0');
        if ($listener === false) {
            $this->error('Server lokal tidak bisa disiapkan.');

            return self::FAILURE;
        }
        $address = stream_socket_get_name($listener, false);
        fclose($listener);

        $this->base = 'http://'.$address;
        $this->cookies = new CookieJar;
        $server = new Process([
            PHP_BINARY, '-S', $address,
            base_path('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'),
        ], public_path(), ['SESSION_SECURE_COOKIE' => 'false'], timeout: null);
        $server->disableOutput();
        $server->start();

        $notificationWorker = null;
        try {
            $ready = false;
            for ($attempt = 0; $attempt < 20 && $server->isRunning(); $attempt++) {
                try {
                    $ready = $this->requestApi('GET', '/sanctum/csrf-cookie')->status() === 204;
                    break;
                } catch (ConnectionException) {
                    usleep(100000);
                }
            }
            if (! $ready) {
                $this->error('Server atau sesi lokal belum siap.');

                return self::FAILURE;
            }

            $provider = $this->choice('Metode login', ['local' => 'Admin lokal', 'doran' => 'Doran'], 'local');
            $login = $this->requestApi('POST', '/api/auth/'.$provider.'/login', [
                'username' => $this->ask('Username'),
                'password' => $this->secret('Kata sandi', false),
            ]);
            if (! $this->succeeded($login)) {
                return self::FAILURE;
            }

            $this->adminId = $provider === 'local' ? (int) $login->json('id') : null;

            $previousOnboardingStatus = null;
            while (true) {
                $home = $this->requestApi('GET', '/api/home');
                if ($home->status() === 503 && $provider === 'local') {
                    $maintenance = $this->requestApi('GET', '/api/admin/dashboard/maintenance');
                    if ($maintenance->successful() && $maintenance->json('maintenance') === 'managed') {
                        $this->warn('Portal sedang maintenance. Gunakan panel pemulihan Admin.');
                        if ($this->maintenanceMenu($maintenance)) {
                            return self::SUCCESS;
                        }
                        continue;
                    }
                }
                if (! $this->succeeded($home)) {
                    return self::FAILURE;
                }

                $status = $home->json('onboarding_status');
                $showOnboarding = $home->json('screen') === 'onboarding' && $status !== $previousOnboardingStatus;
                $previousOnboardingStatus = $status;
                $actions = $home->json('actions');

                if (is_resource($notificationWorker) && ! in_array('notifications', $actions, true)) {
                    proc_terminate($notificationWorker);
                    proc_close($notificationWorker);
                    $notificationWorker = null;
                }
                if ($showOnboarding) {
                    $this->showOnboarding();
                    continue;
                }

                if (is_resource($notificationWorker) && ! proc_get_status($notificationWorker)['running']) { proc_close($notificationWorker); $notificationWorker = null; }
                if (! is_resource($notificationWorker) && in_array('notifications', $actions, true)) {
                    $pipes = [];
                    $notificationWorker = proc_open(['node', base_path('scripts/notifications-realtime.cjs')], [0 => ['pipe', 'r'], 1 => STDOUT, 2 => STDERR], $pipes, base_path(), null, ['bypass_shell' => true]);
                    if (is_resource($notificationWorker)) {
                        fwrite($pipes[0], json_encode(['base' => $this->base, 'user_id' => $login->json('id'), 'cookies' => $this->cookies->toArray(), 'parent' => getmypid(), 'key' => config('broadcasting.connections.pusher.key'), 'cluster' => env('PUSHER_APP_CLUSTER')], JSON_THROW_ON_ERROR)."\n");
                        fclose($pipes[0]);
                    }
                }
                $labels = [
                    'session' => 'Sesi saya',
                    'profile' => 'Profil saya',
                    'account_settings' => 'Pengaturan akun',
                    'messages' => 'Messages',
                    'notifications' => 'Notifikasi',
                    'onboarding' => 'Onboarding saya',
                    'change_department' => 'Pindah divisi',
                    'manage_roles' => 'Kelola role',
                    'admin_dashboard' => 'Dashboard Admin',
                    'leadership_dashboard' => 'Dashboard Pimpinan Creative',
                    'account_list' => 'Daftar akun',
                    'account_detail' => 'Detail akun',
                    'creative_approvals' => 'Persetujuan Creative',
                    'logout_all' => 'Keluar dari semua perangkat',
                    'logout' => 'Keluar',
                ];
                $options = array_intersect_key($labels, array_fill_keys($actions, true));
                $screen = match ($home->json('screen')) {
                    'admin' => 'Home Admin',
                    'creative' => 'Home Creative',
                    'user' => 'Home User',
                    'onboarding' => 'Onboarding',
                    default => 'Home',
                };

                $this->line('Halo, '.$home->json('name'));
                foreach ([
                    'unread_notifications' => 'Notifikasi belum dibaca',
                    'pending_creative_approvals' => 'Persetujuan Creative menunggu',
                ] as $key => $label) {
                    $summary = $home->json('summary');
                    if (array_key_exists($key, $summary)) {
                        $this->line($label.': '.($summary[$key] ?? 'Gagal dimuat'));
                    }
                }
                $action = $this->choice('Creative Universe - '.$screen, $options, $screen === 'Onboarding' ? 'onboarding' : 'session');

                switch ($action) {
                    case 'session':
                        $response = $this->requestApi('GET', '/api/auth/me');
                        if ($this->succeeded($response)) {
                            $this->table(['Nama', 'Username', 'Role'], [[
                                $response->json('name'), $response->json('username'), $response->json('role'),
                            ]]);
                        }
                        break;
                    case 'notifications':
                        $this->notificationsMenu();
                        break;
                    case 'messages':
                        $this->messagesMenu();
                        break;
                    case 'account_settings':
                        $this->accountSettings($provider);
                        break;
                    case 'profile':
                        $this->ownProfile();
                        break;
                    case 'onboarding':
                        $this->showOnboarding();
                        break;
                    case 'manage_roles':
                        $this->manageRoles();
                        break;
                    case 'change_department':
                        $this->changeDepartment();
                        break;
                    case 'leadership_dashboard':
                        $this->leadershipDashboard();
                        break;
                    case 'admin_dashboard':
                        if ($this->adminDashboard()) {
                            return self::SUCCESS;
                        }
                        break;
                    case 'account_list':
                        $this->listAccounts();
                        break;
                    case 'account_detail':
                        $this->showAccount();
                        break;
                    case 'creative_approvals':
                        $this->reviewMenu();
                        break;
                    case 'logout_all':
                        if (! $this->confirm('Keluar dari semua perangkat Creative Universe?')) {
                            break;
                        }

                        return $this->succeeded($this->requestApi('POST', '/api/auth/logout-all')) ? self::SUCCESS : self::FAILURE;
                    case 'logout':
                        return $this->succeeded($this->requestApi('POST', '/api/auth/logout')) ? self::SUCCESS : self::FAILURE;
                }
            }
        } catch (ConnectionException) {
            $this->error('Koneksi ke server lokal terputus.');

            return self::FAILURE;
        } catch (RuntimeException $exception) {
            if ($exception->getCode() !== 130) {
                throw $exception;
            }

            $this->line($exception->getMessage());

            return 130;
        } finally {
            if (is_resource($notificationWorker)) { proc_terminate($notificationWorker); proc_close($notificationWorker); }
            $server->stop();
        }
    }

    private function leadershipDashboard(): void
    {
        while (true) {
            $dashboard = $this->requestApi('GET', '/api/creative-leadership/dashboard');
            if (! $this->succeeded($dashboard)) {
                return;
            }

            $scope = $dashboard->json('role') === 'spv_creative_designer' ? 'SPV Design' : 'Manajer Creative Production';
            $this->line('Cakupan: '.$scope);
            $this->line('Persetujuan Creative menunggu: '.$dashboard->json('pending_creative_approvals'));
            $action = $this->choice('Dashboard Pimpinan Creative', [
                'back' => 'Kembali',
                'approvals' => 'Antrean persetujuan Creative',
            ], 'back');

            if ($action === 'back') {
                return;
            }

            $this->reviewMenu();
        }
    }

    private function adminDashboard(): bool
    {
        while (true) {
            $dashboard = $this->requestApi('GET', '/api/admin/dashboard');
            if (! $this->succeeded($dashboard)) {
                return false;
            }

            $this->table(['Ringkasan', 'Jumlah'], [
                ['Akun aktif', $dashboard->json('accounts.active')],
                ['Akun ditangguhkan', $dashboard->json('accounts.suspended')],
                ['Keanggotaan Creative aktif', $dashboard->json('accounts.creative_members')],
                ['Persetujuan Creative menunggu', $dashboard->json('pending_creative_approvals')],
            ]);
            $action = $this->choice('Dashboard Admin', [
                'back' => 'Kembali',
                'operations' => 'Status operasional',
                'maintenance' => 'Maintenance dan tindakan sistem',
                'activity' => 'Log aktivitas',
                'accounts' => 'Daftar akun',
                'account' => 'Detail akun',
                'approvals' => 'Persetujuan Creative',
                'history' => 'Riwayat tindakan akun',
            ], 'back');

            switch ($action) {
                case 'operations':
                    $this->operationalOverview($dashboard);
                    break;
                case 'maintenance':
                    if ($this->maintenanceMenu()) {
                        return true;
                    }
                    break;
                case 'activity':
                    $this->adminActivity();
                    break;
                case 'accounts':
                    $this->listAccounts();
                    break;
                case 'account':
                    $this->showAccount();
                    break;
                case 'approvals':
                    $this->reviewMenu();
                    break;
                case 'history':
                    $id = $this->ask('ID akun (kosong untuk kembali)');
                    if (ctype_digit((string) $id) && (int) $id > 0) {
                        $this->accountActionHistory((int) $id);
                    }
                    break;
                case 'back':
                    return false;
            }
        }
    }

    private function maintenanceMenu(?Response $initial = null): bool
    {
        $path = '/api/admin/dashboard/maintenance';
        while (true) {
            $overview = $initial ?? $this->requestApi('GET', $path);
            $initial = null;
            if (! $this->succeeded($overview)) {
                return false;
            }

            $state = $overview->json('maintenance');
            $loginEnabled = $overview->json('local_login_enabled');
            $this->table(['Target', 'Status saat ini'], [
                ['Lingkungan', $overview->json('environment')],
                ['Maintenance', match ($state) { 'managed' => 'Aktif dari dashboard', 'external' => 'Aktif dari luar dashboard', default => 'Nonaktif' }],
                ['Login Admin lokal baru', $loginEnabled ? 'Diizinkan' : 'Dinonaktifkan'],
            ]);
            $options = $state === 'managed' ? ['history' => 'Riwayat tindakan', 'logout' => 'Keluar dari sesi'] : ['back' => 'Kembali'];
            $actions = $overview->json('actions');
            foreach ($actions as $code => $action) {
                if (! $action['available']
                    || ($state === 'managed' && $code === 'enable_maintenance')
                    || ($state === 'off' && $code === 'disable_maintenance')
                    || ($loginEnabled && $code === 'enable_local_login')
                    || (! $loginEnabled && $code === 'disable_local_login')) {
                    continue;
                }
                $options[$code] = $action['label'];
            }
            $options['history'] = 'Riwayat tindakan';
            $options['procedures'] = 'Lihat prosedur dan pemulihan';
            $choice = $this->choice('Maintenance dan tindakan sistem', $options, $state === 'managed' ? 'history' : 'back');
            if ($choice === 'back') {
                return false;
            }
            if ($choice === 'logout') {
                if ($this->succeeded($this->requestApi('POST', '/api/auth/logout'))) {
                    return true;
                }
                continue;
            }
            if ($choice === 'procedures') {
                $this->showMaintenanceProcedures();
                continue;
            }
            if ($choice === 'history') {
                $this->showMaintenanceHistory($path, $overview->json('recent'));
                continue;
            }

            $action = $actions[$choice];
            $this->info($action['label'].' | Lingkungan: '.$overview->json('environment').' | Target: '.$action['target']);
            $this->warn($action['impact']);
            if ($choice === 'disable_local_login') {
                $this->line('Pemulihan: php artisan creative:recover-operations local-login');
            } elseif ($choice === 'enable_maintenance') {
                $this->line('Pemulihan: php artisan creative:recover-operations maintenance');
            }
            if (! $this->confirm('Jalankan tindakan ini?')) {
                $this->info('Tindakan dibatalkan.');
                continue;
            }

            $reference = (string) \Illuminate\Support\Str::uuid();
            $this->line('Referensi tindakan: '.$reference);
            try {
                $response = $this->requestApi('POST', $path, ['action' => $choice, 'reference' => $reference, 'confirmed' => true]);
                $this->line((string) ($response->json('message') ?? 'Hasil belum diketahui. Lihat riwayat sebelum mengulang.'));
                if ($response->json('operation') !== null) {
                    $this->showMaintenanceResult($response->json('operation'));
                }
            } catch (ConnectionException) {
                $this->warn('Respons terputus. Periksa referensi di riwayat sebelum mengulang; tindakan tidak dikirim ulang.');
            }
        }
    }

    private function showMaintenanceProcedures(): void
    {
        $this->table(['Area', 'Jalur yang berlaku'], [
            ['Pulihkan maintenance dashboard', 'php artisan creative:recover-operations maintenance'],
            ['Pulihkan login Admin lokal', 'php artisan creative:recover-operations local-login'],
            ['Cache / optimasi / public storage', 'Prosedur deployment sesuai hosting; bukan aksi dashboard'],
            ['Restart worker / proses antrean / retry job', 'Prosedur operator; periksa driver, worker, dan izin sebelum menjalankan'],
            ['Cleanup selain token reset', 'Menunggu aturan retensi, referensi aktif, dan kebijakan audit'],
            ['Database / backup / restore', 'Prosedur deployment atau pemulihan resmi; bukan aksi dashboard'],
        ]);
        $this->ask('Tekan Enter untuk kembali');
    }

    private function showMaintenanceHistory(string $path, array $recent): void
    {
        $options = ['back' => 'Kembali', 'reference' => 'Cari referensi tindakan'];
        foreach ($recent as $operation) {
            $options[$operation['execution_reference']] = $operation['requested_at'].' | '.$operation['action'].' | '.$operation['status'];
        }
        $choice = $this->choice('Riwayat tindakan (20 terakhir)', $options, 'back');
        if ($choice === 'back') {
            return;
        }
        if ($choice === 'reference') {
            $choice = trim((string) $this->ask('Referensi tindakan (UUID, kosong untuk kembali)'));
            if (! \Illuminate\Support\Str::isUuid($choice)) {
                if ($choice !== '') {
                    $this->warn('Referensi tidak valid.');
                }
                return;
            }
        }
        $response = $this->requestApi('GET', $path.'/'.$choice);
        if ($this->succeeded($response)) {
            $this->showMaintenanceResult($response->json('operation'));
            $this->ask('Tekan Enter untuk kembali');
        }
    }

    private function showMaintenanceResult(array $operation): void
    {
        $this->table(['Kolom', 'Hasil'], [
            ['Referensi', $operation['execution_reference']],
            ['Aksi / target', $operation['action'].' / '.$operation['target_type']],
            ['Pelaku', $operation['actor_user_id'] ? 'Admin #'.$operation['actor_user_id']
                : ($operation['source'] === 'cli' ? 'Shell operator' : 'Admin tidak tersedia')],
            ['Sumber / lingkungan', $operation['source'].' / '.$operation['environment']],
            ['Status', $operation['status']],
            ['Diminta / selesai', $operation['requested_at'].' / '.($operation['completed_at'] ?? 'Belum tercatat')],
            ['Kode hasil', $operation['result_code'] ?? '—'],
            ['Jumlah terdampak', $operation['affected_count'] ?? '—'],
        ]);
    }

    private function operationalOverview(Response $dashboard): void
    {
        $path = '/api/admin/dashboard/operations';
        $this->table(['Status saat membuka dashboard', 'Hasil'], [
            ['Sesi ini', 'Aktif'],
            ['Login Admin lokal', $dashboard->json('services.local_admin_login') === 'disabled'
                ? 'Dinonaktifkan' : 'Jalur tersedia (bukan uji login ulang)'],
            ['Maintenance', $dashboard->json('services.maintenance') === 'enabled' ? 'Aktif' : 'Nonaktif'],
            ['Driver antrean', $dashboard->json('services.queue_driver') ?? 'Tidak tersedia'],
            ['Job antrean belum diambil', $dashboard->json('services.queue_pending') ?? 'Tidak tersedia'],
        ]);

        while (true) {
            $overview = $this->requestApi('GET', $path);
            if (! $this->succeeded($overview)) {
                return;
            }
            $latest = $overview->json('latest');
            $services = $overview->json('services');
            $history = $overview->json('history');
            $this->showOperationalReport($services, $latest);

            $options = ['back' => 'Kembali', 'run' => 'Jalankan pemeriksaan sekarang'];
            if ($history) {
                $options['history'] = 'Lihat riwayat pemeriksaan';
            }
            switch ($this->choice('Status operasional', $options, 'back')) {
                case 'back':
                    return;
                case 'run':
                    $response = $this->requestApi('POST', $path);
                    if ($this->succeeded($response)) {
                        $this->info('Hasil pemeriksaan tersimpan.');
                    }
                    break;
                case 'history':
                    $runs = ['back' => 'Kembali'];
                    foreach ($history as $run) {
                        $runs[$run['id']] = $run['checked_at'].' | '.$this->operationalSource($run);
                    }
                    $choice = $this->choice('Riwayat pemeriksaan (10 terakhir)', $runs, 'back');
                    foreach ($history as $run) {
                        if ($run['id'] === $choice) {
                            $this->showOperationalReport($services, $run);
                            $this->ask('Tekan Enter untuk kembali');
                            break;
                        }
                    }
                    break;
            }
        }
    }

    private function operationalSource(array $run): string
    {
        return match ($run['source']) {
            'manual' => 'Manual'.($run['actor_user_id'] ? ' (Admin #'.$run['actor_user_id'].')' : ''),
            'scheduled' => 'Terjadwal',
            default => 'Artisan',
        };
    }

    private function showOperationalReport(array $services, ?array $run): void
    {
        $labels = ['database' => 'Database', 'doran' => 'Koneksi DORAN', 'queue' => 'Antrean', 'migrations' => 'Migrasi', 'backup' => 'Backup'];
        $statusLabels = ['healthy' => 'Baik', 'failed' => 'Gagal', 'warning' => 'Perlu perhatian', 'unavailable' => 'Tidak tersedia'];
        $resultLabels = [
            'database_responded' => 'Database merespons', 'health_endpoint_unconfigured' => 'Endpoint kesehatan belum dikonfigurasi',
            'health_endpoint_invalid' => 'Endpoint kesehatan tidak valid', 'health_endpoint_unreachable' => 'Endpoint tidak merespons',
            'queue_runs_sync' => 'Driver sync, tidak memakai antrean persisten', 'queue_probe_unsupported' => 'Driver belum didukung',
            'queue_unconfigured' => 'Driver belum dikonfigurasi', 'queue_table_missing' => 'Tabel antrean tidak ditemukan',
            'queue_table_responded' => 'Tabel antrean merespons', 'queue_pending_threshold' => 'Jumlah job mencapai ambang',
            'migrations_current' => 'Semua migrasi dikenal sudah diterapkan', 'migrations_pending' => 'Ada migrasi belum diterapkan',
            'migration_history_differs' => 'Riwayat berbeda dari berkas migrasi', 'migration_repository_missing' => 'Tabel migrasi tidak ditemukan',
            'backup_status_unreported' => 'Belum ada laporan dari operator', 'backup_status_invalid' => 'Laporan backup tidak valid',
            'backup_reported' => 'Backup dan uji restore dilaporkan', 'backup_restore_unreported' => 'Uji restore belum dilaporkan',
            'backup_failed' => 'Operator melaporkan backup gagal',
        ];
        $rows = [];
        foreach ($services as $service) {
            $check = $run['checks'][$service] ?? null;
            $code = $check['result_code'] ?? '';
            $data = $check['details'] ?? [];
            $detail = $resultLabels[$code] ?? (str_starts_with($code, 'http_') ? 'HTTP '.substr($code, 5) : ($code ? 'Pemeriksaan tidak berhasil' : '—'));
            if (isset($data['pending']) && $service === 'queue') {
                $detail .= '; belum diambil: '.$data['pending'].(isset($data['warning_threshold']) ? '; ambang: '.$data['warning_threshold'] : '');
            } elseif ($service === 'migrations' && isset($data['applied'])) {
                $detail .= '; diterapkan: '.$data['applied'].'; menunggu: '.$data['pending'].'; tidak dikenal: '.$data['unknown'];
            } elseif ($service === 'backup' && isset($data['completed_at'])) {
                $scope = ['database' => 'Database', 'files' => 'File', 'database_and_files' => 'Database dan file'];
                $detail .= '; cakupan: '.$scope[$data['scope']].'; selesai: '.$data['completed_at'].'; uji restore: '.($data['restore_tested_at'] ?? 'Belum dilaporkan');
            }
            $rows[] = [$labels[$service] ?? $service, $statusLabels[$check['status'] ?? ''] ?? 'Belum diperiksa', $detail];
        }
        $this->table(['Pemeriksaan layanan', 'Status', 'Rincian'], $rows);
        if ($run !== null) {
            $this->line('Waktu pemeriksaan: '.$run['checked_at'].' | '.$this->operationalSource($run));
            if ($run['stale']) {
                $this->warn('Hasil sudah lama. Jalankan pemeriksaan baru untuk status terkini.');
            }
        }
    }

    private function adminActivity(): void
    {
        $filters = [
            'source' => $this->choice('Sumber aktivitas', [
                'all' => 'Semua', 'account' => 'Pengelolaan akun', 'access' => 'Status akses',
                'onboarding' => 'Persetujuan Creative', 'login' => 'Login',
            ], 'all'),
            'actor_id' => $this->ask('ID pelaku (opsional)'),
            'target_id' => $this->ask('ID akun target (opsional)'),
            'outcome' => $this->choice('Hasil', ['all' => 'Semua', 'success' => 'Berhasil', 'failed' => 'Gagal'], 'all'),
            'from' => $this->ask('Tanggal awal YYYY-MM-DD (opsional)'),
            'to' => $this->ask('Tanggal akhir YYYY-MM-DD (opsional)'),
        ];
        $filters = array_filter($filters, fn ($value) => $value !== null && $value !== '' && $value !== 'all');
        $page = 1;
        while (true) {
            $response = $this->requestApi('GET', '/api/admin/dashboard/activity?'.http_build_query($filters + ['page' => $page]));
            if (! $this->succeeded($response)) {
                return;
            }

            $this->table(['Waktu', 'Sumber', 'Aksi', 'Pelaku', 'Target', 'Hasil'], array_map(
                fn (array $row) => [$row['created_at'], $row['source'], $row['action'], $row['actor_id'], $row['target_id'], $row['outcome']],
                $response->json('data'),
            ));
            $options = ['back' => 'Kembali'];
            if ($page > 1) {
                $options['prev'] = 'Halaman sebelumnya';
            }
            if ($page < $response->json('last_page')) {
                $options['next'] = 'Halaman berikutnya';
            }
            $choice = $this->choice('Log aktivitas', $options, 'back');
            if ($choice === 'back') {
                return;
            }
            $page += $choice === 'next' ? 1 : -1;
        }
    }

    private function notificationsMenu(): void
    {
        $page = 1; $unread = false;
        while (true) {
            $response = $this->requestApi('GET', '/api/notifications?'.http_build_query(['page' => $page, 'unread' => $unread ? 1 : 0]));
            if (! $this->succeeded($response)) return;
            $list = $response->json('notifications');
            $this->line('Belum dibaca: '.$response->json('unread_count'));
            $this->table(['ID', 'Waktu', 'Pemberitahuan', 'Status'], array_map(fn ($n) => [$n['id'], $n['created_at'], $n['title'], $n['read_at'] ? 'Dibaca' : 'Baru'], $list['data']));
            $options = ['back' => 'Kembali'];
            if ($list['data']) $options['open'] = 'Buka notifikasi';
            $options[$unread ? 'all' : 'unread'] = $unread ? 'Tampilkan semua' : 'Tampilkan belum dibaca';
            if ($response->json('unread_count') > 0) $options['read_all'] = 'Tandai semua dibaca';
            if ($page > 1) $options['prev'] = 'Halaman sebelumnya';
            if ($page < $list['last_page']) $options['next'] = 'Halaman berikutnya';
            $choice = $this->choice('Notifikasi', $options, 'back');
            if ($choice === 'back') return;
            if ($choice === 'all' || $choice === 'unread') { $unread = $choice === 'unread'; $page = 1; continue; }
            if ($choice === 'read_all') { $this->succeeded($this->requestApi('POST', '/api/notifications/read-all')); continue; }
            if ($choice === 'next' || $choice === 'prev') { $page += $choice === 'next' ? 1 : -1; continue; }
            $id = $this->ask('ID notifikasi (kosong untuk kembali)');
            if (! ctype_digit((string) $id)) continue;
            $opened = $this->requestApi('POST', '/api/notifications/'.$id.'/open');
            if (! $this->succeeded($opened)) continue;
            if (! $opened->json('available')) { $this->warn('Tujuan sudah tidak tersedia atau akses berubah.'); continue; }
            if ($opened->json('target_type') === 'conversation') $this->messagesConversation((int) $opened->json('target_id'));
            elseif ($opened->json('target_type') === 'creative_approval') $this->reviewMenu();
            elseif ($opened->json('target_type') === 'own_onboarding') $this->showOnboarding();
        }
    }

    private function messagesMenu(): void
    {
        while (true) {
            $action = $this->choice('Messages', ['Kembali', 'Daftar percakapan', 'Percakapan diarsipkan', 'Mulai percakapan'], 0);
            if ($action === 'Kembali') return;
            if ($action === 'Mulai percakapan') {
                $search = $this->ask('Cari nama (kosongkan untuk semua)', '');
                $response = $this->requestApi('GET', '/api/messages/contacts?'.http_build_query(['search' => $search]));
                if (! $this->succeeded($response)) continue;
                $contacts = $response->json();
                if (! $contacts) { $this->info('Tidak ada akun yang dapat dihubungi.'); continue; }
                $this->table(['ID', 'Nama'], array_map(fn ($u) => [$u['id'], $u['name']], $contacts));
                $id = $this->ask('Masukkan ID akun (kosong untuk kembali)');
                if (! $id) continue;
                $response = $this->requestApi('POST', '/api/messages/conversations', ['user_id' => $id]);
                if ($this->succeeded($response)) $this->messagesConversation((int) $response->json('id'));
            } else {
                $search = $this->ask('Cari nama (kosongkan untuk semua)', '');
                $page = 1;
                while (true) {
                    $response = $this->requestApi('GET', '/api/messages/conversations?'.http_build_query(['page' => $page, 'search' => $search, 'archived' => $action === 'Percakapan diarsipkan' ? 1 : 0]));
                    if (! $this->succeeded($response)) break;
                    $items = $response->json('data');
                    if (! $items) $this->info('Belum ada percakapan.');
                    $this->table(['ID', 'Nama', 'Belum dibaca', 'Senyap'], array_map(fn ($c) => [$c['id'], $c['other_name'], $c['unread_count'], $c['is_muted'] ? 'Ya' : 'Tidak'], $items));
                    $options = ['back' => 'Kembali'];
                    if ($items) $options['open'] = 'Buka percakapan';
                    if ($page > 1) $options['prev'] = 'Halaman sebelumnya';
                    if ($page < $response->json('last_page')) $options['next'] = 'Halaman berikutnya';
                    $choice = $this->choice($action, $options, 'back');
                    if ($choice === 'back') break;
                    if ($choice === 'next' || $choice === 'prev') { $page += $choice === 'next' ? 1 : -1; continue; }
                    $id = $this->ask('ID percakapan (kosong untuk kembali)');
                    if (ctype_digit((string) $id)) $this->messagesConversation((int) $id);
                }
            }
        }
    }

    private function messagesConversation(int $id): void
    {
        $response = $this->requestApi('GET', "/api/messages/conversations/{$id}/messages?page=1");
        if (! $this->succeeded($response)) return;
        $items = $response->json('data');
        $this->table(['Waktu', 'ID pengirim', 'Pesan'], array_map(fn ($m) => [$m['sent_at'], $m['sender_user_id'], $m['body'].' '.implode(' ', array_map(fn ($a) => '[File #'.$a['id'].': '.$a['file_name'].']', $m['attachments'] ?? []))], array_reverse($items)));
        if (! empty($items)) $this->requestApi('POST', "/api/messages/conversations/{$id}/read", ['message_id' => $items[0]['id']]);
        $me = $this->requestApi('GET', '/api/auth/me');
        if (! $this->succeeded($me)) return;
        $pipes = [];
        $worker = proc_open(['node', base_path('scripts/messages-realtime.cjs')], [
            0 => ['pipe', 'r'], 1 => STDOUT, 2 => STDERR,
        ], $pipes, base_path(), null, ['bypass_shell' => true]);
        if (! is_resource($worker)) {
            $this->error('Realtime tidak dapat dimulai.');
            return;
        }
        fwrite($pipes[0], json_encode([
            'base' => $this->base, 'conversation' => $id, 'after_id' => $items[0]['id'] ?? 0,
            'user_id' => $me->json('id'), 'cookies' => $this->cookies->toArray(), 'parent' => getmypid(),
            'key' => config('broadcasting.connections.pusher.key'),
            'cluster' => config('broadcasting.connections.pusher.options.cluster', env('PUSHER_APP_CLUSTER')),
        ], JSON_THROW_ON_ERROR)."\n");
        fclose($pipes[0]);
        $this->line('Menghubungkan Messages realtime. Pesan masuk dapat muncul saat Anda mengetik.');
        try {
            while (true) {
                $action = $this->choice('Percakapan', [
                    'back' => 'Kembali', 'compose' => 'Tulis pesan', 'history' => 'Lihat riwayat',
                    'upload' => 'Kirim file', 'media' => 'Lihat media',
                    'archive' => 'Arsipkan', 'unarchive' => 'Keluarkan dari arsip',
                    'mute' => 'Senyapkan', 'unmute' => 'Aktifkan suara',
                ], 'compose');
                if ($action === 'back') return;
                if (in_array($action, ['archive', 'unarchive', 'mute', 'unmute'], true)) {
                    $field = in_array($action, ['archive', 'unarchive'], true) ? 'is_archived' : 'is_muted';
                    $value = in_array($action, ['archive', 'mute'], true);
                    if ($this->succeeded($this->requestApi('PATCH', "/api/messages/conversations/{$id}/preferences", [$field => $value]))) $this->info('Pengaturan percakapan tersimpan.');
                    if ($action === 'archive') return;
                    continue;
                }
                if ($action === 'media') {
                    $mediaPage = max(1, (int) $this->ask('Halaman media', '1'));
                    $response = $this->requestApi('GET', "/api/messages/conversations/{$id}/media?page={$mediaPage}");
                    if ($this->succeeded($response)) $this->table(['ID', 'Nama', 'Jenis', 'Ukuran'], array_map(fn ($a) => [$a['id'], $a['file_name'], $a['kind'], $a['size_bytes']], $response->json('data')));
                    $attachment = $this->ask('ID file untuk diunduh (kosong untuk kembali)');
                    if ($attachment && ctype_digit($attachment)) {
                        $destination = $this->ask('Path tujuan file');
                        if ($destination && ! file_exists($destination)) {
                            $download = $this->requestApi('GET', "/api/messages/conversations/{$id}/attachments/{$attachment}");
                            if ($this->succeeded($download) && file_put_contents($destination, $download->body()) !== false) $this->info('File disimpan.');
                        } else $this->error('Path kosong atau file sudah ada.');
                    }
                    continue;
                }
                if ($action === 'upload') {
                    $path = $this->ask('Path file (maksimal 20 MB)');
                    if (! $path || ! is_file($path) || ! is_readable($path) || filesize($path) > 20 * 1024 * 1024) { $this->error('File tidak dapat dibaca atau melebihi batas.'); continue; }
                    $caption = $this->ask('Pesan tambahan (opsional)', '');
                    $token = $this->cookies->getCookieByName('XSRF-TOKEN');
                    $file = fopen($path, 'rb');
                    try {
                        $upload = Http::acceptJson()->withoutRedirecting()->withOptions(['cookies' => $this->cookies])
                            ->withHeader('X-XSRF-TOKEN', rawurldecode($token->getValue()))->timeout(60)
                            ->attach('file', $file, basename($path))->post($this->base."/api/messages/conversations/{$id}/attachments", [
                                'body' => $caption, 'client_send_id' => (string) \Illuminate\Support\Str::uuid(),
                            ]);
                    } finally { fclose($file); }
                    if ($this->succeeded($upload)) $this->info('File terkirim.');
                    continue;
                }
                if ($action === 'history') {
                    $page = max(1, (int) $this->ask('Halaman riwayat', '1'));
                    $response = $this->requestApi('GET', "/api/messages/conversations/{$id}/messages?page={$page}");
                    if ($this->succeeded($response)) $this->table(['Waktu', 'ID pengirim', 'Pesan'], array_map(fn ($m) => [$m['sent_at'], $m['sender_user_id'], $m['body'].' '.implode(' ', array_map(fn ($a) => '[File #'.$a['id'].': '.$a['file_name'].']', $m['attachments'] ?? []))], array_reverse($response->json('data'))));
                    continue;
                }
                $body = $this->ask('Pesan (kosong untuk batal)');
                if ($body === null || trim($body) === '') continue;
                $response = $this->requestApi('POST', "/api/messages/conversations/{$id}/messages", [
                    'body' => $body, 'client_send_id' => (string) \Illuminate\Support\Str::uuid(),
                ]);
                if ($this->succeeded($response)) $this->info('Pesan terkirim.');
            }
        } finally {
            proc_terminate($worker);
            proc_close($worker);
        }
    }

    private function accountSettings(string $provider): void
    {
        $options = ['Kembali', 'Bahasa dan tema', 'Unggah foto', 'Hapus foto', 'Perangkat aktif', 'Riwayat login'];
        if ($provider === 'local') {
            $options[] = 'Ganti kata sandi';
        }
        $action = $this->choice('Pengaturan akun', $options, 0);
        if ($action === 'Kembali') {
            return;
        }
        if (in_array($action, ['Perangkat aktif', 'Riwayat login'], true)) {
            $this->accountActivity($action);

            return;
        }
        if ($action === 'Bahasa dan tema') {
            $response = $this->requestApi('GET', '/api/auth/account/preferences');
            if (! $this->succeeded($response)) {
                return;
            }
            $this->line('Bahasa: '.$response->json('language_code').' � Tema: '.$response->json('theme'));
            $theme = $this->choice('Pilih tema', ['back' => 'Kembali', 'auto' => 'Auto', 'light' => 'Terang', 'dark' => 'Gelap'], 'back');
            if ($theme !== 'back' && $this->confirm('Simpan tema?')
                && $this->succeeded($this->requestApi('PATCH', '/api/auth/account/preferences', ['theme' => $theme]))) {
                $this->info('Tema tersimpan.');
            }

            return;
        }
        if ($action === 'Ganti kata sandi') {
            $current = $this->secret('Kata sandi saat ini', false);
            $password = $this->secret('Kata sandi baru', false);
            $confirmation = $this->secret('Ulangi kata sandi baru', false);
            if (! $this->confirm('Simpan kata sandi baru?')) {
                return;
            }
            $response = $this->requestApi('POST', '/api/auth/account/password', [
                'current_password' => $current, 'password' => $password, 'password_confirmation' => $confirmation,
            ]);
            unset($current, $password, $confirmation);
            if ($this->succeeded($response)) {
                $this->info('Kata sandi diperbarui.');
            }

            return;
        }
        if ($action === 'Hapus foto') {
            if ($this->confirm('Hapus foto profil?') && $this->succeeded($this->requestApi('DELETE', '/api/auth/account/photo'))) {
                $this->info('Foto profil dihapus.');
            }

            return;
        }
        $path = $this->ask('Path file foto JPEG, PNG, atau WebP');
        if (! is_string($path) || ! is_file($path) || ! is_readable($path) || filesize($path) > 5 * 1024 * 1024) {
            $this->error('File tidak dapat dibaca atau ukurannya melebihi 5 MB.');

            return;
        }
        if (! $this->confirm('Unggah foto profil ini?')) {
            return;
        }
        $token = $this->cookies->getCookieByName('XSRF-TOKEN');
        $file = fopen($path, 'rb');
        try {
            $response = Http::acceptJson()->withoutRedirecting()->withOptions(['cookies' => $this->cookies])
                ->withHeader('X-XSRF-TOKEN', rawurldecode($token->getValue()))
                ->timeout(20)->attach('photo', $file, basename($path))
                ->post($this->base.'/api/auth/account/photo');
        } finally {
            fclose($file);
        }
        if ($this->succeeded($response)) {
            $this->info('Foto profil tersimpan.');
        }
    }

    private function accountActivity(string $action): void
    {
        $path = $action === 'Perangkat aktif' ? '/api/auth/account/sessions' : '/api/auth/account/login-history';
        $page = 1;
        do {
            $response = $this->requestApi('GET', $path.($action === 'Riwayat login' ? '?page='.$page : ''));
            if (! $this->succeeded($response)) {
                return;
            }
            if ($action === 'Perangkat aktif') {
                $sessions = $response->json();
                $this->table(['ID', 'Perangkat', 'Sumber', 'Aktivitas terakhir', 'Sesi saat ini'], array_map(
                    fn ($item) => [$item['id'], $item['device_label'], $item['provider'], $item['last_activity_at'], $item['current'] ? 'Ya' : ''],
                    $sessions,
                ));
                $id = $this->ask('ID perangkat yang akan dicabut (kosong untuk kembali)');
                if (! ctype_digit((string) $id)) {
                    return;
                }
                if ($this->confirm("Cabut sesi perangkat #{$id}?") && $this->succeeded($this->requestApi('DELETE', $path.'/'.$id))) {
                    $this->info('Sesi perangkat dicabut.');
                }

                return;
            }
            $this->table(['Waktu', 'Sumber', 'Hasil', 'Perangkat'], array_map(
                fn ($item) => [$item['created_at'], $item['provider'], $item['outcome'], $item['device_label']],
                $response->json('data'),
            ));
            $page++;
        } while ($page <= $response->json('last_page') && $this->confirm('Tampilkan halaman berikutnya?'));
    }

    private function ownProfile(): void
    {
        $response = $this->requestApi('GET', '/api/auth/account');
        if (! $this->succeeded($response)) {
            return;
        }
        $profile = $response->json();
        $this->table(['Data', 'Isi'], [
            ['Nama lengkap', $profile['name']],
            ['Username', $profile['username'] ?? '�'],
            ['Email', $profile['email'] ?? '�'],
            ['WhatsApp', $profile['whatsapp_number'] ?? '�'],
            ['Divisi', $profile['department'] ?? '�'],
            ['Role', implode(', ', $profile['roles']) ?: 'Belum ditetapkan'],
            ['Status akun', $profile['access_status']],
            ['Onboarding', $profile['onboarding_status'] ?? '�'],
        ]);

        $field = $this->choice('Pengaturan profil', [
            'back' => 'Kembali', 'name' => 'Ubah nama', 'whatsapp_number' => 'Ubah WhatsApp',
        ], 'back');
        if ($field === 'back') {
            return;
        }
        $value = $this->ask($field === 'name' ? 'Nama lengkap baru' : 'Nomor WhatsApp baru');
        if (! $this->confirm('Simpan perubahan profil?')) {
            return;
        }
        if ($this->succeeded($this->requestApi('PATCH', '/api/auth/account', [$field => $value]))) {
            $this->info('Profil diperbarui.');
        }
    }

    private function showOnboarding(): void
    {
        $response = $this->requestApi('GET', '/api/auth/onboarding');
        if (! $this->succeeded($response)) {
            return;
        }

        $status = $response->json('status');
        $this->table(['Data', 'Isi'], [
            ['Status onboarding', $status],
            ['Username Doran', $response->json('prefill.username') ?? '—'],
            ['Email Doran', $response->json('prefill.email') ?? '—'],
            ['ID permohonan', $response->json('application.id') ?? '—'],
        ]);
        if (! in_array($status, ['incomplete', 'rejected'], true) || ! $this->confirm('Isi onboarding sekarang?')) {
            return;
        }

        $departments = collect($response->json('departments'))->mapWithKeys(
            fn (array $department) => ['divisi-'.$department['id'] => $department['name']],
        )->all();
        if ($departments === []) {
            $this->warn('Katalog divisi belum tersedia.');

            return;
        }

        $name = $this->ask('Nama lengkap');
        $department = $this->choice('Divisi', $departments);
        $whatsapp = $this->ask('Nomor WhatsApp');
        if (! $this->confirm('Kirim onboarding?')) {
            return;
        }

        $result = $this->requestApi('POST', '/api/auth/onboarding', [
            'name' => $name, 'department_id' => (int) substr($department, strlen('divisi-')), 'whatsapp_number' => $whatsapp,
        ]);
        if ($this->succeeded($result)) {
            $this->info('Status onboarding: '.$result->json('status'));
        }
    }

    private function changeDepartment(?int $userId = null): void
    {
        $response = $this->requestApi('GET', '/api/auth/departments');
        if (! $this->succeeded($response)) {
            return;
        }
        $choices = collect($response->json())->mapWithKeys(
            fn (array $department) => ['divisi-'.$department['id'] => $department['name']],
        )->all();
        if ($choices === []) {
            $this->warn('Katalog divisi belum tersedia.');

            return;
        }
        $choice = $this->choice('Pilih divisi tujuan', ['back' => 'Kembali'] + $choices, 'back');
        if ($choice === 'back' || ! $this->confirm('Simpan perpindahan divisi?')) {
            return;
        }
        $path = $userId === null ? '/api/auth/department' : '/api/auth/local/accounts/'.$userId.'/department';
        $result = $this->requestApi('PATCH', $path, ['department_id' => (int) substr($choice, strlen('divisi-'))]);
        if ($this->succeeded($result)) {
            $this->info('Status onboarding: '.$result->json('status'));
        }
    }

    private function manageRoles(): void
    {
        $response = $this->requestApi('GET', '/api/auth/role-accounts');
        if (! $this->succeeded($response)) {
            return;
        }
        $this->table(['ID', 'Nama', 'Role'], array_map(
            fn (array $row) => [$row['id'], $row['name'], $row['role']],
            $response->json('data'),
        ));
        if ($response->json('last_page') > 1) {
            $this->line('Menampilkan 25 akun pertama.');
        }
        $id = $this->ask('ID akun (kosong untuk kembali)');
        if (! ctype_digit((string) $id)) {
            return;
        }
        $this->manageAccount((int) $id, 'Ubah atau cabut role', true);
    }

    private function reviewMenu(): void
    {
        while (true) {
            $action = $this->choice('Persetujuan Creative', ['Lihat antrean', 'Buka permohonan', 'Kembali'], 0);
            if ($action === 'Kembali') {
                return;
            }
            if ($action === 'Buka permohonan') {
                $this->reviewApplication();
            } else {
                $this->listApplications();
            }
        }
    }

    private function showAccount(): void
    {
        $id = $this->ask('ID akun');
        if (! ctype_digit((string) $id)) {
            $this->error('Masukkan ID berupa angka.');

            return;
        }
        $response = $this->requestApi('GET', '/api/auth/local/accounts/'.$id);
        if (! $this->succeeded($response)) {
            return;
        }
        $profile = $response->json();
        $rows = [
            ['users.id', $profile['id']],
            ['users.name', $profile['name']],
            ['users.email', $profile['email'] ?? '—'],
            ['users.whatsapp_number', $profile['whatsapp_number'] ?? '—'],
            ['users.access_status', $profile['access_status']],
            ['users.created_at', $profile['created_at'] ?? '—'],
            ['departments.name', $profile['department'] ?? '—'],
            ['onboarding_states.status', $profile['onboarding_status'] ?? '—'],
            ['roles.name', implode(', ', $profile['roles']) ?: 'Belum ditetapkan'],
            ['user_permissions.permission', implode(', ', $profile['permissions']) ?: '—'],
            ['creative_memberships', collect($profile['memberships'])->map(fn ($item) => $item['joined_at'].' sampai '.($item['ended_at'] ?? 'aktif'))->implode('; ') ?: '—'],
        ];

        foreach ($profile['identities'] as $identity) {
            $rows[] = ['auth_identities.username', $identity['username']];
            $rows[] = ['auth_identities.provider', $identity['provider']];
        }

        $this->table(['Kolom', 'Isi'], $rows);
        if ((int) $profile['id'] === $this->adminId) {
            return;
        }

        $hasDoran = collect($profile['identities'])->contains('provider', 'doran');
        $actions = ['Kembali'];
        if ($hasDoran) {
            $actions[] = 'Pindah divisi';
        }

        $suspend = $profile['access_status'] === 'active';
        $action = $suspend ? 'Tangguhkan' : 'Aktifkan kembali';
        $actions[] = $action;
        array_push($actions, 'Ubah atau cabut role', 'Cabut semua sesi', 'Izin Sub App');
        if (! $hasDoran) {
            $actions[] = 'Reset password lokal';
        }
        array_push($actions, 'Ubah data akun', 'Riwayat tindakan');
        $selected = $this->choice('Tindakan akun', $actions, 0);
        if ($selected === 'Pindah divisi') {
            $this->changeDepartment((int) $id);

            return;
        }
        if ($selected !== 'Kembali' && $selected !== $action) {
            $this->manageAccount((int) $id, $selected, $hasDoran);

            return;
        }
        if ($selected !== $action) {
            return;
        }
        $reason = $this->ask('Alasan perubahan akses');
        if ($this->confirm("{$action} akun #{$id}?") && $this->succeeded($this->requestApi('PATCH', '/api/auth/local/accounts/'.$id.'/access', [
            'access_status' => $suspend ? 'suspended' : 'active',
            'reason' => $reason,
        ]))) {
            $this->info('Status akses akun diperbarui.');
        }
    }

    private function accountActionHistory(int $id): void
    {
        $response = $this->requestApi('GET', '/api/auth/local/accounts/'.$id.'/history');
        if ($this->succeeded($response)) {
            foreach (['administrative', 'access'] as $kind) {
                $this->line($kind === 'access' ? 'Riwayat status akses' : 'Riwayat pengelolaan');
                foreach ($response->json($kind.'.data') as $event) {
                    $this->line('#'.$event['id'].' · '.($event['action'] ?? $event['new_status']).' · '.$event['created_at'].' · '.$event['reason']);
                }
                if ($response->json($kind.'.last_page') > 1) {
                    $this->line('Menampilkan 25 tindakan terbaru.');
                }
            }
        }
    }

    private function manageAccount(int $id, string $action, bool $hasDoran): void
    {
        if ($action === 'Riwayat tindakan') {
            $this->accountActionHistory($id);

            return;
        }

        $payload = [];
        switch ($action) {
            case 'Ubah atau cabut role':
                $role = $this->choice('Role baru', [
                    'back' => 'Kembali', 'none' => 'Cabut role aktif', 'user' => 'User', 'admin' => 'Admin',
                    'manager_creative_production' => 'Manajer Creative Production',
                    'spv_creative_designer' => 'SPV Creative Designer', 'creative_designer' => 'Creative Designer',
                    'creative_video' => 'Creative Video', 'content_creator' => 'Content Creator',
                    'creative_video_analyst' => 'Creative Video Analyst',
                ], 'back');
                if ($role === 'back') {
                    return;
                }
                $payload = ['action' => 'role', 'role' => $role === 'none' ? null : $role];
                break;
            case 'Izin Sub App':
                $app = $this->choice('Pilih Sub App', ['back' => 'Kembali', 'creative_space' => 'Creative Space'], 'back');
                if ($app === 'back') {
                    return;
                }
                $permission = $this->choice('Izin Creative Space', ['back' => 'Kembali', 'assessment.hrd' => 'Assessment HRD'], 'back');
                if ($permission === 'back') {
                    return;
                }
                $choice = $this->choice('Assessment HRD', ['Kembali', 'Berikan', 'Cabut'], 0);
                if ($choice === 'Kembali') {
                    return;
                }
                $payload = ['action' => 'permission', 'permission' => $permission, 'enabled' => $choice === 'Berikan'];
                break;
            case 'Cabut semua sesi':
                $payload = ['action' => 'revoke_sessions'];
                break;
            case 'Reset password lokal':
                $password = $this->secret('Kata sandi baru (minimal 6 karakter)', false);
                $confirmation = $this->secret('Ulangi kata sandi baru', false);
                if (! is_string($password) || $password !== $confirmation) {
                    $this->error('Konfirmasi kata sandi tidak sesuai.');

                    return;
                }
                $payload = ['action' => 'reset_password', 'password' => $password];
                unset($password, $confirmation);
                break;
            case 'Ubah data akun':
                $fields = ['back' => 'Kembali', 'name' => 'Nama', 'whatsapp_number' => 'WhatsApp'];
                if (! $hasDoran) {
                    $fields['email'] = 'Email';
                    $fields['username'] = 'Username lokal';
                }
                $field = $this->choice('Pilih data', $fields, 'back');
                if ($field === 'back') {
                    return;
                }
                $value = $this->ask('Nilai baru'.($field === 'email' || $field === 'whatsapp_number' ? ' (kosong untuk menghapus)' : ''));
                $payload = ['action' => $field === 'username' ? 'username' : 'profile', $field => $value === '' ? null : $value];
                break;
            default:
                return;
        }

        $payload['reason'] = $this->ask('Alasan tindakan');
        if ($this->confirm("Jalankan {$action} untuk akun #{$id}?")) {
            $response = $this->requestApi('POST', '/api/auth/local/accounts/'.$id.'/management', $payload);
            if ($this->succeeded($response)) {
                $this->info('Permintaan pengelolaan selesai.');
            }
        }
        unset($payload['password']);
    }

    private function listAccounts(): void
    {
        $search = trim((string) $this->ask('Cari nama atau username (kosong untuk semua)'));
        $status = $this->choice('Status akses', ['all' => 'Semua', 'active' => 'Aktif', 'suspended' => 'Ditangguhkan'], 'all');
        $role = $this->choice('Role', [
            'all' => 'Semua', 'admin' => 'Admin', 'user' => 'User',
            'manager_creative_production' => 'Manajer Creative Production',
            'spv_creative_designer' => 'SPV Creative Designer', 'creative_designer' => 'Creative Designer',
            'creative_video' => 'Creative Video', 'content_creator' => 'Content Creator',
            'creative_video_analyst' => 'Creative Video Analyst',
        ], 'all');
        $onboarding = $this->choice('Status onboarding', ['all' => 'Semua', 'pending' => 'Menunggu', 'completed' => 'Selesai', 'rejected' => 'Ditolak'], 'all');
        $departments = $this->requestApi('GET', '/api/auth/departments');
        if (! $this->succeeded($departments)) {
            return;
        }
        $departmentChoices = ['all' => 'Semua'] + collect($departments->json())->mapWithKeys(fn ($d) => ['divisi-'.$d['id'] => $d['name']])->all();
        $department = $this->choice('Divisi', $departmentChoices, 'all');
        $filters = array_filter([
            'q' => $search ?: null, 'access_status' => $status === 'all' ? null : $status,
            'role' => $role === 'all' ? null : $role, 'onboarding_status' => $onboarding === 'all' ? null : $onboarding,
            'department_id' => $department === 'all' ? null : substr($department, strlen('divisi-')),
        ]);
        $page = 1;
        do {
            $response = $this->requestApi('GET', '/api/auth/local/accounts?'.http_build_query($filters + ['page' => $page]));
            if (! $this->succeeded($response)) {
                return;
            }
            $this->table(['ID', 'Nama', 'Divisi', 'Onboarding', 'Role', 'Akses'], array_map(
                fn (array $account) => [
                    $account['id'], $account['name'], $account['department'] ?? '—',
                    $account['onboarding_status'] ?? '—', $account['role'] ?? 'Belum ditetapkan', $account['access_status'],
                ],
                $response->json('data'),
            ));
            $page++;
        } while ($page <= $response->json('last_page') && $this->confirm('Tampilkan halaman berikutnya?'));
    }

    private function listApplications(): void
    {
        $page = 1;
        do {
            $response = $this->requestApi('GET', '/api/auth/creative-approvals?page='.$page);
            if (! $this->succeeded($response)) {
                return;
            }

            $entries = $response->json('data');
            if ($entries === []) {
                $this->info('Antrean kosong.');

                return;
            }
            $this->table(['ID', 'Nama'], array_map(
                fn (array $entry) => [$entry['id'], $entry['submitted_name']],
                $entries,
            ));
            $page++;
        } while ($page <= $response->json('last_page') && $this->confirm('Tampilkan halaman berikutnya?'));
    }

    private function reviewApplication(): void
    {
        $id = $this->ask('ID permohonan');
        if (! ctype_digit((string) $id)) {
            $this->error('Masukkan ID berupa angka.');

            return;
        }

        $path = '/api/auth/creative-approvals/'.$id;
        $response = $this->requestApi('GET', $path);
        if (! $this->succeeded($response)) {
            return;
        }
        $entry = $response->json('application');
        $this->table(['Nama lengkap', 'Divisi', 'WhatsApp profil', 'Status', 'Role'], [[
            $entry['submitted_name'], $entry['department_name'], $entry['current_whatsapp_number'] ?? 'Belum tersedia', $entry['status'], $entry['role_name'] ?? 'Belum ditetapkan',
        ]]);
        if ($entry['status'] !== 'pending') {
            return;
        }

        $action = $this->choice('Keputusan', ['Kembali', 'Tetapkan role', 'Tolak'], 0);
        if ($action === 'Kembali') {
            return;
        }
        if ($action === 'Tetapkan role') {
            $roles = collect($response->json('roles'))->where('available', true)->pluck('name', 'code');
            if ($roles->isEmpty()) {
                $this->warn('Tidak ada role yang dapat ditetapkan.');

                return;
            }
            $choice = $this->choice('Tetapkan role', ['back' => 'Kembali'] + $roles->all(), 'back');
            if ($choice === 'back') {
                return;
            }
            if (! $this->confirm("Setujui permohonan #{$id} sebagai {$roles[$choice]}?")) {
                return;
            }
            $payload = ['decision' => 'approved', 'role' => $choice];
        } else {
            $payload = ['decision' => 'rejected'];
        }
        if (($action !== 'Tolak' || $this->confirm('Simpan penolakan ini?')) && $this->succeeded($this->requestApi('POST', $path.'/decision', $payload))) {
            $this->info('Keputusan tersimpan.');
        }
    }

    private function requestApi(string $method, string $path, array $data = []): Response
    {
        $token = $this->cookies->getCookieByName('XSRF-TOKEN');
        $request = Http::acceptJson()->withoutRedirecting()->withOptions(['cookies' => $this->cookies])->connectTimeout(1)->timeout(20);
        if (in_array($method, ['POST', 'PATCH', 'DELETE'], true) && $token !== null) {
            $request->withHeader('X-XSRF-TOKEN', rawurldecode($token->getValue()));
        }

        return $request->send($method, $this->base.$path, in_array($method, ['POST', 'PATCH'], true) ? ['json' => $data] : []);
    }

    private function succeeded(Response $response): bool
    {
        if ($response->successful()) {
            return true;
        }

        $this->error((string) ($response->json('message') ?? 'Permintaan gagal.').' (HTTP '.$response->status().')');

        return false;
    }
}
