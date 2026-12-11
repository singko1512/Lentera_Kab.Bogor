<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeadersMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Enforce HTTPS redirect in production, when FORCE_HTTPS is true, or when APP_URL is HTTPS
        $forceHttps = config('app.force_https') 
            || app()->environment('production') 
            || env('FORCE_HTTPS', false) 
            || str_starts_with((string) config('app.url'), 'https://');

        $isRequestSecure = $request->isSecure()
            || (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

        if ($forceHttps && ! $isRequestSecure) {
            $rawUri = $request->getRequestUri();
            // Sanitize URI to prevent protocol-relative open redirect (e.g. //evil.com or /\evil.com)
            $cleanUri = '/' . ltrim($rawUri, "/\\");
            return redirect()->secure($cleanUri, 301);
        }

        // Validasi query string terhadap manipulasi parameter / CRLF injection / null bytes / XSS tag injection
        foreach ($request->query->all() as $key => $value) {
            if (is_string($key)) {
                if (preg_match('/[\r\n\0]/', $key) || preg_match('/[<>]/', $key)) {
                    abort(400, 'Parameter URL tidak valid.');
                }
            }
            if (is_string($value)) {
                if (preg_match('/[\r\n\0]/', $value)) {
                    abort(400, 'Nilai parameter URL tidak valid.');
                }
                // Deteksi upaya injeksi tag HTML / XSS pada parameter URL (misal: cw3sm<a atau <script)
                if (preg_match('/<[a-z!]/i', $value)) {
                    abort(400, 'Karakter atau tag HTML pada parameter URL tidak diizinkan.');
                }
            }
        }

        // Validasi parameter redirect URL terhadap Open Redirect (CWE-601)
        $redirectParamKeys = [
            'redirect', 'redirect_to', 'redirect_url', 'return', 'return_to', 'return_url',
            'next', 'url', 'target', 'to', 'destination', 'continue', 'callback', 'ref', 'goto', 'redir'
        ];

        foreach ($redirectParamKeys as $paramKey) {
            if ($request->has($paramKey)) {
                $targetVal = $request->query($paramKey) ?? $request->input($paramKey);
                if (is_string($targetVal) && trim($targetVal) !== '') {
                    $sanitized = $this->sanitizeRedirectUrl($targetVal, $request);
                    if ($sanitized === '/' && trim($targetVal) !== '/') {
                        abort(400, 'URL tujuan pengalihan tidak diizinkan.');
                    }
                }
            }
        }

        $response = $next($request);

        // Mitigasi Open Redirect (CWE-601) pada seluruh respons pengalihan (redirect)
        if ($response->isRedirection()) {
            $location = $response->headers->get('Location');
            if ($location) {
                $safeLocation = $this->sanitizeRedirectUrl($location, $request);
                if ($safeLocation !== $location) {
                    $response->headers->set('Location', $safeLocation);
                }
            }
        }

        // HTTP Strict Transport Security (HSTS)
        // Wajibkan browser agar selalu mengakses situs dengan HTTPS selama 1 tahun (31536000 detik) termasuk sub-domain
        $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');

        // Header keamanan tambahan standar OWASP & Acunetix
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-XSS-Protection', '0');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Content Security Policy (CSP) untuk mitigasi XSS & data injection kompatibel penuh dengan Tailwind Play CDN
        $csp = "default-src 'self'; " .
               "upgrade-insecure-requests; " .
               "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.tailwindcss.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://challenges.cloudflare.com; " .
               "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; " .
               "style-src-attr 'unsafe-inline'; " .
               "font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net data:; " .
               "img-src 'self' data: blob: https:; " .
               "connect-src 'self' https://cdn.tailwindcss.com https://nominatim.openstreetmap.org https://*.openstreetmap.org https://challenges.cloudflare.com; " .
               "frame-src 'self' https://www.google.com https://challenges.cloudflare.com https://www.youtube.com https://www.youtube-nocookie.com; " .
               "frame-ancestors 'self'; " .
               "object-src 'none'; " .
               "base-uri 'self';";
        $response->headers->set('Content-Security-Policy', $csp);

        // Permissions-Policy untuk mengontrol akses fitur sensitif browser
        $permissionsPolicy = "camera=(self), geolocation=(self), microphone=(), payment=(), usb=(), magnetometer=(), accelerometer=(), gyroscope=()";
        $response->headers->set('Permissions-Policy', $permissionsPolicy);

        // Pastikan seluruh session & response cookie memiliki flag HttpOnly (mencegah pencurian cookie via XSS/JavaScript)
        // dan flag Secure saat diakses via HTTPS atau di environment production
        $isSecure = $request->isSecure()
            || app()->environment('production')
            || (bool) config('session.secure')
            || (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

        foreach ($response->headers->getCookies() as $cookie) {
            $updatedCookie = $cookie->withHttpOnly(true);
            if ($isSecure) {
                $updatedCookie = $updatedCookie->withSecure(true);
            }
            $response->headers->setCookie($updatedCookie);
        }

        return $response;
    }

    /**
     * Sanitasi dan validasi URL pengalihan (redirect) untuk mencegah Open Redirect (CWE-601).
     * Memastikan redirect hanya diarahkan ke host lokal / domain terpercaya.
     */
    protected function sanitizeRedirectUrl(string $url, Request $request): string
    {
        // Hilangkan spasi di ujung, karakter kontrol CRLF, dan null bytes
        $url = trim(str_replace(["\r", "\n", "\0"], '', $url));

        if ($url === '') {
            return '/';
        }

        // Cegah skema relatif seperti //evil.com, /\evil.com, \evil.com, \\evil.com
        if (str_starts_with($url, '\\') || preg_match('#^[/\\\\]{2,}#', $url) || str_starts_with($url, '/\\') || str_starts_with($url, '\\/')) {
            return '/';
        }

        // Cegah skema berbahaya selain HTTP/HTTPS (seperti javascript:, data:, vbscript:)
        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $url) && !preg_match('#^https?://#i', $url)) {
            return '/';
        }

        // Jika path relatif internal yang aman (misal: /dashboard atau /login)
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return $url;
        }

        // Jika berupa absolute URL (misal: http://... atau https://...)
        $parsed = parse_url($url);
        if ($parsed === false || empty($parsed['host'])) {
            return '/';
        }

        $appHost = parse_url(config('app.url'), PHP_URL_HOST) ?: $request->getHost();
        $targetHost = strtolower($parsed['host']);
        $currentHost = strtolower($request->getHost());

        // Jika host tujuan sama dengan host aplikasi atau host request saat ini, izinkan
        if ($targetHost === strtolower($appHost) || $targetHost === $currentHost) {
            return $url;
        }

        // Whitelist domain resmi Pemkab Bogor
        $trustedDomains = [
            'bogorkab.go.id',
            '*.bogorkab.go.id',
        ];

        foreach ($trustedDomains as $trusted) {
            if ($trusted === $targetHost) {
                return $url;
            }
            if (str_starts_with($trusted, '*.') && str_ends_with($targetHost, substr($trusted, 1))) {
                return $url;
            }
        }

        // Jika diarahkan ke host eksternal yang tidak dikenal, netralkan ke landing page
        return '/';
    }
}
