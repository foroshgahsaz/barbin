<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserPasswordHashingTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_password_is_hashed_once(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $user = User::query()->create([
            'name' => 'تست',
            'email' => 'test@barbin.local',
            'password' => 'SecretPass1!',
            'is_active' => true,
        ]);
        $user->assignRole(Role::query()->where('name', 'sales_operator')->first());

        $this->assertTrue(Hash::check('SecretPass1!', $user->password));
        $this->assertStringStartsWith('$2y$', $user->password);
    }
}
