<?php

namespace App\Services\Jyotishi;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class JyotishiProxyService
{
    public function forward(string $method, string $upstreamPath, Request $request): SymfonyResponse
    {
        $baseUrl = rtrim((string) config('services.jyotishi.base_url', 'https://jyotishikaka.com/api/v1'), '/');
        $token = trim((string) config('services.jyotishi.token', ''));
        $timeout = max(5, (int) config('services.jyotishi.timeout', 60));

        if ($baseUrl === '') {
            return response()->json([
                'success' => false,
                'message' => 'Upstream astrology service is not configured.',
            ], 503);
        }

        $targetUrl = $baseUrl . '/' . ltrim($upstreamPath, '/');

        // Forward only safe, non-sensitive headers; never forward client Authorization blindly
        $headers = [
            'Accept' => 'application/json',
        ];
        if ($request->hasHeader('Accept-Language')) {
            $headers['Accept-Language'] = (string) $request->header('Accept-Language');
        }
        if ($request->hasHeader('X-Request-Id')) {
            $headers['X-Request-Id'] = (string) $request->header('X-Request-Id');
        }

        try {
            $client = Http::withHeaders($headers)
                ->timeout($timeout)
                ->connectTimeout(min(15, $timeout))
                ->withoutRedirecting();

            if ($token !== '') {
                $client = $client->withToken($token);
            }

            $upperMethod = strtoupper($method);
            if ($upperMethod === 'GET') {
                $upstreamResponse = $client->get($targetUrl, $request->query());
            } elseif ($upperMethod === 'POST') {
                $query = $request->query();
                if (!empty($query)) {
                    $targetUrl .= (str_contains($targetUrl, '?') ? '&' : '?') . http_build_query($query);
                }
                $jsonPayload = $request->isJson() ? $request->json()->all() : $request->post();
                $upstreamResponse = $client->asJson()->post($targetUrl, $jsonPayload);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Method not allowed.',
                ], 405);
            }
        } catch (ConnectionException $e) {
            $isTimeout = str_contains(strtolower($e->getMessage()), 'timed out')
                || str_contains(strtolower($e->getMessage()), 'timeout');

            return response()->json([
                'success' => false,
                'message' => $isTimeout
                    ? 'Upstream astrology service timed out. Please try again.'
                    : 'Unable to reach upstream astrology service.',
            ], $isTimeout ? 504 : 502);
        } catch (\Throwable) {
            return response()->json([
                'success' => false,
                'message' => 'Upstream astrology service returned an unexpected error.',
            ], 502);
        }

        $status = $upstreamResponse->status();

        // Never propagate 301/302 redirects to client
        if ($status >= 300 && $status < 400) {
            return response()->json([
                'success' => false,
                'message' => 'Upstream astrology service returned an invalid redirect.',
            ], 502);
        }

        $rawBody = $upstreamResponse->body();
        $decoded = json_decode($rawBody, true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return response()->json($decoded, $status);
        }

        $contentType = (string) ($upstreamResponse->header('Content-Type') ?: 'application/json');
        if (!str_contains(strtolower($contentType), 'json')) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid non-JSON response received from upstream astrology service.',
            ], 502);
        }

        return new Response($rawBody, $status, ['Content-Type' => $contentType]);
    }
}
