<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * RequestLogging Middleware
 * 
 * Tüm HTTP isteklerini ve yanıtlarını detaylı şekilde loglar.
 * CMD'de daha detaylı loglar görmek için kullanılır.
 */
class RequestLogging
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $startTime = microtime(true);

        // Request bilgilerini logla
        $this->logRequest($request);

        // Response'u yakala
        $response = $next($request);

        // Response bilgilerini logla
        $this->logResponse($request, $response, $startTime);

        return $response;
    }

    /**
     * Request bilgilerini loglar.
     */
    private function logRequest(Request $request): void
    {
        $method = $request->method();
        $url = $request->fullUrl();
        $ip = $request->ip();
        $userAgent = $request->userAgent();

        // Request body (şifreleri gizle)
        $body = $request->all();
        if (isset($body['password'])) {
            $body['password'] = '***';
        }

        // Headers (Authorization token'ı gizle)
        $headers = $request->headers->all();
        if (isset($headers['authorization'])) {
            $headers['authorization'] = ['Bearer ***'];
        }

        Log::channel('stderr')->info("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
        Log::channel('stderr')->info("📥 INCOMING REQUEST", [
            'method' => $method,
            'url' => $url,
            'ip' => $ip,
            'user_agent' => $userAgent,
            'headers' => $headers,
            'body' => $body,
            'query_params' => $request->query(),
        ]);
    }

    /**
     * Response bilgilerini loglar.
     */
    private function logResponse(Request $request, Response $response, float $startTime): void
    {
        $duration = round((microtime(true) - $startTime) * 1000, 2); // milisaniye
        $statusCode = $response->getStatusCode();
        $method = $request->method();
        $url = $request->fullUrl();

        // Response body (uzunsa kısalt)
        $content = $response->getContent();
        $responseData = json_decode($content, true);

        if (json_last_error() === JSON_ERROR_NONE) {
            // Token'ı gizle
            if (isset($responseData['data']['token'])) {
                $responseData['data']['token'] = substr($responseData['data']['token'], 0, 20) . '...';
            }
            $body = $responseData;
        } else {
            $body = strlen($content) > 200 ? substr($content, 0, 200) . '...' : $content;
        }

        // Status code'a göre emoji ve renk
        $statusEmoji = $this->getStatusEmoji($statusCode);
        $statusColor = $this->getStatusColor($statusCode);

        Log::channel('stderr')->info("📤 OUTGOING RESPONSE", [
            'method' => $method,
            'url' => $url,
            'status' => $statusCode,
            'status_emoji' => $statusEmoji,
            'duration_ms' => $duration,
            'body' => $body,
        ]);

        Log::channel('stderr')->info("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
    }

    /**
     * Status code'a göre emoji döner.
     */
    private function getStatusEmoji(int $statusCode): string
    {
        return match (true) {
            $statusCode >= 200 && $statusCode < 300 => '✅',
            $statusCode >= 300 && $statusCode < 400 => '🔄',
            $statusCode >= 400 && $statusCode < 500 => '⚠️',
            $statusCode >= 500 => '❌',
            default => '❓',
        };
    }

    /**
     * Status code'a göre renk döner (console için).
     */
    private function getStatusColor(int $statusCode): string
    {
        return match (true) {
            $statusCode >= 200 && $statusCode < 300 => 'green',
            $statusCode >= 300 && $statusCode < 400 => 'yellow',
            $statusCode >= 400 && $statusCode < 500 => 'red',
            $statusCode >= 500 => 'red',
            default => 'white',
        };
    }
}

