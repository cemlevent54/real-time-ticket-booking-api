<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * RequestLogging Middleware
 * 
 * Logs all HTTP requests and responses in detail.
 * Used to see more detailed logs in the command line.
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

        // Log request information
        $this->logRequest($request);

        // Capture response
        $response = $next($request);

        // Log response information
        $this->logResponse($request, $response, $startTime);

        return $response;
    }

    /**
     * Log request information.
     */
    private function logRequest(Request $request): void
    {
        $method = $request->method();
        $url = $request->fullUrl();
        $ip = $request->ip();
        $userAgent = $request->userAgent();

        // Request body (hide passwords)
        $body = $request->all();
        if (isset($body['password'])) {
            $body['password'] = '***';
        }

        // Headers (hide Authorization token)
        $headers = $request->headers->all();
        if (isset($headers['authorization'])) {
            $headers['authorization'] = ['Bearer ***'];
        }

        Log::channel('stderr')->info("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
        Log::channel('stderr')->info("INCOMING REQUEST", [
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
     * Log response information.
     */
    private function logResponse(Request $request, Response $response, float $startTime): void
    {
        $duration = round((microtime(true) - $startTime) * 1000, 2); // milliseconds
        $statusCode = $response->getStatusCode();
        $method = $request->method();
        $url = $request->fullUrl();

        // Response body (truncate if too long)
        $content = $response->getContent();
        $responseData = json_decode($content, true);

        if (json_last_error() === JSON_ERROR_NONE) {
            // Hide token
            if (isset($responseData['data']['token'])) {
                $responseData['data']['token'] = substr($responseData['data']['token'], 0, 20) . '...';
            }
            $body = $responseData;
        } else {
            $body = strlen($content) > 200 ? substr($content, 0, 200) . '...' : $content;
        }

        // Get emoji and color based on status code
        $statusEmoji = $this->getStatusEmoji($statusCode);
        $statusColor = $this->getStatusColor($statusCode);

        Log::channel('stderr')->info("OUTGOING RESPONSE", [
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
     * Returns emoji based on status code.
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
     * Returns color based on status code (for console).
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

