<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Add security headers to every response.
     *
     * Inline <script> blocks must carry nonce="{{ Vite::cspNonce() }}";
     * @vite tags get the nonce automatically.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Must run before the view renders so @vite and inline scripts can read it.
        Vite::useCspNonce();

        $response = $next($request);

        // PHP adds X-Powered-By itself (expose_php), outside the Response object.
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }
        $response->headers->remove('X-Powered-By');

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');

        if (! $response->headers->has('Content-Security-Policy')) {
            $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy());
        }

        return $response;
    }

    protected function contentSecurityPolicy(): string
    {
        // During `npm run dev`, assets and the HMR websocket come from the Vite dev server.
        $devServer = [];
        $devSocket = [];

        if (Vite::isRunningHot()) {
            $origin = rtrim(trim((string) file_get_contents(Vite::hotFile())), '/');
            $devServer[] = $origin;
            $devSocket[] = preg_replace('#^http#', 'ws', $origin);
        }

        $directives = [
            'default-src' => ["'self'"],
            // 'unsafe-eval' is required by Alpine.js (standard build evaluates x-data / @click expressions).
            'script-src' => ["'self'", "'nonce-".Vite::cspNonce()."'", "'unsafe-eval'", ...$devServer],
            // 'unsafe-inline' covers style="" attributes in Blade components and Vite's dev-mode <style> injection.
            'style-src' => ["'self'", "'unsafe-inline'", ...$devServer],
            // data: is needed by @tailwindcss/forms, which draws checkbox/select icons as data: SVGs.
            'img-src' => ["'self'", 'data:', 'blob:', ...$devServer],
            'font-src' => ["'self'", ...$devServer],
            'connect-src' => ["'self'", ...$devServer, ...$devSocket],
            'object-src' => ["'none'"],
            'base-uri' => ["'self'"],
            'form-action' => ["'self'"],
            'frame-ancestors' => ["'none'"],
        ];

        return collect($directives)
            ->map(fn (array $sources, string $name) => $name.' '.implode(' ', $sources))
            ->implode('; ');
    }
}
