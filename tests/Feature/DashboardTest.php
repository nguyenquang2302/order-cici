<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('admins can visit data normalization', function () {
    $user = User::factory()->create(['role' => 'admin']);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('DataNormalization'));
});

test('ordinary users cannot visit data normalization', function () {
    $user = User::factory()->create(['role' => 'user']);

    $this->actingAs($user)->get(route('dashboard'))->assertForbidden();
});

test('old business endpoints are removed', function () {
    $user = User::factory()->create(['role' => 'admin']);
    $this->actingAs($user);

    foreach (['/orders', '/products', '/categories', '/inventory', '/reports', '/dat-mon'] as $path) {
        $this->get($path)->assertNotFound();
    }

    $this->post('/api/mb/payment')->assertNotFound();
    $this->post('/send-telegram')->assertNotFound();
});

test('session audit is restricted to admins', function () {
    $this->getJson('/session-audit')->assertUnauthorized();
    $user = User::factory()->create(['role' => 'user']);
    $this->actingAs($user)->getJson('/session-audit')->assertForbidden();
});

test('session audit rejects non-target databases', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->getJson('/session-audit')->assertUnprocessable();
});

test('update test requires an admin', function () {
    $this->postJson('/session-audit/test-update')->assertUnauthorized();
    $user = User::factory()->create(['role' => 'user']);
    $this->actingAs($user)->postJson('/session-audit/test-update')->assertForbidden();
});

test('update test rejects non-target databases', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->postJson('/session-audit/test-update')->assertUnprocessable();
});

test('fixture commit requires an admin and target database', function () {
    $this->postJson('/session-audit/run-fixtures')->assertUnauthorized();
    $user = User::factory()->create(['role' => 'user']);
    $this->actingAs($user)->postJson('/session-audit/run-fixtures')->assertForbidden();
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->postJson('/session-audit/run-fixtures')->assertUnprocessable();
});
