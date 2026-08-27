<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class PrecompressFilamentAssets extends Command
{
    protected $signature = 'assets:precompress';

    protected $description = 'Move the published Filament CSS / JS assets into storage and write gzip + brotli siblings, so the asset route can serve precompressed responses.';

    public function handle(): int
    {
        $targetBasePath = storage_path('filament-assets');

        foreach (['css/filament', 'js/filament'] as $publicDirectory) {
            $sourcePath = public_path($publicDirectory);

            if (! File::isDirectory($sourcePath)) {
                continue;
            }

            $targetPath = $targetBasePath . DIRECTORY_SEPARATOR . $publicDirectory;

            File::ensureDirectoryExists($targetPath);
            File::copyDirectory($sourcePath, $targetPath);

            // The published copies must be removed so requests fall through to
            // the asset route instead of being served raw by the web server.
            File::deleteDirectory($sourcePath);
        }

        $compressedCount = 0;

        foreach (File::allFiles($targetBasePath) as $file) {
            $path = $file->getPathname();

            if (in_array($file->getExtension(), ['gz', 'br'], strict: true)) {
                continue;
            }

            file_put_contents($path . '.gz', gzencode(file_get_contents($path), 9));

            $brotliExitCode = null;
            exec('brotli --force --best --keep ' . escapeshellarg($path) . ' 2>/dev/null', result_code: $brotliExitCode);

            if ($brotliExitCode !== 0) {
                $this->warn("Brotli compression failed for [{$path}], only gzip is available for it.");
            }

            $compressedCount++;
        }

        $this->info("Precompressed {$compressedCount} assets into [{$targetBasePath}].");

        return self::SUCCESS;
    }
}
