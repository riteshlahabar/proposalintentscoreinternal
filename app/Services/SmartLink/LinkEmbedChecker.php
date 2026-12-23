<?php

namespace App\Services\SmartLink;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Tells whether a website allows itself to be shown inside our page. Any doubt means
 * "no", so a client gets the "Open in browser" button instead of an empty box.
 */
class LinkEmbedChecker
{
    private const MAX_REDIRECTS = 3;

    public function isEmbeddable(string $url): bool
    {
        try {
            for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
                if (! $this->isPublicHttps($url)) {
                    return false;
                }

                // Streamed so only the headers are read. Redirects are followed by hand
                // so every address is checked before this server calls it.
                $response = Http::timeout(6)->connectTimeout(4)
                    ->withOptions(['allow_redirects' => false, 'stream' => true])
                    ->get($url);

                if (! $response->redirect()) {
                    return $response->successful() && $this->headersAllowFraming($response);
                }

                $url = $this->absolute($response->header('Location'), $url);
            }
        } catch (Throwable) {
            return false;
        }

        return false;
    }

    /** Stops the server being pointed at its own network. */
    private function isPublicHttps(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);

        if (parse_url($url, PHP_URL_SCHEME) !== 'https' || ! $host) {
            return false;
        }

        $addresses = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);

        foreach ($addresses as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }

        return $addresses !== [];
    }

    private function headersAllowFraming(Response $response): bool
    {
        // Browsers ignore X-Frame-Options when frame-ancestors is present.
        if (preg_match('/frame-ancestors([^;,]*)/i', $response->header('Content-Security-Policy'), $match)) {
            $sources = preg_split('/\s+/', strtolower(trim($match[1])));

            return (bool) array_intersect(['*', 'https:', 'https://*'], $sources);
        }

        return $response->header('X-Frame-Options') === '';
    }

    private function absolute(string $location, string $base): string
    {
        if (str_starts_with($location, '//')) {
            return 'https:'.$location;
        }

        return str_starts_with($location, '/')
            ? 'https://'.parse_url($base, PHP_URL_HOST).$location
            : $location;
    }
}
