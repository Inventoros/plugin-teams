<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Teams;

/**
 * Teams Workflows webhook URLs: the address Power Automate gives the "When
 * a Teams webhook request is received" trigger.
 *
 * Only Microsoft's workflow hosts are accepted, over https on the default
 * port, so a saved channel can never point the server at an internal
 * address (SSRF):
 *
 *  - {environment}.environment.api.powerplatform.com  Power Automate, the
 *    address Teams issues today
 *  - {region}.logic.azure.com                          Azure Logic Apps, and
 *    Power Automate flows created before the 2025 move
 *
 * Office 365 connector URLs (*.webhook.office.com) are refused with their
 * own message: Microsoft retired those connectors.
 *
 * The `sig` query parameter is the trigger's shared access signature, so the
 * whole URL is a secret. It is stored encrypted and only ever shown masked.
 */
final class WorkflowUrl
{
    /** Host suffixes; at least one label must come before them. */
    public const HOST_SUFFIXES = ['.environment.api.powerplatform.com', '.logic.azure.com'];

    public const MAX_LENGTH = 2000;

    private const PATH = '#^(?:/powerautomate/automations/direct)?/workflows/[A-Za-z0-9-]{1,64}/triggers/[A-Za-z0-9_.-]{1,80}/paths/invoke/?$#';

    public static function isValid(?string $url): bool
    {
        if (! is_string($url) || $url === '' || strlen($url) > self::MAX_LENGTH || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $parts = parse_url($url);
        if ($parts === false) {
            return false;
        }

        $port = $parts['port'] ?? null;
        parse_str((string) ($parts['query'] ?? ''), $query);

        return strtolower((string) ($parts['scheme'] ?? '')) === 'https'
            && self::allowedHost((string) ($parts['host'] ?? ''))
            && ($port === null || $port === 443)
            && ! isset($parts['user'])
            && ! isset($parts['pass'])
            && ! isset($parts['fragment'])
            && preg_match(self::PATH, (string) ($parts['path'] ?? '')) === 1
            && is_string($query['sig'] ?? null)
            && $query['sig'] !== '';
    }

    /**
     * Whether the URL is a retired Office 365 connector ("Incoming Webhook")
     * address, so the form can say what to do instead.
     */
    public static function isRetiredConnector(?string $url): bool
    {
        if (! is_string($url)) {
            return false;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return $host === 'outlook.office.com'
            || $host === 'outlook.office365.com'
            || str_ends_with($host, '.webhook.office.com');
    }

    /**
     * For pages: the host and the start of the workflow id are shown, the
     * signature is not: "https://x.environment.api.powerplatform.com/.../workflows/1a2b3c.../...?sig=****wxyz".
     */
    public static function mask(?string $url): ?string
    {
        if (! is_string($url) || $url === '') {
            return null;
        }

        $parts = parse_url($url);
        $host = is_array($parts) ? (string) ($parts['host'] ?? '') : '';
        if ($host === '') {
            return '****';
        }

        $workflow = preg_match('#/workflows/([A-Za-z0-9-]+)#', (string) ($parts['path'] ?? ''), $m) === 1
            ? substr($m[1], 0, 6).'...'
            : '...';

        parse_str((string) ($parts['query'] ?? ''), $query);
        $sig = is_string($query['sig'] ?? null) && strlen($query['sig']) >= 12 ? substr($query['sig'], -4) : '';

        return 'https://'.$host.'/.../workflows/'.$workflow.'/...?sig=****'.$sig;
    }

    private static function allowedHost(string $host): bool
    {
        $host = strtolower($host);

        if ($host === '' || preg_match('/^[a-z0-9.-]+$/', $host) !== 1 || str_contains($host, '..')) {
            return false;
        }

        foreach (self::HOST_SUFFIXES as $suffix) {
            // The suffix starts with a dot, so "evil-logic.azure.com" never
            // matches, and the bare "logic.azure.com" is too short to.
            if (str_ends_with($host, $suffix) && strlen($host) > strlen($suffix)) {
                return true;
            }
        }

        return false;
    }
}
