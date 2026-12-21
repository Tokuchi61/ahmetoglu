<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Spatie\Image\Drivers\Gd\GdDriver;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

final class ResponsiveImageService
{
    /**
     * @param  list<int>  $widths
     * @return array{src: string, srcset: string, width: int, height: int}
     */
    public function make(string $source, string $fallback, array $widths, string $profile = 'natural'): array
    {
        $result = ['src' => $fallback, 'srcset' => '', 'width' => 0, 'height' => 0];
        if (! is_file($source) || ! is_readable($source)) {
            return $result;
        }
        $dimensions = @getimagesize($source);
        if (! $dimensions || ! in_array($dimensions[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return $result;
        }
        [$result['width'], $result['height']] = $dimensions;
        if (! function_exists('imagewebp') || $dimensions[0] * $dimensions[1] > 20000000) {
            return $result;
        }
        if ($profile !== 'natural') {
            return $this->profile($source, $widths, $profile, $result);
        }
        $image = null;
        try {
            $disk = Storage::disk('public');
            $fingerprint = hash_file('sha256', $source);
            $variants = [];
            $widths = array_unique(array_map(fn (int $width): int => min($width, $dimensions[0]), $widths));
            sort($widths);
            foreach ($widths as $width) {
                if ($width < 1) {
                    continue;
                }
                $path = 'images/optimized/'.$fingerprint.'-'.$width.'-v1.webp';
                if (! $disk->exists($path)) {
                    $image ??= match ($dimensions[2]) {
                        IMAGETYPE_JPEG => @imagecreatefromjpeg($source),
                        IMAGETYPE_PNG => @imagecreatefrompng($source),
                        IMAGETYPE_WEBP => @imagecreatefromwebp($source),
                    };
                    if (! $image) {
                        return $result;
                    }
                    $height = max(1, (int) round($dimensions[1] * $width / $dimensions[0]));
                    $resized = imagecreatetruecolor($width, $height);
                    imagealphablending($resized, false);
                    imagesavealpha($resized, true);
                    imagecopyresampled($resized, $image, 0, 0, 0, 0, $width, $height, $dimensions[0], $dimensions[1]);
                    ob_start();
                    try {
                        $encoded = imagewebp($resized, null, 78);
                        $contents = ob_get_contents();
                    } finally {
                        ob_end_clean();
                        unset($resized);
                    }
                    if (! $encoded || ! $contents) {
                        return $result;
                    }
                    $temporary = $path.'.'.bin2hex(random_bytes(8)).'.tmp';
                    try {
                        if (! $disk->put($temporary, $contents) || ! $disk->move($temporary, $path)) {
                            return $result;
                        }
                    } finally {
                        $disk->delete($temporary);
                    }
                }
                $variants[$width] = $disk->url($path);
            }
            if ($variants !== []) {
                $result['src'] = end($variants);
                $result['srcset'] = implode(', ', array_map(fn (int $width, string $url): string => $url.' '.$width.'w', array_keys($variants), array_values($variants)));
            }
        } catch (Throwable $exception) {
            report($exception);
        } finally {
            unset($image);
        }

        return $result;
    }

    /** @return array{src: string, srcset: string, width: int, height: int} */
    public function forMedia(Media $media, string $profile): array
    {
        $widths = match ($profile) {
            'product-card' => [180, 240, 360, 480],
            'product-preview' => [88, 176, 320],
            'product-gallery' => [640, 1000, 1400],
        };

        return $this->make($media->getPath(), $media->getUrl(), $widths, $profile);
    }

    public function prepareMedia(Media $media): void
    {
        if ($media->collection_name === 'gallery' && $media->disk === 'product_images') {
            foreach (['product-card', 'product-preview', 'product-gallery'] as $profile) {
                $this->forMedia($media, $profile);
            }
        } elseif ($media->collection_name === 'cover' && $media->disk === 'category_images') {
            $this->forMedia($media, 'product-card');
        }
    }

    /**
     * @param  list<int>  $widths
     * @param  array{src: string, srcset: string, width: int, height: int}  $fallback
     * @return array{src: string, srcset: string, width: int, height: int}
     */
    private function profile(string $source, array $widths, string $profile, array $fallback): array
    {
        [$ratio, $padding] = match ($profile) {
            'product-card' => [1.0, 0.0],
            'product-gallery', 'product-preview' => [null, 0.0],
            'logo' => [null, 0.0],
            default => throw new \InvalidArgumentException('Geçersiz görsel profili.'),
        };
        $widths = array_values(array_unique(array_filter($widths, fn (int $width): bool => $width > 0)));
        if ($widths === []) {
            return $fallback;
        }
        $memoryLimit = ini_parse_quantity(ini_get('memory_limit'));
        if ($memoryLimit > 0 && memory_get_usage(true) + $fallback['width'] * $fallback['height'] * 12 + 16777216 > $memoryLimit) {
            return $fallback;
        }
        try {
            $disk = Storage::disk('public');
            sort($widths);
            $fingerprint = hash('sha256', hash_file('sha256', $source).json_encode([$profile, $widths, $ratio, $padding], JSON_THROW_ON_ERROR).'v4');
            $manifest = 'images/optimized/'.$fingerprint.'-v2.json';
            if ($disk->exists($manifest)) {
                $cached = json_decode($disk->get($manifest), true);
                if (is_array($cached) && isset($cached['files'], $cached['width'], $cached['height']) && $cached['files'] !== [] && collect($cached['files'])->every(fn (string $path): bool => $disk->exists($path))) {
                    return $this->profileSources($cached['files'], $cached['width'], $cached['height']);
                }
            }
            $image = (new GdDriver)->loadFile($source)->image();
            $image = $this->trimTransparent($image);
            $sourceWidth = imagesx($image);
            $sourceHeight = imagesy($image);
            $ratio ??= $sourceWidth / $sourceHeight;
            $maximum = max(1, (int) floor(max($sourceWidth, $sourceHeight * $ratio) / (1 - 2 * $padding)));
            $widths = array_unique(array_map(fn (int $width): int => min($width, $maximum), $widths));
            sort($widths);
            $files = [];
            foreach ($widths as $width) {
                $height = max(1, (int) round($width / $ratio));
                $scale = min($width * (1 - 2 * $padding) / $sourceWidth, $height * (1 - 2 * $padding) / $sourceHeight, 1);
                $drawWidth = max(1, (int) floor($sourceWidth * $scale));
                $drawHeight = max(1, (int) floor($sourceHeight * $scale));
                $canvas = imagecreatetruecolor($width, $height);
                imagealphablending($canvas, false);
                imagesavealpha($canvas, true);
                imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
                imagecopyresampled($canvas, $image, (int) floor(($width - $drawWidth) / 2), (int) floor(($height - $drawHeight) / 2), 0, 0, $drawWidth, $drawHeight, $sourceWidth, $sourceHeight);
                $path = 'images/optimized/'.$fingerprint.'-'.$width.'-v2.webp';
                ob_start();
                try {
                    $encoded = imagewebp($canvas, null, 82);
                    $contents = ob_get_contents();
                } finally {
                    ob_end_clean();
                    unset($canvas);
                }
                if (! $encoded || ! $contents) {
                    return $fallback;
                }
                $temporary = $path.'.'.bin2hex(random_bytes(8)).'.tmp';
                try {
                    if (! $disk->put($temporary, $contents) || ! $disk->move($temporary, $path)) {
                        return $fallback;
                    }
                } finally {
                    $disk->delete($temporary);
                }
                $files[$width] = $path;
            }
            $largest = max($widths);
            $height = max(1, (int) round($largest / $ratio));
            $disk->put($manifest, json_encode(['files' => $files, 'width' => $largest, 'height' => $height], JSON_THROW_ON_ERROR));

            return $this->profileSources($files, $largest, $height);
        } catch (Throwable $exception) {
            report($exception);

            return $fallback;
        }
    }

    /**
     * @param  array<int, string>  $files
     * @return array{src: string, srcset: string, width: int, height: int}
     */
    private function profileSources(array $files, int $width, int $height): array
    {
        $disk = Storage::disk('public');

        return [
            'src' => $disk->url(end($files)),
            'srcset' => implode(', ', array_map(fn (int $size, string $path): string => $disk->url($path).' '.$size.'w', array_keys($files), array_values($files))),
            'width' => $width,
            'height' => $height,
        ];
    }

    private function trimTransparent(\GdImage $image): \GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $rowIsEmpty = function (int $y) use ($image, $width): bool {
            for ($x = 0; $x < $width; $x++) {
                if (imagecolorsforindex($image, imagecolorat($image, $x, $y))['alpha'] < 127) {
                    return false;
                }
            }

            return true;
        };
        $top = 0;
        while ($top < $height && $rowIsEmpty($top)) {
            $top++;
        }
        if ($top === $height) {
            return $image;
        }
        $bottom = $height - 1;
        while ($bottom > $top && $rowIsEmpty($bottom)) {
            $bottom--;
        }
        $columnIsEmpty = function (int $x) use ($image, $top, $bottom): bool {
            for ($y = $top; $y <= $bottom; $y++) {
                if (imagecolorsforindex($image, imagecolorat($image, $x, $y))['alpha'] < 127) {
                    return false;
                }
            }

            return true;
        };
        $left = 0;
        while ($left < $width - 1 && $columnIsEmpty($left)) {
            $left++;
        }
        $right = $width - 1;
        while ($right > $left && $columnIsEmpty($right)) {
            $right--;
        }
        if ($left === 0 && $top === 0 && $right === $width - 1 && $bottom === $height - 1) {
            return $image;
        }

        return imagecrop($image, ['x' => $left, 'y' => $top, 'width' => $right - $left + 1, 'height' => $bottom - $top + 1]) ?: $image;
    }
}
