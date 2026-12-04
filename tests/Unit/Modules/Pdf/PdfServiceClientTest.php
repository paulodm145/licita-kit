<?php

namespace Tests\Unit\Modules\Pdf;

use App\Modules\Pdf\Exceptions\PdfServiceException;
use App\Modules\Pdf\PdfServiceClient;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PdfServiceClientTest extends TestCase
{
    public function test_maps_the_page_analysis(): void
    {
        Http::fake([
            '*/pages' => Http::response([
                'page_count' => 2,
                'pages' => [
                    ['number' => 1, 'char_count' => 900, 'image_count' => 0, 'image_area_ratio' => 0, 'needs_ocr' => false, 'is_blank' => false],
                    ['number' => 2, 'char_count' => 0, 'image_count' => 1, 'image_area_ratio' => 1, 'needs_ocr' => true, 'is_blank' => false],
                ],
                'ocr_pages' => [2],
            ]),
        ]);

        $analysis = app(PdfServiceClient::class)->analyzePages('tenants/1/editais/a.pdf');

        $this->assertSame(2, $analysis->pageCount);
        $this->assertTrue($analysis->pages[1]->needsOcr);
        $this->assertSame('mixed', $analysis->extractionMethod());

        Http::assertSent(fn ($request) => $request['path'] === 'tenants/1/editais/a.pdf');
    }

    public function test_reports_service_errors(): void
    {
        Http::fake(['*/pages' => Http::response(['detail' => 'PDF não encontrado.'], 404)]);

        $this->expectException(PdfServiceException::class);
        $this->expectExceptionMessage('PDF não encontrado.');

        app(PdfServiceClient::class)->analyzePages('tenants/1/missing.pdf');
    }
}
