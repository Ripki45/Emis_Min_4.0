<?php

use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('emis.dashboard'));
    $response->assertRedirect(route('login'));
});

test('legacy dashboard route redirects to emis dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('emis.dashboard'));
});

test('authenticated users can visit the emis dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('emis.dashboard'));
    $response->assertOk();
});
