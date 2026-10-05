<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Support;

/**
 * Queue a job without making the current web request wait for Microsoft Teams: with
 * a real queue it is simply dispatched; with the sync driver inside a web
 * request it runs after the response has been sent.
 */
final class Background
{
    public static function dispatch(object $job): void
    {
        if (config('queue.default') === 'sync' && ! app()->runningInConsole()) {
            dispatch($job)->afterResponse();

            return;
        }

        dispatch($job);
    }
}
