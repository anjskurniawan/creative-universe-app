<?php

// Session cookies are passed over stdin, never in command arguments or on disk.
require dirname(__DIR__).'/vendor/autoload.php';

use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;

$config = json_decode((string) fgets(STDIN), true);
if (! is_array($config)) exit(1);
$jar = new CookieJar(false, $config['cookies']);
$client = new Client(['cookies' => $jar, 'timeout' => 5, 'connect_timeout' => 2, 'http_errors' => false]);
$cursor = (int) $config['after_id'];
$failed = false;
$checks = 0;
while (true) {
    // On Windows, exit if the terminal process was closed unexpectedly.
    if (PHP_OS_FAMILY === 'Windows' && ++$checks % 5 === 0) {
        $pid = (int) $config['parent'];
        $processes = shell_exec('tasklist /FI "PID eq '.$pid.'" /NH');
        if (! is_string($processes) || ! preg_match('/\b'.preg_quote((string) $pid, '/').'\b/', $processes)) break;
    } elseif (PHP_OS_FAMILY !== 'Windows' && function_exists('posix_getppid') && posix_getppid() !== (int) $config['parent']) break;
    try {
        $response = $client->get($config['base'].'/api/messages/conversations/'.(int) $config['conversation'].'/messages', [
            'query' => ['after_id' => $cursor], 'headers' => ['Accept' => 'application/json'], 'allow_redirects' => false,
        ]);
        $status = $response->getStatusCode();
        if (in_array($status, [401, 403, 404], true)) {
            fwrite(STDOUT, "\nPolling dihentikan: sesi atau akses percakapan tidak tersedia (HTTP {$status}).\n");
            break;
        }
        if ($status !== 200) throw new RuntimeException('HTTP '.$status);
        $payload = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        if ($failed) { fwrite(STDOUT, "\nKoneksi pesan pulih.\n"); $failed = false; }
        foreach ($payload['data'] as $message) {
            $cursor = (int) $message['id'];
            if ((int) $message['sender_user_id'] !== (int) $config['user_id']) {
                $body = preg_replace('/[\x00-\x08\x0B-\x1F\x7F]/', '', $message['body']);
                fwrite(STDOUT, "\n[Pesan baru #{$message['sender_user_id']} | {$message['sent_at']}] {$body}\n> ");
            }
        }
        if (count($payload['data']) === 100) continue;
    } catch (Throwable $e) {
        if (! $failed) fwrite(STDOUT, "\nKoneksi pesan terputus. Mencoba lagi otomatis.\n");
        $failed = true;
    }
    sleep(3);
}
