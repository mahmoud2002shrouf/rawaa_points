<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class EnsureAdminUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_the_first_admin(): void
    {
        $password = Str::random(20);
        config()->set('rawaa.admin', ['email' => 'owner@rawaa.test', 'password' => $password]);

        $this->artisan('rawaa:ensure-admin')->assertSuccessful();

        $admin = User::sole();
        $this->assertTrue($admin->is_admin);
        $this->assertTrue(Hash::check($password, $admin->password));
    }

    public function test_it_does_nothing_when_a_user_exists(): void
    {
        User::factory()->create();
        config()->set('rawaa.admin', ['email' => null, 'password' => null]);

        $this->artisan('rawaa:ensure-admin')->assertSuccessful();

        $this->assertDatabaseCount('users', 1);
    }

    public function test_it_fails_on_missing_or_weak_credentials(): void
    {
        config()->set('rawaa.admin', ['email' => 'owner@rawaa.test', 'password' => 'short']);

        $this->artisan('rawaa:ensure-admin')->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }
}
