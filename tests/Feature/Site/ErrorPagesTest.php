<?php

test('a missing page shows the branded 404 instead of the default template', function () {
    $this->get('/this-page-does-not-exist')
        ->assertNotFound()
        ->assertSee('This page has wandered off')
        ->assertSee('Back to home')
        ->assertDontSee('Symfony');
});

test('the error page does not depend on the Vite build', function () {
    $this->get('/this-page-does-not-exist')
        ->assertNotFound()
        ->assertDontSee('/build/assets', escape: false);
});
