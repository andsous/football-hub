<?php

test('the application uses utc timezone', function () {
    expect(config('app.timezone'))->toBe('UTC');
});
