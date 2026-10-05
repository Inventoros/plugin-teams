# Security policy

## Supported versions

The latest 1.x release of the Microsoft Teams plugin receives security fixes.

## Reporting a vulnerability

Please do not open a public issue. Email **security@inventoros.com** with a description, the steps to reproduce and the versions of the plugin and Inventoros you used. We acknowledge reports within three working days and tell you when a fix is released.

## What the plugin guards

- Workflow URLs carry the trigger's signature, so they are treated as secrets: encrypted at rest, hidden from model serialization and never sent to the browser (pages get a masked form without the signature). Errors in the delivery log carry the HTTP status and Power Automate's error code only, never the URL or Microsoft's error message.
- Workflow URLs are accepted only over https, on the default port, without credentials, on Microsoft's workflow hosts (`*.environment.api.powerplatform.com`, `*.logic.azure.com`) and the trigger `invoke` path with a signature. The check runs when a channel is saved and again before every send, and redirects are never followed, so a channel cannot point the server anywhere else (SSRF).
- The plugin receives nothing from Microsoft: it registers no inbound webhook routes, so there is no request to forge.
- Every page and write route checks `teams.manage` or `teams.view_log` on the server; every query is scoped to the user's organization, and a record of another organization is a 404.
- User-entered text is escaped for Teams Markdown before it goes into a card, so it cannot create links, mentions, formatting or fake `{{DATE()}}` functions. The only clickable link is Inventoros' own deep link.
- Cards carry no actions that change data. Approving and rejecting happen in Inventoros, where the user's own permissions apply.
- Hook callbacks never throw into the core request, and nothing waits for Microsoft inside a web request.
