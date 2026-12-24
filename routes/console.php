<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('schemes:admin {email} {--revoke}', function () {
    $user = \App\Models\User::where('email', strtolower(trim($this->argument('email'))))->first();
    if ($user === null) {
        $this->error('No user was found for that email address.');

        return 1;
    }

    $user->is_scheme_admin = ! $this->option('revoke');
    $user->save();
    $this->info($user->is_scheme_admin ? 'Scheme document permission granted.' : 'Scheme document permission revoked.');

    return 0;
})->purpose('Grant or revoke permission to manage scheme documents');
