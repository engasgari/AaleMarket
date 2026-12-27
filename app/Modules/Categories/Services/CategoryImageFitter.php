<?php

namespace App\Modules\Categories\Services;

use Intervention\Image\Laravel\Facades\Image;

class CategoryImageFitter
{
    public const SIZE = 800;

    public const BACKGROUND = '#ffffff';

    public function fit(string $binary): string
    {
        $image = Image::decodeBinary($binary);
        $image->contain(self::SIZE, self::SIZE, self::BACKGROUND);

        return (string) $image->encodeUsingFileExtension('jpg', quality: 92);
    }
}
