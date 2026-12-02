<?php

namespace App\Support\Images;

use GdImage;
use Illuminate\Http\UploadedFile;

class AvatarImageProcessor
{
    public const MAX_UPLOAD_KB = 2048;

    public const MAX_INPUT_DIMENSION = 4096;

    public const OUTPUT_SIZE = 256;

    public const OUTPUT_QUALITY = 85;

    private const ALLOWED_TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

    public function process(UploadedFile $file): string
    {
        $path = $file->getRealPath();

        if ($path === false || ! is_file($path)) {
            throw new InvalidImageException('Upload could not be read.');
        }

        $info = @getimagesize($path);

        if ($info === false || ! in_array($info[2], self::ALLOWED_TYPES, true)) {
            throw new InvalidImageException('File is not a supported image.');
        }

        [$width, $height] = $info;

        if ($width < 1 || $height < 1 || $width > self::MAX_INPUT_DIMENSION || $height > self::MAX_INPUT_DIMENSION) {
            throw new InvalidImageException('Image dimensions are out of range.');
        }

        $source = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
        };

        if (! $source instanceof GdImage) {
            throw new InvalidImageException('Image data is corrupt.');
        }

        return $this->encodeSquareJpeg($source, $width, $height);
    }

    private function encodeSquareJpeg(GdImage $source, int $width, int $height): string
    {
        $side = min($width, $height);
        $srcX = intdiv($width - $side, 2);
        $srcY = intdiv($height - $side, 2);

        $canvas = imagecreatetruecolor(self::OUTPUT_SIZE, self::OUTPUT_SIZE);

        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));

        imagecopyresampled(
            $canvas, $source,
            0, 0, $srcX, $srcY,
            self::OUTPUT_SIZE, self::OUTPUT_SIZE, $side, $side,
        );

        ob_start();
        $ok = imagejpeg($canvas, null, self::OUTPUT_QUALITY);
        $bytes = ob_get_clean();

        if (! $ok || $bytes === false || $bytes === '') {
            throw new InvalidImageException('Image could not be encoded.');
        }

        return $bytes;
    }
}
