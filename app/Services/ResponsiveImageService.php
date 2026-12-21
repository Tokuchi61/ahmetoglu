<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Throwable;

final class ResponsiveImageService
{
    /**
     * @param  list<int>  $widths
     * @return array{src: string, srcset: string, width: int, height: int}
     */
    public function make(string $source, string $fallback, array $widths): array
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
}
