<?php

namespace App\Modules\Categories\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Intervention\Image\Laravel\Facades\Image;
use RuntimeException;

class CategoryImageFitter
{
    public const SIZE = 800;

    public const BACKGROUND = '#ffffff';

    public function fit(string $binary): string
    {
        if (config('aale.category_image.remove_background')) {
            set_time_limit(180);
            $binary = $this->whitenBackground($binary);
        }

        $image = Image::decodeBinary($binary);
        $image->contain(self::SIZE, self::SIZE, self::BACKGROUND);

        return (string) $image->encodeUsingFileExtension('jpg', quality: 92);
    }

    private function whitenBackground(string $binary): string
    {
        $url = trim((string) config('aale.category_image.rembg_url'));
        if ($url !== '') {
            return $this->whitenViaHttp($binary, $url);
        }

        $script = base_path('scripts/category_white_bg.py');
        $python = (string) config('aale.category_image.python', 'python');
        $input = tempnam(sys_get_temp_dir(), 'cat-in-');
        $output = tempnam(sys_get_temp_dir(), 'cat-out-');

        if ($input === false || $output === false || ! is_file($script)) {
            throw new RuntimeException('Category image background removal is unavailable.');
        }

        try {
            File::put($input, $binary);

            $process = proc_open(
                [$python, $script, $input, $output],
                [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                $pipes,
                base_path(),
            );

            if (! is_resource($process)) {
                throw new RuntimeException('Category image background removal could not start.');
            }

            stream_get_contents($pipes[1]);
            $error = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $code = proc_close($process);
            $whitened = is_file($output) ? (string) file_get_contents($output) : '';

            if ($code !== 0 || $whitened === '') {
                throw new RuntimeException(trim($error) !== '' ? trim($error) : 'Category image background removal failed.');
            }

            return $whitened;
        } finally {
            @unlink($input);
            @unlink($output);
        }
    }

    private function whitenViaHttp(string $binary, string $url): string
    {
        $response = Http::timeout(180)
            ->withBody($binary, 'application/octet-stream')
            ->post($url);

        if (! $response->successful() || $response->body() === '') {
            throw new RuntimeException('Category image background removal failed.');
        }

        return $response->body();
    }
}
