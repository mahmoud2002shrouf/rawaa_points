<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class EnsureAdminUser extends Command
{
    protected $signature = 'rawaa:ensure-admin';

    protected $description = 'Create the first admin from ADMIN_EMAIL and ADMIN_PASSWORD when no users exist';

    public function handle(): int
    {
        if (User::query()->exists()) {
            $this->info('Users already exist; no admin created.');

            return self::SUCCESS;
        }

        $validator = Validator::make([
            'ADMIN_EMAIL' => config('rawaa.admin.email'),
            'ADMIN_PASSWORD' => config('rawaa.admin.password'),
        ], [
            'ADMIN_EMAIL' => ['required', 'email'],
            'ADMIN_PASSWORD' => ['required', 'string', 'min:12'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $admin = new User([
            'name' => 'Admin',
            'email' => $validator->validated()['ADMIN_EMAIL'],
            'password' => $validator->validated()['ADMIN_PASSWORD'],
        ]);
        $admin->is_admin = true;
        $admin->save();

        $this->info('Initial admin user created.');

        return self::SUCCESS;
    }
}
