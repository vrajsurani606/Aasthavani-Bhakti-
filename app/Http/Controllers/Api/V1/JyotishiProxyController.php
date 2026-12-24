<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Jyotishi\JyotishiProxyService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class JyotishiProxyController extends Controller
{
    public function __construct(private readonly JyotishiProxyService $proxy)
    {
    }

    /**
     * POST /api/v1/astrology/panchang -> /astrology/panchang
     */
    public function panchang(Request $request): Response
    {
        return $this->proxy->forward('POST', '/astrology/panchang', $request);
    }

    /**
     * GET /api/v1/astrology/horoscope/daily -> /astrology/horoscope/daily
     */
    public function dailyHoroscope(Request $request): Response
    {
        return $this->proxy->forward('GET', '/astrology/horoscope/daily', $request);
    }

    /**
     * POST /api/v1/astrology/kundli -> /astrology/kundli
     */
    public function kundli(Request $request): Response
    {
        return $this->proxy->forward('POST', '/astrology/kundli', $request);
    }

    /**
     * GET /api/v1/astrologers -> /astrologers
     */
    public function astrologers(Request $request): Response
    {
        return $this->proxy->forward('GET', '/astrologers', $request);
    }

    /**
     * POST /api/v1/ai-astrology/ask -> /ai-astrology/ask
     */
    public function askAi(Request $request): Response
    {
        return $this->proxy->forward('POST', '/ai-astrology/ask', $request);
    }
}
