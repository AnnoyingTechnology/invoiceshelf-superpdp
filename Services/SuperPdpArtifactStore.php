<?php

namespace Modules\SuperPdp\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

class SuperPdpArtifactStore
{
    public function write(string $directory, string $filename, string $contents): string
    {
        if ($filename === '' || basename($filename) !== $filename) {
            throw new RuntimeException('SUPER PDP artifact filename must be a plain filename.');
        }

        File::ensureDirectoryExists($directory, 0750, true);

        $path = rtrim($directory, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$filename;
        $temporaryPath = $path.'.tmp-'.Str::lower(Str::random(12));

        try {
            if (File::put($temporaryPath, $contents) === false) {
                throw new RuntimeException('Could not write temporary SUPER PDP artifact: '.$temporaryPath);
            }

            @chmod($temporaryPath, 0640);

            if (! @rename($temporaryPath, $path)) {
                throw new RuntimeException('Could not publish SUPER PDP artifact: '.$path);
            }

            return $path;
        } finally {
            if (is_file($temporaryPath)) {
                @unlink($temporaryPath);
            }
        }
    }

    public function safeSegment(string $value, string $fallback = 'unnamed'): string
    {
        $segment = preg_replace('/[^A-Za-z0-9_.-]+/', '-', $value);
        $segment = trim((string) $segment, '.-');

        return $segment !== '' ? $segment : $fallback;
    }
}
