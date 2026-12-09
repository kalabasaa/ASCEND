<?php

test('dev login redirects to the normal login page without authenticating', function () {
    $response = $this->get('/dev-login');

    $response->assertRedirect('/login');
    $this->assertGuest();
});
