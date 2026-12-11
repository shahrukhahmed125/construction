<?php

test('guests see the login page at the root', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Sign In to Workspace', false);
});
