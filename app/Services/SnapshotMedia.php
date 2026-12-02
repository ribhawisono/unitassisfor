<?php

namespace App\Services;

use App\Support\PublicMediaPath;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use JsonException;
use RuntimeException;

class SnapshotMedia
{
    private string $bundle;

    private string $publicRoot;

    public function __construct(string $snapshotPath)
    {
        $this->bundle = dirname($snapshotPath).DIRECTORY_SEPARATOR.'media';
        $this->publicRoot = Storage::disk('public')->path('');
    }

    public function export(array &$records): array
    {
        $referenced = [];
        array_walk_recursive($records, function (&$value) use (&$referenced) {
            $value = $this->scan($value, $referenced);
        });

        $previous = $this->bundleEntries();
        if ($referenced) {
            File::ensureDirectoryExists($this->bundle);
        }
        foreach ($referenced as $path => $source) {
            $this->copy($source, $this->bundle, $path);
        }

        foreach ($previous as $file) {
            $path = str_replace(DIRECTORY_SEPARATOR, '/', $file->getRelativePathname());
            if ($path !== '.gitkeep' && ! isset($referenced[$path]) && ! unlink($file->getPathname())) {
                throw new RuntimeException('Berkas media snapshot lama gagal dihapus.');
            }
        }

        $paths = array_keys($referenced);
        sort($paths, SORT_STRING);

        return $paths;
    }

    public function files(): array
    {
        $files = [];
        foreach ($this->bundleEntries() as $entry) {
            $path = str_replace(DIRECTORY_SEPARATOR, '/', $entry->getRelativePathname());
            if ($path === '.gitkeep') {
                continue;
            }

            $file = PublicMediaPath::within($this->bundle, $path);
            if (! $file || ! is_file($file) || ! is_readable($file)) {
                throw new RuntimeException('Berkas media snapshot konten tidak valid.');
            }
            $files[] = $path;
        }
        sort($files, SORT_STRING);

        return $files;
    }

    public function assertNoConflictingFiles(array $files): void
    {
        if ($files) {
            File::ensureDirectoryExists($this->publicRoot);
        }

        foreach ($files as $path) {
            [$source, $target] = $this->restorePaths($path);
            $hash = hash_file('sha256', $source);
            if ($hash === false || (file_exists($target) && ! $this->matchesHash($target, $hash))) {
                throw new RuntimeException('Media snapshot berbeda dari berkas yang sudah ada: '.$path);
            }
        }
    }

    public function restore(array $files): void
    {
        foreach ($files as $path) {
            [$source, $target] = $this->restorePaths($path);
            $hash = hash_file('sha256', $source);
            if ($hash === false) {
                throw new RuntimeException('Berkas media snapshot konten gagal dibaca.');
            }
            if ($this->matchesHash($target, $hash)) {
                continue;
            }

            File::ensureDirectoryExists(dirname($target));
            $temporary = tempnam(dirname($target), '.snapshot-');
            if ($temporary === false) {
                throw new RuntimeException('Berkas sementara media snapshot gagal dibuat.');
            }

            try {
                if (! copy($source, $temporary) || ! chmod($temporary, 0644) || ! $this->matchesHash($temporary, $hash)) {
                    throw new RuntimeException('Berkas media snapshot konten gagal disalin.');
                }

                // A hard link publishes the verified copy atomically and cannot replace an existing target.
                @link($temporary, $target);
                if (! $this->matchesHash($target, $hash)) {
                    throw new RuntimeException('Media snapshot gagal dipasang atau berbeda dari berkas yang sudah ada: '.$path);
                }
            } finally {
                unlink($temporary);
            }
        }
    }

    private function restorePaths(string $path): array
    {
        $source = PublicMediaPath::within($this->bundle, $path);
        $target = PublicMediaPath::within($this->publicRoot, $path);
        if ($source === null || ! is_file($source) || ! is_readable($source) || $target === null) {
            throw new RuntimeException('Jalur media snapshot konten tidak valid.');
        }

        return [$source, $target];
    }

    private function matchesHash(string $path, string $hash): bool
    {
        clearstatcache(true, $path);

        return ! is_link($path) && is_file($path) && hash_file('sha256', $path) === $hash;
    }

    private function bundleEntries(): array
    {
        if (is_link($this->bundle)) {
            throw new RuntimeException('Direktori media snapshot konten tidak valid.');
        }

        return is_dir($this->bundle) ? File::allFiles($this->bundle, true) : [];
    }

    private function scan(mixed $value, array &$files): mixed
    {
        if (is_array($value) || is_object($value)) {
            foreach ($value as &$item) {
                $item = $this->scan($item, $files);
            }

            return $value;
        }
        if (! is_string($value)) {
            return $value;
        }

        $trimmed = trim($value);
        if (str_starts_with($trimmed, '[') || str_starts_with($trimmed, '{')) {
            try {
                $json = json_decode($trimmed, flags: JSON_THROW_ON_ERROR);
                return json_encode($this->scan($json, $files), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                // Content can start with a bracket without being JSON.
            }
        }

        if (str_contains($value, '<')) {
            return preg_replace_callback('~(<[a-z][^>]*?\s+src\s*=\s*)(?:"([^"]*)"|\x27([^\x27]*)\x27|([^\s>]+))~i',
                function (array $match) use (&$files) {
                    $url = $match[2] ?: ($match[3] ?? '') ?: ($match[4] ?? '');
                    $decoded = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    $portable = $this->reference($decoded, $files, html: true);

                    return $portable === $decoded ? $match[0] : $match[1].'"'.e($portable).'"';
                }, $value);
        }

        return $this->reference($value, $files);
    }

    private function reference(string $value, array &$files, bool $html = false): string
    {
        $url = parse_url(trim($value));
        if ($url === false || (isset($url['scheme']) && ! in_array(strtolower($url['scheme']), ['http', 'https'], true))) {
            return $value;
        }
        $path = ltrim($url['path'] ?? '', '/');
        $storageUrl = str_starts_with($path, 'storage/');
        if (isset($url['host']) && ! $storageUrl) {
            return $value;
        }
        $relative = rawurldecode($storageUrl ? substr($path, strlen('storage/')) : $path);
        $source = PublicMediaPath::within($this->publicRoot, $relative);
        if (! $source || ! is_file($source) || ! is_readable($source)) {
            return $value;
        }
        $files[$relative] = $source;

        if ($html || isset($url['host'])) {
            return '/storage/'.implode('/', array_map('rawurlencode', explode('/', $relative)));
        }

        return $value;
    }

    private function copy(string $source, string $root, string $path): void
    {
        $target = PublicMediaPath::within($root, $path);
        if ($target === null) {
            throw new RuntimeException('Jalur tujuan media snapshot konten tidak valid.');
        }

        File::ensureDirectoryExists(dirname($target));
        $contents = File::get($source);
        $hash = hash('sha256', $contents);
        if (is_file($target) && hash_file('sha256', $target) === $hash) {
            return;
        }

        // Replace each file atomically so requests never read an incomplete copy.
        File::replace($target, $contents, 0644);
        if (! is_file($target) || hash_file('sha256', $target) !== $hash) {
            throw new RuntimeException('Berkas media snapshot konten gagal disalin.');
        }
    }
}
