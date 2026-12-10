<?php

namespace App\Http\Controllers;

use App\Services\Seo\SeoService;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function __construct(protected SeoService $seoService) {}

    public function sitemap(): Response
    {
        return response($this->seoService->generateSitemapXml(), 200, [
            'Content-Type' => 'application/xml; charset=utf-8',
            'Cache-Control' => 'public, max-age=1800',
        ]);
    }

    public function robots(): Response
    {
        return response($this->seoService->generateRobotsTxt(), 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }

    public function llms(): Response
    {
        return response($this->seoService->generateLlmsTxt(false), 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'X-Robots-Tag' => 'index, follow',
        ]);
    }

    public function llmsFull(): Response
    {
        return response($this->seoService->generateLlmsTxt(true), 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'X-Robots-Tag' => 'index, follow',
        ]);
    }
}
