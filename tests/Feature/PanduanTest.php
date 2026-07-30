<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanduanTest extends TestCase
{
    use RefreshDatabase;

    public function test_panduan_pdf_dapat_dibuka_publik(): void
    {
        $response = $this->get('/panduan');

        $response->assertSuccessful();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
    }
}
