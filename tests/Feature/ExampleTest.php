<?php

test('root url redirects to the inventory dashboard', function () {
    $this->get('/')->assertRedirect('/dashboard');
});

test('login page returns a successful response', function () {
    $this->get('/login')->assertOk();
});
