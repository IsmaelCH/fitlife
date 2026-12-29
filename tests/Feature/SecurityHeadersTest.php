<?php

use Illuminate\Support\Facades\Vite;

it('sends the security headers', function (string $uri) {
    $response = $this->get($uri);

    $response->assertHeader('X-Content-Type-Options', 'nosniff');
    $response->assertHeader('X-Frame-Options', 'DENY');
    $response->assertHeaderMissing('X-Powered-By');

    $csp = $response->headers->get('Content-Security-Policy');

    expect($csp)
        ->toContain("default-src 'self'")
        ->toContain("script-src 'self' 'nonce-")
        ->toContain("frame-ancestors 'none'")
        ->toContain("object-src 'none'")
        ->not->toContain('fonts.bunny.net');
})->with(['/', '/news', '/login', '/route-that-does-not-exist']);

it('puts the CSP nonce on every script tag', function (string $uri) {
    $response = $this->get($uri);
    $html = $response->getContent();
    $nonce = Vite::cspNonce();

    expect($nonce)->not->toBeEmpty();
    expect($response->headers->get('Content-Security-Policy'))->toContain("'nonce-{$nonce}'");

    preg_match_all('/<script\b[^>]*>/i', $html, $tags);
    expect($tags[0])->not->toBeEmpty();

    foreach ($tags[0] as $tag) {
        expect($tag)->toContain('nonce="'.$nonce.'"');
    }

    // Inline event handlers are blocked by the CSP, so none may be rendered.
    expect($html)->not->toMatch('/\son(click|submit|change|load|input|error)\s*=/i');
})->with(['/', '/news', '/login']);

it('uses a fresh nonce on each request', function () {
    $first = $this->get('/')->headers->get('Content-Security-Policy');
    $second = $this->get('/')->headers->get('Content-Security-Policy');

    expect($first)->not->toBe($second);
});

it('adds integrity attributes to built Vite assets', function () {
    if (! file_exists(public_path('build/manifest.json'))) {
        $this->markTestSkipped('Run `npm run build` first.');
    }

    $html = $this->get('/login')->getContent();

    preg_match_all('/<(?:script|link)\b[^>]*\/build\/assets\/[^>]*>/i', $html, $tags);
    expect($tags[0])->not->toBeEmpty();

    foreach ($tags[0] as $tag) {
        expect($tag)->toMatch('/integrity="sha384-[A-Za-z0-9+\/=]+"/');
    }
});

it('allows the Vite dev server and its HMR websocket while hot', function () {
    $hot = tempnam(sys_get_temp_dir(), 'hot');
    file_put_contents($hot, 'http://localhost:5173');
    Vite::useHotFile($hot);

    try {
        $csp = $this->get('/login')->headers->get('Content-Security-Policy');
    } finally {
        unlink($hot);
    }

    expect($csp)
        ->toMatch("#script-src [^;]*http://localhost:5173#")
        ->toMatch("#style-src [^;]*http://localhost:5173#")
        ->toMatch("#connect-src [^;]*ws://localhost:5173#");
});

it('keeps the XSRF-TOKEN cookie readable by JavaScript', function () {
    $cookie = collect($this->get('/login')->headers->getCookies())
        ->first(fn ($c) => $c->getName() === 'XSRF-TOKEN');

    expect($cookie)->not->toBeNull();
    expect($cookie->isHttpOnly())->toBeFalse();
});
