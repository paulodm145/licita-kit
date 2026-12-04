<?php

namespace App\Modules\Pdf\Data;

final readonly class PageInfo
{
    public function __construct(
        public int $number,
        public int $charCount,
        public int $imageCount,
        public float $imageAreaRatio,
        public bool $needsOcr,
        public bool $isBlank,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            number: (int) $data['number'],
            charCount: (int) $data['char_count'],
            imageCount: (int) $data['image_count'],
            imageAreaRatio: (float) $data['image_area_ratio'],
            needsOcr: (bool) $data['needs_ocr'],
            isBlank: (bool) $data['is_blank'],
        );
    }
}
