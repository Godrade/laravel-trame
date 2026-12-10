<?php

namespace Godrade\Trame\Media;

use Godrade\Trame\Models\Media;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

final class LocalDiskProvider implements MediaProvider
{
    /** @var array<int, MediaItem|null> Lookups of this request: a page often shows the same image twice. */
    private array $found = [];

    public function __construct(private readonly Repository $config) {}

    public function store(UploadedFile $file): MediaItem
    {
        $disk = (string) $this->config->get('trame.media.disk', 'public');
        $local = (string) $file->getRealPath();
        $mime = (string) $file->getMimeType();
        [$width, $height] = @getimagesize($local) ?: [null, null];
        $orientation = $this->orientation($local, $mime);

        // Browsers apply the EXIF orientation: orientations 5 to 8 display the photo rotated a quarter turn.
        if ($orientation >= 5) {
            [$width, $height] = [$height, $width];
        }

        $path = $file->store((string) $this->config->get('trame.media.directory', 'trame'), $disk);
        $variants = $this->variants($disk, $path, $local, $mime, $width, $height, $orientation);

        try {
            $media = Media::query()->create([
                'disk' => $disk,
                'path' => $path,
                'name' => mb_substr($file->getClientOriginalName(), 0, 255),
                'mime' => $mime,
                'size' => (int) $file->getSize(),
                'width' => $width,
                'height' => $height,
                'variants' => $variants,
            ]);
        } catch (\Throwable $e) {
            Storage::disk($disk)->delete([$path, ...array_column($variants ?? [], 'path')]);

            throw $e;
        }

        return $this->found[$media->id] = $this->toItem($media);
    }

    public function find(int|string $id): ?MediaItem
    {
        // A non-numeric id would be a type error on a bigint column (PostgreSQL).
        if (! is_int($id) && ! ctype_digit($id)) {
            return null;
        }

        $id = (int) $id;

        if (! array_key_exists($id, $this->found)) {
            $media = Media::query()->find($id);
            $this->found[$id] = $media ? $this->toItem($media) : null;
        }

        return $this->found[$id];
    }

    public function list(int $page = 1, int $perPage = 30, ?string $search = null): array
    {
        $paginator = Media::query()
            ->when(filled($search), fn ($query) => $query->whereRaw("lower(name) like ? escape '!'", [$this->likePattern((string) $search)]))
            ->latest('id')
            ->paginate($perPage, ['*'], 'page', max(1, $page));

        return [
            'data' => array_map(fn (Media $media) => $this->toItem($media), $paginator->items()),
            'total' => $paginator->total(),
        ];
    }

    public function delete(int|string $id): bool
    {
        if (! is_int($id) && ! ctype_digit($id)) {
            return false;
        }

        unset($this->found[(int) $id]);

        // The model's deleted event removes the files and bumps the render cache.
        return Media::query()->find((int) $id)?->delete() === true;
    }

    /** "!" is the escape character so that %, _ typed by the user stay literal on every database. */
    private function likePattern(string $search): string
    {
        return '%'.strtr(mb_strtolower(trim($search)), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
    }

    /**
     * Resized copies (jpeg, png, webp) narrower than the original, stored next to it.
     * Never throws: without GD or on a broken image the upload simply has no variants.
     *
     * @return array<int, array{path: string, width: int}>|null
     */
    private function variants(string $disk, string $path, string $local, string $mime, ?int $width, ?int $height, int $orientation): ?array
    {
        // GD decodes the whole image in memory: an out-of-memory error is fatal and cannot
        // be caught, so photos that would not fit are stored without resized copies.
        if (! $width || ! $height || $width * $height > (int) $this->config->get('trame.media.max_pixels', 24_000_000) || ! $this->fitsInMemory($width * $height * ($orientation > 2 ? 2 : 1))) {
            return null;
        }

        $create = match ($mime) {
            'image/jpeg' => 'imagecreatefromjpeg',
            'image/png' => 'imagecreatefrompng',
            'image/webp' => 'imagecreatefromwebp',
            default => null,
        };
        $widths = array_filter(array_map('intval', (array) $this->config->get('trame.media.widths', [480, 960, 1600])), fn (int $w) => $w > 0 && $w < (int) $width);

        if ($create === null || ! $width || $widths === [] || ! function_exists($create) || ! function_exists('imagescale') || ! function_exists('imagecreatefromstring')) {
            return null;
        }

        try {
            $storage = Storage::disk($disk);
            $source = @imagecreatefromstring((string) file_get_contents($local));

            if ($source === false) {
                return null;
            }

            // GD drops EXIF: bake the orientation in, or the copies would show sideways.
            $angle = [3 => 180, 4 => 180, 5 => -90, 6 => -90, 7 => 90, 8 => 90][$orientation] ?? 0;

            if ($angle !== 0) {
                $source = imagerotate($source, $angle, 0) ?: $source;
            }

            if (in_array($orientation, [2, 4, 5, 7], true)) {
                imageflip($source, IMG_FLIP_HORIZONTAL);
            }

            $variants = [];
            $info = pathinfo($path);

            foreach (array_unique($widths) as $target) {
                $copy = @imagescale($source, $target, -1, IMG_BICUBIC);

                if ($copy === false) {
                    continue;
                }

                if ($mime === 'image/png' || $mime === 'image/webp') {
                    imagealphablending($copy, false);
                    imagesavealpha($copy, true);
                }

                ob_start();
                $ok = match ($mime) {
                    'image/jpeg' => imagejpeg($copy, null, 82),
                    'image/png' => imagepng($copy),
                    default => imagewebp($copy, null, 82),
                };
                $data = (string) ob_get_clean();

                if ($ok && $data !== '') {
                    $variant = ($info['dirname'] !== '.' ? $info['dirname'].'/' : '').$info['filename'].'-'.$target.'w.'.($info['extension'] ?? 'img');
                    $storage->put($variant, $data);
                    $variants[] = ['path' => $variant, 'width' => $target];
                }
            }

            return $variants === [] ? null : $variants;
        } catch (\Throwable) {
            return null;
        }
    }

    /** EXIF orientation (1 to 8) of a JPEG, 1 when unknown. */
    private function orientation(string $local, string $mime): int
    {
        if ($mime !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return 1;
        }

        $orientation = (int) (@exif_read_data($local)['Orientation'] ?? 1);

        return $orientation >= 1 && $orientation <= 8 ? $orientation : 1;
    }

    /** GD needs about 5 bytes per decoded pixel (a rotated photo is held twice). */
    private function fitsInMemory(int $pixels): bool
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));

        return $limit <= 0 || memory_get_usage() + $pixels * 5 < $limit;
    }

    private function toItem(Media $media): MediaItem
    {
        $storage = Storage::disk($media->disk);
        $url = $storage->url($media->path);
        $srcset = null;

        if (! empty($media->variants) && $media->width) {
            $candidates = array_map(fn (array $v) => $storage->url($v['path']).' '.$v['width'].'w', $media->variants);
            $candidates[] = $url.' '.$media->width.'w';
            $srcset = implode(', ', $candidates);
        }

        return new MediaItem(
            id: $media->id,
            url: $url,
            name: $media->name,
            mime: $media->mime,
            width: $media->width,
            height: $media->height,
            srcset: $srcset,
        );
    }
}
