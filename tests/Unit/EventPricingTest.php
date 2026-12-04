<?php

use App\Support\EventPricing;

test('memeriksa apakah tiket event gratis', function (int $ticketPrice, bool $expected) {
    expect(EventPricing::isFree($ticketPrice))->toBe($expected);
})->with([
    'gratis' => [0, true],
    'berbayar' => [50000, false],
    'negatif' => [-1000, true],
]);

test('menghitung total harga tiket event', function (int $ticketPrice, int $quantity, int $expected) {
    expect(EventPricing::totalPrice($ticketPrice, $quantity))->toBe($expected);
})->with([
    'dua tiket berbayar' => [75000, 2, 150000],
    'event gratis' => [0, 3, 0],
    'jumlah nol' => [50000, 0, 0],
    'harga negatif' => [-5000, 2, 0],
]);
