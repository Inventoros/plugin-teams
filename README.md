# Microsoft Teams for Inventoros

<img src="assets/icon.svg" alt="" width="64" height="64" align="right">

Connect inventory notifications from Inventoros with Microsoft Teams. Send low-stock events, orders, approvals and stock adjustments to the channels your team uses for daily work.

Define rules for which events to send and where they should go. Give each channel the inventory updates relevant to its work.

An Inventoros Official plugin. Free and open source (AGPL-3.0-or-later).

![Teams channels](docs/screenshots/channels.png)

## Contents

- [Features](#features)
- [Screenshots](#screenshots)
- [Install](#install)
- [Set up Microsoft Teams](#set-up-microsoft-teams)
- [Permissions](#permissions)
- [Compatibility](#compatibility)
- [Not yet supported](#not-yet-supported)
- [FAQ](#faq)
- [Develop and test](#develop-and-test)
- [License](#license)

## Features

- **Teams Workflows webhooks**: each channel is a workflow with the "When a Teams webhook request is received" trigger, the replacement for the retired Office 365 connectors. Only Microsoft's workflow hosts are accepted; the URL is encrypted and never sent back to the browser.
- **Rules**: route each event type to a channel. Events: low stock (product, variant and per warehouse), out of stock, stock adjustments, orders created, approved, shipped and cancelled, purchase orders sent and received, approval requests and decisions, returns requested, shipments delivered, imports finished.
- **Filters**: warehouse, category, minimum quantity and minimum value (for example, only adjustments of 50 units or 500 in value).
- **Quiet hours** and **digests**: hold messages overnight, or batch them into an hourly or daily summary, in each rule's time zone.
- **Adaptive Cards** (schema 1.4): a coloured header, the key facts, the time in each reader's own time zone, and an **Open in Inventoros** button back to the record. Approval requests link to the request.
- **Reliable delivery**: queued, never slowing Inventoros down; retries with backoff and the `Retry-After` Power Automate sends with 429; a per-channel rate limit; a delivery log with a dead letter and resend.
- Test messages, channel health, and the 14 languages Inventoros ships.

## Screenshots

| Adding a channel | Rules |
|------------------|-------|
| ![Add channel](docs/screenshots/add-channel.png) | ![Rules](docs/screenshots/rules.png) |

| Editing a rule | Delivery log |
|----------------|--------------|
| ![Rule editor](docs/screenshots/edit-rule.png) | ![Delivery log](docs/screenshots/delivery-log.png) |

## Install

From the marketplace: **Plugins > Marketplace > Microsoft Teams > Install**, then **Activate**.

From a release: download `teams-X.Y.Z.zip` from the [releases](https://github.com/Inventoros/plugin-teams/releases), upload it in **Plugins**, then activate it.

Activation creates the plugin's tables (`plg_teams_*`). Two scheduled commands run from the Inventoros scheduler: `teams:flush` every minute (digests, quiet hours, retries) and `teams:prune` daily. Messages are sent by the queue worker; with the `sync` queue driver they are sent after the page response.

Deleting the plugin drops its tables and removes its permissions from roles. Inventoros data is never touched.

## Set up Microsoft Teams

The short version (the full guide is in [docs/SETUP.md](docs/SETUP.md)):

1. In Teams, open the channel, choose **More options (...) > Workflows** and pick **Send webhook alerts to a channel**. Finish the wizard and copy the URL it shows.
2. In Inventoros, open **Microsoft Teams > Add channel**, give it a name and paste the URL.
3. Click **Send test**. The card appears in the channel within a few seconds.
4. Open **Rules**, choose events, filters and timing.

## Permissions

| Permission | Allows |
|------------|--------|
| `teams.manage` (Manage Microsoft Teams) | Channels, rules, test messages, resending failed deliveries |
| `teams.view_log` (View the Microsoft Teams delivery log) | The delivery log, read only |

On Inventoros versions without plugin permissions, both fall back to **Edit Settings**.

## Compatibility

- Inventoros 2.0.0 or newer, PHP 8.4 or newer.
- Routes follow the plugin namespace from [Inventoros#254](https://github.com/Inventoros/Inventoros/pull/254): route names `plg.teams.*`, pages under `/p/teams`, writes under `/p/teams/actions`. They cannot collide with a core route on any version.
- Approval requests and decisions for purchase orders, stock adjustments and transfers, and finished imports, use the `approval_requested`, `approval_decided` and `import_finished` hooks added in [Inventoros#252](https://github.com/Inventoros/Inventoros/pull/252). On older cores the plugin installs and runs; those rules wait for the update and the pages say so. Sales order approvals and every other event work on all 2.0 cores.
- Menu labels are translated on cores that resolve `label_key` (Inventoros#254); older cores show the English label.
- Workflow URLs: `*.environment.api.powerplatform.com` (what Teams issues today) and `*.logic.azure.com` (Azure Logic Apps, and flows created before Microsoft's 2025 move). Government and sovereign clouds are not accepted yet.
- The [Notify layer](docs/NOTIFY.md) (rules, digests, quiet hours, delivery log, retries) is a copy of the one in the [Slack plugin](https://github.com/Inventoros/plugin-slack) 1.0.0, with its own namespace and tables.

## Not yet supported

- **Approve and reject from Teams.** Buttons that change data in Inventoros need a Bot Framework bot (an Azure bot registration, a messaging endpoint and Teams SSO to know who clicked). A Workflows webhook cannot tell Inventoros who pressed a button, so this version does not offer one; approval cards link to the request in Inventoros, where the user's own permissions apply. A bot-based version is planned.
- **Microsoft Graph.** Posting to a channel through Graph (`ChannelMessage.Send`) is a delegated permission: it needs a signed-in user, and Microsoft offers no application permission for ordinary channel posts (the app-only `Teamwork.Migrate.All` is for data migration only). The plugin therefore uses Workflows and does not ask for an app registration.
- **Office 365 connector webhooks** (`*.webhook.office.com`). Microsoft retired them; the form refuses those URLs and says to create a workflow instead.

## FAQ

**Will a Teams outage slow Inventoros down?** No. Hooks only queue work; nothing waits for Microsoft, and failed messages retry in the background.

**The same alert fired twice. Will Teams get it twice?** No. Each event has a dedupe key; a repeated hook or a retried job routes it once.

**What happens to messages during quiet hours?** They are held and sent when quiet hours end: one held message as itself, several as one digest.

**A channel shows "failed in a row".** Open the delivery log for the reason. `WorkflowNotFound` (404) means the workflow was deleted; `DirectApiAuthorizationRequired` or another 401/403 means the URL's signature changed or the workflow is off; `WorkflowRequestsThrottled` (429) retries on its own. Fix the channel, then **Resend** or **Resend all failed**.

**Who does the message come from?** From whoever the workflow posts as: the **Flow bot**, or the workflow owner if you chose **User** in the posting step.

**Can I post to a group chat instead of a channel?** Yes. Use a workflow that posts to a chat; the plugin only sees the URL.

## Develop and test

```bash
cd ui && npm ci && npm run build && cd ..
cp -r . /path/to/inventoros/plugins/teams
cd /path/to/inventoros && composer install
vendor/bin/phpunit -c plugins/teams/phpunit.xml        # also phpunit.mysql.xml, phpunit.pgsql.xml
```

Microsoft is never called in tests: HTTP is faked. Card snapshots live in `tests/Fixtures/snapshots`; refresh them with `TEAMS_UPDATE_SNAPSHOTS=1` after reviewing the change. Browser tests and screenshots: see `e2e/playwright.config.ts`. Conventions: [docs/CONVENTIONS.md](docs/CONVENTIONS.md). Contributions: [CONTRIBUTING.md](CONTRIBUTING.md). Security: [SECURITY.md](SECURITY.md).

## License

AGPL-3.0-or-later. See [LICENSE](LICENSE).
