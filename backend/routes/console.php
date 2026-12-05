<?php

use App\Http\Middleware\RequireDevelopmentAdmin;
use App\Services\DevelopmentAdminIdentity;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('dev:provision-admin {username}', function (DevelopmentAdminIdentity $identities) {
    if (! RequireDevelopmentAdmin::enabled()) {
        $this->error('Development Admin provisioning is disabled.');

        return 1;
    }

    $username = $this->argument('username');
    if (! preg_match(DevelopmentAdminIdentity::USERNAME_PATTERN, $username)) {
        $this->error('Use a synthetic identifier: 3-40 lowercase letters, digits, or hyphens, starting with a letter.');

        return 1;
    }
    if ($identities->find($username) !== null) {
        $this->error('A local identity already exists. Nothing was changed.');

        return 1;
    }

    $password = $this->secret('Password', false);
    if (! is_string($password) || strlen($password) < 12 || strlen($password) > 72
        || str_contains($password, "\0")) {
        $this->error('Password must have 12-72 bytes and contain no NUL bytes.');

        return 1;
    }
    if (! $identities->provision($username, $password)) {
        $this->error('A local identity already exists. Nothing was changed.');

        return 1;
    }

    $this->info('Development Admin provisioned.');

    return 0;
})->purpose('Provision an Admin account only in opted-in local SQLite development');
