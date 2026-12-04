<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('dapat mendaftarkan user baru', function () {
    $payload = [
        'name' => 'Freza',
        'email' => 'freza@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'organizer',
    ];

    $this->postJson('/api/register', $payload)
        ->assertCreated()
        ->assertJsonPath('status', true)
        ->assertJsonPath('user.email', 'freza@example.com')
        ->assertJsonPath('user.role', 'organizer');

    $user = User::where('email', 'freza@example.com')->firstOrFail();
    expect(Hash::check('password123', $user->password))->toBeTrue();
});

it('gagal register ketika validasi tidak valid', function () {
    $this->postJson('/api/register', [
        'name' => '',
        'email' => 'bukan-email',
        'password' => '123',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'email', 'password']);
});

it('dapat login dan menerima bearer token sesuai mode abilities', function (string $mode, array $expectedAbilities) {
    $user = User::factory()->create([
        'password' => Hash::make('password123'),
    ]);

    $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'password123',
        'mode' => $mode,
    ])
        ->assertOk()
        ->assertJsonPath('status', true)
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('abilities', $expectedAbilities)
        ->assertJsonStructure(['token']);
})->with([
    'read' => ['read', ['events:read']],
    'edit' => ['edit', ['events:read', 'events:update']],
    'delete' => ['delete', ['events:read', 'events:delete']],
    'manage' => ['manage', ['events:read', 'events:create', 'events:update', 'events:delete']],
]);

it('gagal login ketika kredensial salah', function () {
    $user = User::factory()->create([
        'password' => Hash::make('password123'),
    ]);

    $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'salah-password',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});

it('menampilkan profil user yang terautentikasi dan menolak akses tanpa token', function () {
    $this->getJson('/api/profile')->assertUnauthorized();

    $user = User::factory()->create(['name' => 'Freza Akbar']);
    $token = $user->createToken('test-token', ['events:read'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/profile')
        ->assertOk()
        ->assertJsonPath('status', true)
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.name', 'Freza Akbar');
});

it('dapat logout dan mencabut token aktif', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test-token', ['events:read'])->plainTextToken;

    $this->assertDatabaseCount('personal_access_tokens', 1);

    $this->withToken($token)
        ->postJson('/api/logout')
        ->assertOk()
        ->assertJsonPath('status', true);

    $this->assertDatabaseCount('personal_access_tokens', 0);
});
