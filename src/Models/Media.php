<?php

namespace Godrade\Trame\Models;

use Godrade\Trame\Trame;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Storage used by LocalDiskProvider only.
 *
 * @property int $id
 * @property string $disk
 * @property string $path
 * @property string $name
 * @property string $mime
 * @property int $size
 * @property int|null $width
 * @property int|null $height
 * @property array<int, array{path: string, width: int}>|null $variants Resized copies, same disk.
 */
class Media extends Model
{
    protected $table = 'trame_media';

    protected $fillable = ['disk', 'path', 'name', 'mime', 'size', 'width', 'height', 'variants'];

    protected static function booted(): void
    {
        static::deleted(function (Media $media): void {
            Storage::disk($media->disk)->delete([$media->path, ...array_column($media->variants ?? [], 'path')]);
            // Cached pages still point to the deleted file.
            app(Trame::class)->bumpCacheVersion();
        });
    }

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'variants' => 'array',
        ];
    }
}
