<?php

use App\Support\EventOwnership;

test('memeriksa siapa pemilik event', function (int $userId, ?int $ownerId, bool $expected) {
    expect(EventOwnership::allows($userId, $ownerId))->toBe($expected);
})->with([
    'pemilik' => [7, 7, true],
    'pengguna lain' => [8, 7, false],
    'tanpa owner' => [7, null, false],
]);
