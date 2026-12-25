<?php

use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->withoutVite();

    Route::view('/login', 'auth.login')->middleware('web')->name('login');
    Route::post('/login', fn () => redirect()->route('login')
        ->withErrors(['email' => 'Invalid email or password.'])
        ->withInput(request()->only('email', 'password')))
        ->middleware('web')->name('login.store');
    Route::get('/register', fn () => '')->name('register');
    Route::getRoutes()->refreshNameLookups();
});

test('the login page uses the backend form contract', function () {
    $this->get('/login')->assertOk()
        ->assertSee('method="POST"', false)
        ->assertSee('action="'.route('login.store').'"', false)
        ->assertSee('name="_token"', false)
        ->assertSee('name="email"', false)
        ->assertSee('name="password"', false)
        ->assertDontSee('name="role"', false)
        ->assertSee('href="'.route('register').'"', false);
});

test('the login page displays the backend error and does not refill the password', function () {
    $this->followingRedirects()->post('/login', [
        'email' => 'holder@example.test',
        'password' => 'unused-demo-value',
    ])->assertOk()
        ->assertSeeText('Invalid email or password.')
        ->assertSee('aria-describedby="login-email-error"', false)
        ->assertSee('value="holder@example.test"', false)
        ->assertDontSee('unused-demo-value');
});
