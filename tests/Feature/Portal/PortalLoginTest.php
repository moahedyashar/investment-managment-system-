<?php

declare(strict_types=1);

use App\Livewire\Portal\Auth\Login;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

it('signs a user into the portal with valid credentials', function () {
    $user = User::factory()->create(['password' => Hash::make('password123')]);

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'password123')
        ->call('login')
        ->assertRedirect(route('portal.dashboard'));

    $this->assertAuthenticatedAs($user);
});

it('rejects invalid credentials and stays a guest', function () {
    $user = User::factory()->create(['password' => Hash::make('password123')]);

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'wrong-password')
        ->call('login')
        ->assertHasErrors('email');

    $this->assertGuest();
});

it('blocks a suspended user from the portal', function () {
    $user = User::factory()->create([
        'password' => Hash::make('password123'),
        'is_active' => false,
    ]);

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'password123')
        ->call('login')
        ->assertHasErrors('email');

    $this->assertGuest();
});

it('requires an email and password', function () {
    Livewire::test(Login::class)
        ->set('email', '')
        ->set('password', '')
        ->call('login')
        ->assertHasErrors(['email' => 'required', 'password' => 'required']);
});
