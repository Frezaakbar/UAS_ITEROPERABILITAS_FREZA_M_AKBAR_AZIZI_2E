<?php

use App\Models\Event;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('menolak akses endpoint events tanpa autentikasi', function () {
    $this->getJson('/api/events')->assertUnauthorized();
    $this->postJson('/api/events', [])->assertUnauthorized();
});

it('membuat dan menyimpan data event untuk user terautentikasi dengan izin create', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user, ['events:create']);

    $payload = [
        'kode_event' => 'EVT-001',
        'nama_event' => 'Konser Musik Kampus',
        'penyelenggara' => 'BEM Kampus',
        'lokasi' => 'Auditorium',
        'harga_tiket' => 50000,
    ];

    $this->postJson('/api/events', $payload)
        ->assertCreated()
        ->assertJsonPath('status', true)
        ->assertJsonPath('data.kode_event', $payload['kode_event'])
        ->assertJsonPath('data.user_id', $user->id);

    $this->assertDatabaseHas('events', [
        ...$payload,
        'user_id' => $user->id,
    ]);
});

it('menolak membuat event jika token tidak memiliki ability create', function () {
    Sanctum::actingAs(User::factory()->create(), ['events:read']);

    $this->postJson('/api/events', [
        'kode_event' => 'EVT-002',
        'nama_event' => 'Seminar',
        'penyelenggara' => 'Himpunan',
        'lokasi' => 'Aula',
        'harga_tiket' => 10000,
    ])->assertForbidden();
});

it('gagal membuat event ketika validasi tidak terpenuhi', function () {
    Sanctum::actingAs(User::factory()->create(), ['events:create']);

    $this->postJson('/api/events', [
        'kode_event' => '',
        'harga_tiket' => 'bukan-angka',
    ])
        ->assertStatus(400)
        ->assertJsonPath('status', false)
        ->assertJsonStructure(['errors' => ['kode_event', 'nama_event', 'penyelenggara', 'lokasi', 'harga_tiket']]);
});

it('menampilkan daftar seluruh event kepada pengguna dengan ability read', function () {
    $owner = User::factory()->create();
    $event = Event::factory()->for($owner)->create();
    Sanctum::actingAs($owner, ['events:read']);

    $this->getJson('/api/events')
        ->assertOk()
        ->assertJsonPath('status', true)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.kode_event', $event->kode_event)
        ->assertJsonPath('data.0.user.id', $owner->id);
});

it('menolak menampilkan daftar event jika token tidak memiliki ability read', function () {
    Sanctum::actingAs(User::factory()->create(), ['events:create']);

    $this->getJson('/api/events')->assertForbidden();
});

it('menampilkan detail event milik sendiri kepada pengguna dengan ability read', function () {
    $owner = User::factory()->create();
    $event = Event::factory()->for($owner)->create();
    Sanctum::actingAs($owner, ['events:read']);

    $this->getJson("/api/events/{$event->kode_event}")
        ->assertOk()
        ->assertJsonPath('status', true)
        ->assertJsonPath('data.kode_event', $event->kode_event)
        ->assertJsonPath('data.user_id', $owner->id);
});

it('menolak menampilkan detail event milik pengguna lain', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $event = Event::factory()->for($owner)->create();
    Sanctum::actingAs($otherUser, ['events:read']);

    $this->getJson("/api/events/{$event->kode_event}")->assertForbidden();
});

it('mengembalikan 404 ketika detail event tidak ditemukan', function () {
    Sanctum::actingAs(User::factory()->create(), ['events:read']);

    $this->getJson('/api/events/TIDAK-ADA')
        ->assertNotFound()
        ->assertJsonPath('status', false);
});

it('memperbarui data event milik sendiri dengan ability update', function () {
    $owner = User::factory()->create();
    $event = Event::factory()->for($owner)->create();
    Sanctum::actingAs($owner, ['events:update']);

    $payload = [
        'nama_event' => 'Workshop API Lanjutan',
        'penyelenggara' => 'Himpunan Informatika',
        'lokasi' => 'Lab Komputer 2',
        'harga_tiket' => 75000,
    ];

    $this->putJson("/api/events/{$event->kode_event}", $payload)
        ->assertOk()
        ->assertJsonPath('status', true)
        ->assertJsonPath('data.nama_event', $payload['nama_event']);

    $this->assertDatabaseHas('events', [
        'kode_event' => $event->kode_event,
        'user_id' => $owner->id,
        ...$payload,
    ]);
});

it('menolak memperbarui event milik pengguna lain atau tanpa ability update', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $event = Event::factory()->for($owner)->create();

    Sanctum::actingAs($owner, ['events:read']);
    $this->putJson("/api/events/{$event->kode_event}", [
        'nama_event' => 'Baru',
        'penyelenggara' => 'Panitia',
        'lokasi' => 'Aula',
        'harga_tiket' => 10000,
    ])->assertForbidden();

    Sanctum::actingAs($otherUser, ['events:update']);
    $this->putJson("/api/events/{$event->kode_event}", [
        'nama_event' => 'Baru',
        'penyelenggara' => 'Panitia',
        'lokasi' => 'Aula',
        'harga_tiket' => 10000,
    ])->assertForbidden();
});

it('menghapus data event milik sendiri dengan ability delete', function () {
    $owner = User::factory()->create();
    $event = Event::factory()->for($owner)->create();
    Sanctum::actingAs($owner, ['events:delete']);

    $this->deleteJson("/api/events/{$event->kode_event}")
        ->assertOk()
        ->assertJsonPath('status', true);

    $this->assertModelMissing($event);
});

it('menolak menghapus event milik pengguna lain atau tanpa ability delete', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $event = Event::factory()->for($owner)->create();

    Sanctum::actingAs($owner, ['events:read']);
    $this->deleteJson("/api/events/{$event->kode_event}")->assertForbidden();

    Sanctum::actingAs($otherUser, ['events:delete']);
    $this->deleteJson("/api/events/{$event->kode_event}")->assertForbidden();
});
