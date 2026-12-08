<?php

use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('seeded admin user can authenticate and sign out', function (): void {
    $this->seed(AdminUserSeeder::class);

    $this->post(route('login.post'), [
        'email' => 'admin@mail.com',
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();

    $this->post(route('login.post'), [
        'email' => 'admin@mail.com',
        'password' => 'Admin@123',
        'remember' => 'on',
    ])->assertRedirect(route('dashboard'))
        ->assertSessionHas('success');

    $this->assertAuthenticated();

    $this->post(route('logout'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('success');

    $this->assertGuest();
});
