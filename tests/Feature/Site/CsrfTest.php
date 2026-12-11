<?php

beforeEach(function (): void {
    // CSRF verification is skipped while running unit tests; disable that bypass here.
    $this->app['env'] = 'local';
});

it('rejects a newsletter post without a CSRF token', function (): void {
    $this->post('/newsletter', ['email' => 'parent@example.com'])->assertStatus(419);
});

it('rejects an admin login post without a CSRF token', function (): void {
    $this->post(adminUrl('login'), ['email' => 'a@example.com', 'password' => 'x'])->assertStatus(419);
});

it('rejects a cross-site request even with Sec-Fetch-Site', function (): void {
    $this->withHeader('Sec-Fetch-Site', 'cross-site')
        ->post('/newsletter', ['email' => 'parent@example.com'])
        ->assertStatus(419);
});
