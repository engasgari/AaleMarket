<?php

namespace Tests\Unit;

use App\Modules\Categories\Services\CategoryImageFitter;
use Tests\TestCase;

class CategoryImageFitterTest extends TestCase
{
    public function test_wide_image_becomes_a_square_without_cropping(): void
    {
        $source = imagecreatetruecolor(400, 200);
        $red = imagecolorallocate($source, 220, 30, 40);
        imagefilledrectangle($source, 0, 0, 399, 199, $red);
        ob_start();
        imagepng($source);
        $binary = (string) ob_get_clean();
        imagedestroy($source);

        $fitted = (new CategoryImageFitter)->fit($binary);
        $image = imagecreatefromstring($fitted);

        $this->assertNotFalse($image);
        $this->assertSame(800, imagesx($image));
        $this->assertSame(800, imagesy($image));

        $center = imagecolorat($image, 400, 400);
        $this->assertGreaterThan(180, ($center >> 16) & 255);
        $this->assertLessThan(80, ($center >> 8) & 255);

        $top = imagecolorat($image, 400, 20);
        $this->assertGreaterThan(250, ($top >> 16) & 255);
        $this->assertGreaterThan(250, ($top >> 8) & 255);
        $this->assertGreaterThan(250, $top & 255);

        imagedestroy($image);
    }
}
