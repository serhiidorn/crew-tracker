<?php

declare(strict_types=1);

namespace App\Shifts\Infrastructure;

use App\Shared\Domain\RuleViolation;
use App\Shifts\Application\PhotoStorage;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** The picture is redrawn, so neither EXIF nor foreign content survives in the file. */
final readonly class GdPhotoStorage implements PhotoStorage
{
    private const int MAX_SIDE = 1600;
    private const int MAX_PIXELS = 40_000_000;

    public function __construct(#[Autowire('%kernel.project_dir%/var/photos')] private string $directory)
    {
    }

    public function store(string $photoId, string $sourcePath): void
    {
        $size = @getimagesize($sourcePath);
        if (false === $size || !\in_array($size[2], [\IMAGETYPE_JPEG, \IMAGETYPE_PNG], true) || $size[0] * $size[1] > self::MAX_PIXELS) {
            throw self::notAPhoto();
        }
        $image = @imagecreatefromstring((string) file_get_contents($sourcePath));
        if (false === $image) {
            throw self::notAPhoto();
        }

        $scale = min(1, self::MAX_SIDE / max($size[0], $size[1]));
        $resized = imagescale($image, max(1, (int) round($size[0] * $scale)), max(1, (int) round($size[1] * $scale)));
        if (!is_dir($this->directory) && !@mkdir($this->directory, 0o770, true) && !is_dir($this->directory)) {
            throw new \RuntimeException('Photo directory is missing');
        }
        if (false === $resized || !imagejpeg($resized, $this->path($photoId), 82)) {
            throw new \RuntimeException('Photo was not saved');
        }
    }

    public function path(string $photoId): string
    {
        return $this->directory.'/'.$photoId.'.jpg';
    }

    private static function notAPhoto(): RuleViolation
    {
        return new RuleViolation('not_a_photo', 'Потрібне фото у форматі JPEG або PNG');
    }
}
