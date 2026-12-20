<?php

namespace App\Media;

use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\PathGenerator;

class CatalogPathGenerator implements PathGenerator
{
    public const DIRECTORY_PROPERTY = 'catalog_storage_directory';

    public function getPath(Media $media): string
    {
        $directory = $media->getCustomProperty(self::DIRECTORY_PROPERTY);
        if ($directory !== null) {
            if (! is_string($directory) || ! preg_match('~^[1-9][0-9]*/[1-9][0-9]*$~D', $directory)) {
                throw new \LogicException('Kayıtlı medya klasörü geçersiz.');
            }

            return $directory.'/';
        }
        if ((int) $media->model_id < 1 || (int) $media->getKey() < 1) {
            throw new \LogicException('Medya yolu için geçerli kayıt kimlikleri gereklidir.');
        }

        return (int) $media->model_id.'/'.(int) $media->getKey().'/';
    }

    public function getPathForConversions(Media $media): string
    {
        return $this->getPath($media).'conversions/';
    }

    public function getPathForResponsiveImages(Media $media): string
    {
        return $this->getPath($media).'responsive-images/';
    }
}
