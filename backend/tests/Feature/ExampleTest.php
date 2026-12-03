<?php

test('the application health endpoint is available', function () {
    $this->getJson('/api/health')
        ->assertOk()
        ->assertJson([
            'status' => 'ok',
        ]);
});

test('the application up endpoint is available', function () {
    $this->get('/up')->assertOk();
});
