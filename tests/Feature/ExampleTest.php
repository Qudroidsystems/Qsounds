<?php

test('the server answers', function () {
    $this->get('/')->assertOk();
    $this->getJson('/api/v1/health')->assertOk()->assertJsonPath('success', true);
});
