<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CompressedAssetController extends Controller
{
    protected const CONTENT_TYPES = [
        'css' => 'text/css; charset=utf-8',
        'js' => 'application/javascript; charset=utf-8',
        'map' => 'application/json; charset=utf-8',
    ];

    public function __invoke(Request $request, string $type, string $path): BinaryFileResponse
    {
        $filePath = storage_path('filament-assets' . DIRECTORY_SEPARATOR . $type . DIRECTORY_SEPARATOR . 'filament' . DIRECTORY_SEPARATOR . $path);

        $realFilePath = realpath($filePath);

        abort_if(
            ($realFilePath === false) ||
                (! str_starts_with($realFilePath, realpath(storage_path('filament-assets')) . DIRECTORY_SEPARATOR)),
            404,
        );

        $encoding = null;
        $acceptedEncodings = array_map(trim(...), explode(',', strtolower($request->header('Accept-Encoding', ''))));

        foreach (['br', 'gzip'] as $candidateEncoding) {
            $isAccepted = collect($acceptedEncodings)
                ->contains(fn (string $accepted): bool => str_starts_with($accepted, $candidateEncoding));

            if ($isAccepted && file_exists("{$realFilePath}.{$candidateEncoding[0]}" . ($candidateEncoding === 'gzip' ? 'z' : 'r'))) {
                $encoding = $candidateEncoding;

                break;
            }
        }

        $servedPath = match ($encoding) {
            'br' => "{$realFilePath}.br",
            'gzip' => "{$realFilePath}.gz",
            default => $realFilePath,
        };

        $extension = pathinfo($realFilePath, PATHINFO_EXTENSION);

        $response = new BinaryFileResponse($servedPath, 200, [
            'Content-Type' => static::CONTENT_TYPES[$extension] ?? 'application/octet-stream',
            'Vary' => 'Accept-Encoding',
        ]);

        if ($encoding !== null) {
            $response->headers->set('Content-Encoding', $encoding);
        }

        return $response;
    }
}
