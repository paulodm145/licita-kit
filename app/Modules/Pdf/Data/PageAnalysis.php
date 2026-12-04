<?php

namespace App\Modules\Pdf\Data;

final readonly class PageAnalysis
{
    /**
     * @param  PageInfo[]  $pages
     * @param  int[]  $ocrPages
     */
    public function __construct(
        public int $pageCount,
        public array $pages,
        public array $ocrPages,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            pageCount: (int) $data['page_count'],
            pages: array_map(PageInfo::fromArray(...), $data['pages']),
            ocrPages: array_map('intval', $data['ocr_pages']),
        );
    }

    public function needsOcr(): bool
    {
        return $this->ocrPages !== [];
    }

    /**
     * Texto, OCR ou os dois. Vai para documents.extraction_method.
     */
    public function extractionMethod(): string
    {
        return match (true) {
            $this->ocrPages === [] => 'text',
            count($this->ocrPages) === $this->pageCount => 'ocr',
            default => 'mixed',
        };
    }
}
