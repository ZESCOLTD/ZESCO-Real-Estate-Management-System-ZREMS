<?php

test('the login page does not offer public registration', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee("Don't have an account?")
        ->assertDontSee('/register');
});

test('public registration and employee verification endpoints are unavailable', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register')->assertNotFound();
    $this->postJson('/register/verify')->assertNotFound();
});