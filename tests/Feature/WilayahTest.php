<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

test('wilayah proxy endpoint fetches and caches valid endpoints', function () {
    Cache::flush();

    Http::fake([
        'https://www.emsifa.com/api-wilayah-indonesia/api/provinces.json' => Http::response([
            ['id' => '32', 'name' => 'JAWA BARAT'],
        ], 200),
    ]);

    $response = $this->getJson('/api/wilayah/provinces.json');

    $response
        ->assertOk()
        ->assertJson([
            ['id' => '32', 'name' => 'JAWA BARAT'],
        ]);

    // Panggilan kedua harus dilayani dari cache tanpa request HTTP ulang
    $this->getJson('/api/wilayah/provinces.json')->assertOk();
    Http::assertSentCount(1);
});

test('wilayah proxy rejects invalid or unsafe paths', function () {
    $this->getJson('/api/wilayah/../../.env')->assertNotFound();
    $this->getJson('/api/wilayah/evil.json')->assertNotFound();
});
