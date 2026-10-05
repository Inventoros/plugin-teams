# The Notify layer

The chat-agnostic half of this plugin: event catalog, rule matching, quiet hours, digests, routing, delivery with retries and rate limits, and the delivery log. This copy comes from the [Slack plugin](https://github.com/Inventoros/plugin-slack) 1.0.0 (its `docs/NOTIFY.md`), and is written to be **copied** into other notification plugins, the same way integration plugins vendor the integration kit: each copy has its own namespace and tables, so every plugin installs, upgrades and uninstalls on its own (see [CONVENTIONS.md, section 12](CONVENTIONS.md#12-the-integration-kit) for why a shared plugin or composer package is not used).

## Differences from the Slack copy

Carry fixes across in both directions; these are the only intended differences:

- `Channel` has no connection: a Teams channel is one Workflows URL (`kind` = `workflow`). `Channel::acceptsInteractions()` returns false, `MessageBuilder` reads it from the channel, and `Sender` eager-loads `channel` instead of `channel.connection`.
- `MessageBuilder` links the digest's "more" line to `plg.teams.log` (routes use the `plg.{slug}.*` namespace).
- No interactivity: no `connections` or `user_links` tables, interaction route, account page or approval buttons.
- Formatter: `Teams\AdaptiveCardFormatter` with `Teams\CardText` escaping; digests also stop at a byte budget, since Teams refuses messages over about 28 KB.
- Transport: `Teams\TeamsTransport` and `Teams\TeamsApi` (Workflows webhooks, no redirects, `Retry-After` in seconds or as a date); URL checks in `Teams\WorkflowUrl`.

## Contents

- [What is shared and what is not](#what-is-shared-and-what-is-not)
- [Flow](#flow)
- [Guarantees](#guarantees)
- [Copying it into another plugin](#copying-it-into-another-plugin)
- [Writing the platform half](#writing-the-platform-half)

## What is shared and what is not

| Copy as is (rename namespace and table prefix) | Write per platform |
|-------------------------------------------------|--------------------|
| `src/Notify/*`: `Event`, `EventCatalog`, `RuleSpec`, `QuietHours`, `RuleIndex`, `Router`, `Sender`, `Flusher`, `Backoff`, `ChannelLimiter`, `MessageBuilder`, `MessageContext`, `DeliveryResult`, and the `Formatter` and `Transport` interfaces | A `Formatter` (Slack: `BlockKitFormatter`; Teams: Adaptive Cards) |
| `src/Events/*`: `HookListeners`, `Intake`, `EventBuilder` (core hooks to events) | A `Transport` (Slack: webhooks and `chat.postMessage`; Teams: Workflows webhooks) |
| `src/Jobs/RouteEvent.php`, `src/Jobs/SendDelivery.php`, `src/Console/FlushCommand.php`, `src/Console/PruneCommand.php` | Credential and channel validation (allowed webhook hosts) |
| Models `Rule`, `RoutedEvent`, `Delivery`, and the `rules`, `events`, `deliveries` migrations | `Channel` and connection models for the platform's destinations |
| `lang/*/messages.php` keys `events`, `titles`, `summaries`, `fields`, `digest`, `imports` | Interactivity (Slack: signed requests, account links); Teams: later, through Bot Framework |
| The Rules and Delivery log pages (`ui/src/pages/Rules.vue`, `DeliveryLog.vue`) | The channels page |

`Channel` is the only model the shared code reads beyond its own: it needs `id`, `organization_id`, `is_active`, `rate_per_minute`, `connection` (nullable, with `acceptsInteractions()`), `recordSuccess()` and `recordFailure()`.

## Flow

```text
core hook (after commit)
  -> HookListeners: read a few attributes, no queries
  -> Intake::capture(): RuleIndex says no rule wants it? stop. Alert seen in the last 15 min? stop.
  -> RouteEvent job: EventBuilder loads the record in its organization, builds an Event
  -> Router: insertOrIgnore the event under (organization_id, dedupe_key); duplicate? stop.
             one Delivery per matching rule: pending, or held until the digest window / quiet hours end
  -> SendDelivery job -> Sender: claim (pending|retrying -> sending), rate limit, Formatter, Transport
             ok -> sent | transient -> retrying (Backoff, Retry-After) | permanent or exhausted -> dead
  -> teams:flush every minute: held -> one message or one digest; requeue stalled deliveries
```

## Guarantees

- **Never blocks core.** Hook callbacks only read loaded attributes and queue; they catch every exception. With the `sync` queue driver in a web request, jobs run after the response.
- **Once per event.** `(organization_id, dedupe_key)` is unique on events and `(rule_id, event_id)` on deliveries; a duplicate hook or a retried job inserts nothing.
- **Once per send.** The conditional `UPDATE ... WHERE status IN (pending, retrying)` claim means two workers never send the same delivery; a sent delivery is never sent again.
- **Tenant isolation.** Every query filters by `organization_id`; records are loaded without the signed-in user's scope (queue workers have none) but always inside the event's organization.
- **Honest log.** Each attempt, status code and error is recorded on the delivery. Errors carry the platform's error code, never tokens or URLs.

## Copying it into another plugin

1. Copy the files in the left column above into the new plugin, keeping the directory layout.
2. Rewrite the namespace `Inventoros\Plugins\Teams` to the new plugin's, the table prefix `plg_teams_` to its prefix, the cache and limiter prefix `plg:teams:` to `plg:{slug}:`, the translation namespace `teams::` to `{slug}::`, and the command names `teams:flush` / `teams:prune`.
3. Give the migrations new timestamps and the new prefix (file names must be globally unique in the core `migrations` table).
4. Bind the platform half in the plugin's registration class:

   ```php
   app()->bind(Formatter::class, AdaptiveCardFormatter::class);
   app()->bind(Transport::class, TeamsTransport::class);
   ```

5. Call `HookListeners::register()` and schedule the flush and prune commands, as `TeamsPlugin` does.
6. Copy the tests that cover the shared code (`tests/Unit/RuleSpecTest.php`, `RoutingTest`, `DeliveryTest`, `DigestAndQuietHoursTest`, `EventSourcesTest`) and point their HTTP fakes at the new platform.

Record the copied version in the README so later fixes can be carried across.

## Writing the platform half

- `Formatter::event()`, `digest()` and `test()` return the platform's message body. Escape every user-entered string for the platform's markup; keep deep links (`Event::$url`) as buttons.
- `Transport::send()` never throws for HTTP problems: return `DeliveryResult::ok()`, `retry($status, $error, $retryAfter)` for 429, 5xx and timeouts, or `permanent($status, $error)` for anything retrying cannot fix.
- Validate destination URLs against the platform's own hosts before saving them (SSRF).
