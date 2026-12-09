<?php

use App\Models\User;

test('admin account and logout action appear at the bottom of the sidebar', function () {
    $admin = User::create([
        'username' => 'admin.renier',
        'email' => 'admin.renier@example.test',
        'password' => 'password',
        'role' => 'admin',
        'email_verified_at' => now(),
    ]);

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));

    $response->assertOk()
        ->assertSee('admin-sidebar__footer', false)
        ->assertSee('admin.renier')
        ->assertSee('Log out')
        ->assertSee(route('logout'), false);
});
