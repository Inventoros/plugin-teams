<?php

/**
 * Microsoft Teams: Inventoros notifications in Teams channels, through Teams
 * Workflows webhooks and Adaptive Cards.
 *
 * Inventoros requires this file once per PHP process and calls the closure it
 * returns once per application (route:cache and the test suite boot more than
 * one). Everything the plugin registers happens in TeamsPlugin::register().
 */

use Inventoros\Plugins\Teams\TeamsPlugin;

require_once __DIR__.'/bootstrap.php';

return static function (string $slug, array $manifest): void {
    (new TeamsPlugin($slug, $manifest, __DIR__))->register();
};
