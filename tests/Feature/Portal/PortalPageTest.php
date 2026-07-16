<?php

declare(strict_types=1);

it('renders the investor portal landing page through the base layout', function () {
    $response = $this->get(route('portal.home'));

    $response->assertOk()
        ->assertSee('Investor portal', escape: false)
        ->assertSee(config('app.name'), escape: false);
});

it('redirects the root URL to the portal', function () {
    $this->get('/')->assertRedirect('/portal');
});
