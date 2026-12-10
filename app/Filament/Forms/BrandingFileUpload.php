<?php

namespace App\Filament\Forms;

use App\Support\MediaPath;
use Filament\Forms\Components\FileUpload;
use Illuminate\Support\Facades\Storage;

final class BrandingFileUpload
{
    public static function make(string $name): FileUpload
    {
        return FileUpload::make($name)
            ->visibility('public')
            ->imagePreviewHeight('120')
            ->panelLayout('integrated')
            ->openable()
            ->image()
            ->disk('public')
            ->getUploadedFileUsing(function (string $file): ?array {
                $disk = Storage::disk('public');
                if (! $disk->exists($file)) {
                    return null;
                }

                return [
                    'name' => basename($file),
                    'size' => $disk->size($file),
                    'type' => $disk->mimeType($file) ?: 'image/jpeg',
                    'url' => MediaPath::browserUrl($file) ?? $disk->url($file),
                ];
            });
    }
}
