<?php

namespace App\Data;

final readonly class SeoData
{
    public function __construct(
        public string $title,
        public string $description,
        public string $url,
        public string $robots,
        public string $socialTitle,
        public string $socialDescription,
        public string $image,
        public string $alt,
        public string $site,
        public string $titleSource,
        public string $descriptionSource,
        public string $imageSource
    ) {}
}
