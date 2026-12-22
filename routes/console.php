<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

Artisan::command('payyfor:admin {email} {name}', function (string $email, string $name) {
    if (User::where('email', $email)->exists()) {
        $this->error('That email already has an account.');

        return 1;
    }

    $password = Str::password(14, symbols: false);
    User::create(['email' => $email, 'name' => $name, 'password' => $password, 'role' => 'admin']);
    $this->info("Admin created. Temporary password: $password");

    return 0;
})->purpose('Create an admin account');
