<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Teams;

/**
 * Text for Adaptive Card TextBlocks and FactSets.
 *
 * Teams renders a Markdown subset in card text (bold, italic, links, lists,
 * headings). Product names, notes and customer names come from users, so
 * every user-entered string goes through escape(): each Markdown control
 * character is backslash-escaped, and a line that would start a list or a
 * heading is escaped too. A product called "**[Pay here](https://x)**" is
 * shown exactly as typed, never as a link. Control characters are removed.
 *
 * Mentions (<at>...</at>) only resolve when the card declares them in
 * msteams.entities, which this plugin never does, and "<" is escaped as well,
 * so user text cannot mention anyone.
 */
final class CardText
{
    private const SPECIAL = ['\\', '`', '*', '_', '{', '}', '[', ']', '(', ')', '#', '+', '!', '|', '<', '>', '~'];

    public static function escape(string $text): string
    {
        $text = self::clean($text);

        $escaped = '';
        $length = mb_strlen($text);
        for ($i = 0; $i < $length; $i++) {
            $char = mb_substr($text, $i, 1);
            $escaped .= in_array($char, self::SPECIAL, true) ? '\\'.$char : $char;
        }

        // A line starting "- " or "1. " would become a list ("#", "+" and ">"
        // are escaped above already).
        $escaped = (string) preg_replace('/^(\s*)-/m', '$1\\\\-', $escaped);

        return (string) preg_replace('/^(\s*)(\d+)\./m', '$1$2\\\\.', $escaped);
    }

    /**
     * Remove control characters (except newlines and tabs) and normalise line
     * endings.
     */
    public static function clean(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        return (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text);
    }

    public static function truncate(string $text, int $limit): string
    {
        return mb_strlen($text) <= $limit ? $text : mb_substr($text, 0, $limit - 3).'...';
    }

    /**
     * A URL safe for Action.OpenUrl: http(s) only, no spaces or quotes.
     */
    public static function url(?string $url): ?string
    {
        if ($url === null || preg_match('#^https?://#i', $url) !== 1 || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        return str_replace([' ', '"', '<', '>'], ['%20', '%22', '%3C', '%3E'], $url);
    }
}
