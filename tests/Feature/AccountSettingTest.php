<?php

use App\Models\Guru;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('profile route is temporarily disabled', function () {
    $user = User::create([
        'name' => 'Admin Test',
        'username' => 'admin_test',
        'email' => 'admin@example.com',
        'role' => User::ROLE_ADMIN,
        'password' => Hash::make('password123'),
        'is_active' => true,
    ]);

    $this->actingAs($user)
        ->get('/profile')
        ->assertNotFound();
});

test('guests are redirected to login when accessing account settings', function () {
    $this->get(route('account.settings'))
        ->assertRedirect(route('login'));
});

test('authenticated user can view account settings and dropdown hides edit profile', function () {
    $user = User::create([
        'name' => 'Guru Test',
        'username' => 'guru_test',
        'email' => 'guru@example.com',
        'role' => User::ROLE_GURU,
        'password' => Hash::make('password123'),
        'is_active' => true,
    ]);

    $response = $this->actingAs($user)->get(route('account.settings'));

    $response->assertOk()
        ->assertSee('Account Settings')
        ->assertSee('Ubah Alamat Email')
        ->assertSee('Ubah Password')
        ->assertSee('guru@example.com')
        ->assertDontSee('Edit profile');
});

test('user can update email and sync to related guru profile', function () {
    $user = User::create([
        'name' => 'Guru Email',
        'username' => 'guru_email',
        'email' => 'old@example.com',
        'role' => User::ROLE_GURU,
        'password' => Hash::make('password123'),
        'is_active' => true,
    ]);

    $guru = Guru::create([
        'user_id' => $user->id,
        'nama' => 'Guru Email',
        'email' => 'old@example.com',
    ]);

    $this->actingAs($user)
        ->from(route('account.settings'))
        ->put(route('account.settings.email'), [
            'email' => 'new@example.com',
        ])
        ->assertRedirect(route('account.settings'))
        ->assertSessionHas('success_email');

    expect($user->fresh()->email)->toBe('new@example.com');
    expect($guru->fresh()->email)->toBe('new@example.com');
});

test('user cannot use an email already taken by another user', function () {
    User::create([
        'name' => 'Other User',
        'username' => 'other_user',
        'email' => 'taken@example.com',
        'role' => User::ROLE_GURU,
        'password' => Hash::make('password123'),
        'is_active' => true,
    ]);

    $user = User::create([
        'name' => 'Current User',
        'username' => 'current_user',
        'email' => 'current@example.com',
        'role' => User::ROLE_GURU,
        'password' => Hash::make('password123'),
        'is_active' => true,
    ]);

    $this->actingAs($user)
        ->from(route('account.settings'))
        ->put(route('account.settings.email'), [
            'email' => 'taken@example.com',
        ])
        ->assertRedirect(route('account.settings'))
        ->assertSessionHasErrors('email');

    expect($user->fresh()->email)->toBe('current@example.com');
});

test('user can update password and plain_password is cleared', function () {
    $user = User::create([
        'name' => 'Password User',
        'username' => 'pass_user',
        'email' => 'pass@example.com',
        'role' => User::ROLE_GURU,
        'password' => Hash::make('oldpass123'),
        'plain_password' => 'oldpass123',
        'is_active' => true,
    ]);

    $this->actingAs($user)
        ->from(route('account.settings'))
        ->put(route('account.settings.password'), [
            'current_password' => 'oldpass123',
            'password' => 'newpass456',
            'password_confirmation' => 'newpass456',
        ])
        ->assertRedirect(route('account.settings'))
        ->assertSessionHas('success_password');

    $user->refresh();

    expect(Hash::check('newpass456', $user->password))->toBeTrue();
    expect(Hash::check('oldpass123', $user->password))->toBeFalse();
    expect($user->plain_password)->toBeNull();
});

test('password update fails with wrong current password', function () {
    $user = User::create([
        'name' => 'Wrong Pass User',
        'username' => 'wrong_pass',
        'email' => 'wrong@example.com',
        'role' => User::ROLE_GURU,
        'password' => Hash::make('correct123'),
        'is_active' => true,
    ]);

    $this->actingAs($user)
        ->from(route('account.settings'))
        ->put(route('account.settings.password'), [
            'current_password' => 'salah123',
            'password' => 'newpass456',
            'password_confirmation' => 'newpass456',
        ])
        ->assertRedirect(route('account.settings'))
        ->assertSessionHasErrors('current_password');

    expect(Hash::check('correct123', $user->fresh()->password))->toBeTrue();
});
