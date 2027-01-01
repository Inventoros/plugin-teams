<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Teams;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Inventoros\Plugins\Teams\Notify\DeliveryResult;
use Throwable;

/**
 * The one HTTP call the plugin makes: POST an Adaptive Card message to a
 * Teams Workflows webhook. Through Laravel's Http client, so tests fake it
 * with Http::fake(); no test talks to Microsoft.
 *
 * Webhook URLs carry a signature and are never logged or put into error
 * messages: an error carries the HTTP status and Power Automate's error code
 * only. Redirects are not followed, so an accepted host can never bounce the
 * request somewhere else.
 *
 * Classification:
 *  - 2xx (Power Automate answers 202)  sent
 *  - 408, 429, 5xx, connection errors  retry, honouring Retry-After
 *  - 400, 401, 403, 404, anything else permanent: an invalid card, a wrong
 *                                      or rotated signature, a flow that was
 *                                      turned off or deleted
 */
final class TeamsApi
{
    private const TIMEOUT = 10;

    /** Teams refuses messages over about 28 KB; stay clear of it. */
    public const MAX_BYTES = 27000;

    /**
     * @param  array<string, mixed>  $message
     */
    public function postWorkflow(string $url, array $message): DeliveryResult
    {
        if (! WorkflowUrl::isValid($url)) {
            return DeliveryResult::permanent(null, 'invalid_workflow_url');
        }

        try {
            $body = json_encode($message, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } catch (Throwable) {
            return DeliveryResult::permanent(null, 'invalid_payload');
        }

        if (strlen($body) > self::MAX_BYTES) {
            return DeliveryResult::permanent(null, 'payload_too_large');
        }

        try {
            $response = Http::timeout(self::TIMEOUT)
                ->withoutRedirecting()
                ->acceptJson()
                ->withBody($body, 'application/json')
                ->post($url);
        } catch (ConnectionException) {
            return DeliveryResult::retry(null, 'connection_failed');
        }

        if ($response->successful()) {
            return DeliveryResult::ok($response->status());
        }

        return $this->classify($response);
    }

    private function classify(Response $response): DeliveryResult
    {
        $status = $response->status();
        $error = $this->errorCode($response);

        if ($status === 429 || $status === 408 || $status >= 500) {
            return DeliveryResult::retry($status, $error, $this->retryAfter($response));
        }

        return DeliveryResult::permanent($status, $error);
    }

    /**
     * Power Automate answers errors as {"error": {"code": "...", "message": "..."}}.
     * Only the code is kept: messages can echo parts of the request.
     */
    private function errorCode(Response $response): string
    {
        $status = $response->status();
        $code = $response->json('error.code');

        if (is_string($code) && preg_match('/^[A-Za-z0-9_.-]{1,80}$/', $code) === 1) {
            return $code;
        }

        return match (true) {
            $status === 429 => 'throttled',
            $status === 404 => 'workflow_not_found',
            $status === 401, $status === 403 => 'unauthorized',
            $status === 400 => 'bad_request',
            $status >= 300 && $status < 400 => 'redirected',
            default => 'http_'.$status,
        };
    }

    /**
     * Retry-After in seconds, or as an HTTP date.
     */
    private function retryAfter(Response $response): ?int
    {
        $header = trim((string) $response->header('Retry-After'));

        if ($header === '') {
            return null;
        }

        if (is_numeric($header)) {
            return max(1, (int) ceil((float) $header));
        }

        try {
            $at = CarbonImmutable::createFromFormat('D, d M Y H:i:s \G\M\T', $header, 'UTC');
        } catch (Throwable) {
            return null;
        }

        return $at === null ? null : max(1, (int) ceil(CarbonImmutable::now()->diffInSeconds($at, false)));
    }
}
