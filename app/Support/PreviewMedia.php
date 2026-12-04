<?php

namespace App\Support;

use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

final class PreviewMedia
{
    public static function url(mixed $value): ?string
    {
        if ($value instanceof TemporaryUploadedFile) {
            return $value->temporaryUrl();
        }

        if (! \is_string($value) || trim($value) === '') {
            return null;
        }

        $path = trim($value, '/');
        $segments = explode('/', $path);
        if (\in_array('..', $segments, true)) {
            return null;
        }

        $path = implode('/', array_map('rawurlencode', $segments));
        if (
            str_starts_with($path, 'assets/')
            || str_starts_with($path, 'uploads/')
            || str_starts_with($path, 'storage/')
        ) {
            return '/' . $path;
        }

        return '/storage/' . $path;
    }
}
