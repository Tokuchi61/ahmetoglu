<?php

namespace App\Media;

use Illuminate\Support\Collection;
use Spatie\MediaLibrary\ResponsiveImages\WidthCalculator\FileSizeOptimizedWidthCalculator;

final class ProductImageWidths extends FileSizeOptimizedWidthCalculator
{
    /** @return Collection<int,int> */
    public function calculateWidths(int $fileSize, int $width, int $height): Collection
    {
        return collect([min(640, $width), min(1200, $width)])->unique()->values();
    }
}
