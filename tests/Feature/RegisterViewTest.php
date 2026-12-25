<?php

use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->withoutVite();

    Route::view('/register', 'auth.register')->middleware('web')->name('register');
    Route::post('/register', fn () => redirect()->route('register')->withErrors([
        'email' => 'The email has already been taken.',
        'password' => 'The password must be at least 8 characters.',
    ])->withInput(request()->all()))->middleware('web')->name('register.store');
    Route::get('/login', fn () => '')->name('login');
    Route::getRoutes()->refreshNameLookups();
});

test('the registration view submits the expected holder registration fields', function () {
    $response = $this->get('/register');

    $response->assertOk()
        ->assertSee('method="POST"', false)
        ->assertSee('action="'.route('register.store').'"', false)
        ->assertSee('name="_token"', false)
        ->assertSee('name="name"', false)
        ->assertSee('name="email"', false)
        ->assertSee('name="password"', false)
        ->assertSee('name="password_confirmation"', false)
        ->assertDontSee('name="role"', false)
        ->assertSee('href="'.route('login').'"', false);
});

test('registration errors identify the affected fields and only refill name and email', function () {
    $response = $this->followingRedirects()->post('/register', [
        'name' => 'Demo Holder',
        'email' => 'holder@example.test',
        'password' => 'unused-demo-value',
        'password_confirmation' => 'unused-demo-confirmation',
    ]);

    $response->assertOk()
        ->assertSee('value="Demo Holder"', false)
        ->assertSee('value="holder@example.test"', false)
        ->assertSee('aria-describedby="register-email-error"', false)
        ->assertSee('aria-describedby="register-password-hint register-password-error"', false)
        ->assertSeeText('The email has already been taken.')
        ->assertSeeText('The password must be at least 8 characters.')
        ->assertDontSee('unused-demo-value')
        ->assertDontSee('unused-demo-confirmation');
});
