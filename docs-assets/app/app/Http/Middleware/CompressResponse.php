<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CompressResponse
{
    protected const COMPRESSIBLE_CONTENT_TYPES = [
        'text/html',
        'text/css',
        'text/plain',
        'application/javascript',
        'application/json',
        'image/svg+xml',
    ];

    protected const MINIMUM_BYTES = 1024;

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $this->shouldCompress($request, $response)) {
            return $response;
        }

        $response->setContent(gzencode($response->getContent(), 6));
        $response->headers->set('Content-Encoding', 'gzip');
        $response->headers->set('Content-Length', (string) strlen($response->getContent()));

        $vary = $response->headers->get('Vary', '');

        if (! str_contains(strtolower($vary), 'accept-encoding')) {
            $response->headers->set('Vary', trim($vary . ($vary ? ', ' : '') . 'Accept-Encoding', ', '));
        }

        return $response;
    }

    protected function shouldCompress(Request $request, Response $response): bool
    {
        if (! str_contains(strtolower($request->header('Accept-Encoding', '')), 'gzip')) {
            return false;
        }

        if (($response instanceof BinaryFileResponse) || ($response instanceof StreamedResponse)) {
            return false;
        }

        if ($response->headers->has('Content-Encoding')) {
            return false;
        }

        if ($response->getStatusCode() !== 200) {
            return false;
        }

        $contentType = strtolower(explode(';', $response->headers->get('Content-Type', ''))[0]);

        if (! in_array(trim($contentType), static::COMPRESSIBLE_CONTENT_TYPES, strict: true)) {
            return false;
        }

        $content = $response->getContent();

        return is_string($content) && (strlen($content) >= static::MINIMUM_BYTES);
    }
}
