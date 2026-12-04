<?php

namespace App\Support;

use GdImage;
use RuntimeException;

/**
 * Decodes an uploaded image and writes a brand new JPEG from the raw pixels.
 *
 * Anything that is not pixel data (PHP code appended to the file, code hidden
 * in EXIF/comment segments, polyglot tricks, metadata with GPS info...) is
 * discarded, because only the decoded bitmap is ever written back to disk.
 */
class ImageSanitizer
{
    public function __construct(
        private readonly int $maxSize = 512,
        private readonly int $quality = 85,
    ) {}

    /**
     * @throws RuntimeException when the bytes are not a decodable image
     */
    public function toJpeg(string $bytes): string
    {
        $source = @imagecreatefromstring($bytes);

        if (! $source instanceof GdImage) {
            throw new RuntimeException('The file is not a valid image.');
        }

        [$width, $height] = $this->targetSize(imagesx($source), imagesy($source));

        // Flatten onto white so transparent PNG/WebP files don't turn black.
        $canvas = imagecreatetruecolor($width, $height);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));

        ob_start();
        imagejpeg($canvas, null, $this->quality);
        $jpeg = (string) ob_get_clean();

        imagedestroy($source);
        imagedestroy($canvas);

        return $jpeg;
    }

    /**
     * @return array{int, int}
     */
    private function targetSize(int $width, int $height): array
    {
        $scale = min(1, $this->maxSize / max($width, $height));

        return [max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale))];
    }
}
