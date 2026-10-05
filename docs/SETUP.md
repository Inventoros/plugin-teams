# Setting up Microsoft Teams

How to connect Inventoros to a Teams channel with a Teams workflow, choose what each channel receives, and fix a channel that stops receiving messages.

## Contents

- [How it works](#how-it-works)
- [Before you start](#before-you-start)
- [1. Create the workflow in Teams](#1-create-the-workflow-in-teams)
- [2. Add the channel in Inventoros](#2-add-the-channel-in-inventoros)
- [3. Send a test message](#3-send-a-test-message)
- [4. Add rules](#4-add-rules)
- [Building the workflow yourself](#building-the-workflow-yourself)
- [What Inventoros sends](#what-inventoros-sends)
- [Troubleshooting](#troubleshooting)
- [Moving from an Office 365 connector](#moving-from-an-office-365-connector)
- [Not yet supported](#not-yet-supported)

## How it works

Microsoft retired the Office 365 connectors ("Incoming Webhook") that used to post to Teams. Their replacement is a **Teams workflow** (Power Automate) that starts with the trigger **When a Teams webhook request is received** and posts the Adaptive Card it receives to a channel or chat.

Inventoros sends each notification as an HTTPS `POST` to the workflow's URL. The URL contains a signature (`sig=...`), so it is the only credential: Inventoros stores it encrypted, never shows it again, and only sends to Microsoft's workflow hosts. Nothing is sent from Teams back to Inventoros.

## Before you start

- You need permission to create workflows in your Microsoft 365 tenant. Some organizations restrict Power Automate; ask your Microsoft 365 administrator if **Workflows** is missing in Teams.
- In Inventoros you need the **Manage Microsoft Teams** permission (`teams.manage`).
- Inventoros must be able to reach `*.environment.api.powerplatform.com` (or `*.logic.azure.com`) over HTTPS. If your server sits behind a firewall that allows outbound hosts one by one, add those.
- The Inventoros scheduler and queue worker should be running, as for every Inventoros installation. `teams:flush` (every minute) sends digests and messages held by quiet hours.

## 1. Create the workflow in Teams

1. In Teams, go to the channel that should receive notifications.
2. Choose **More options (...)** next to the channel name, then **Workflows**.
3. Search for and choose the template **Send webhook alerts to a channel**.
4. Give the workflow a name (for example *Inventoros alerts*), check the connection to Microsoft Teams, and choose **Next**.
5. Check the **Team** and **Channel**, and choose **Add workflow**.
6. Teams shows the workflow URL. Copy it. It looks like:

   ```text
   https://default0a1b2c3d4e5f.ab.environment.api.powerplatform.com:443/powerautomate/automations/direct/workflows/0123.../triggers/manual/paths/invoke?api-version=1&sp=%2Ftriggers%2Fmanual%2Frun&sv=1.0&sig=...
   ```

   You can find it again later in the Workflows app: open the workflow, edit it, and expand the trigger **When a Teams webhook request is received**.

Do this once per channel. A workflow posts to one place, so two channels need two workflows (and two channels in Inventoros).

## 2. Add the channel in Inventoros

1. Open **Microsoft Teams** in the Inventoros menu.
2. Choose **Add channel**.
3. **Name**: how the channel appears in Inventoros, for example *Warehouse Ops > Alerts*.
4. **Workflow webhook URL**: paste the URL from step 1.
5. **Messages per minute**: the most Inventoros sends to this channel in a minute (default 20). Extra messages wait for the next free slot rather than being dropped.
6. Choose **Save**.

The page shows only a masked form of the URL from then on. To change it, edit the channel and paste a new URL; leave the field blank to keep the saved one.

## 3. Send a test message

Choose **Send test** on the channel. Within a few seconds a card titled **Inventoros is connected** appears in the Teams channel, and the delivery log shows the test as **Sent**. If it shows **Failed**, see [Troubleshooting](#troubleshooting).

## 4. Add rules

A channel receives nothing until a rule points at it.

1. Open the **Rules** tab and choose **Add rule**.
2. Choose the **channel** and the **events** (low stock, orders, approvals, stock adjustments and more).
3. Optional **filters**: warehouses, categories, a minimum quantity, a minimum value. A filter applies to events that carry that information; for example a minimum quantity filters stock adjustments, not orders.
4. **Send**: each event at once, an **hourly digest**, or a **daily digest** at an hour you choose.
5. Optional **quiet hours** (for example 22:00 to 07:00) in the rule's **time zone**. Events during quiet hours are held and sent when they end: one as itself, several as one digest.

Several rules may point at the same channel, and one event may match several rules: each rule gets its own message.

## Building the workflow yourself

The template is the quickest way. To build the same thing in Power Automate (for example to post to a group chat, or to add your own steps):

1. Create an instant cloud flow with the trigger **When a Teams webhook request is received**.
2. In the trigger, set **Who can trigger the flow?** to **Anyone**. Inventoros authenticates with the URL's signature; the other options require a Microsoft sign-in that Inventoros does not perform, and the request then fails with `401`.
3. Add **Apply to each** over the trigger body's `attachments`.
4. Inside it, add **Post card in a chat or channel**. Post as **Flow bot** (or **User**), choose where to post, and set **Adaptive Card** to the current item's `content`.
5. Save, then copy the URL from the trigger.

Notes:

- The Flow bot may be unable to post in **private channels**. Post as **User** there, or use a standard channel.
- If you post to a **chat**, the Flow bot must be able to reach the chat's members.

## What Inventoros sends

Each request is one Teams message with one Adaptive Card (schema 1.4):

```json
{
    "type": "message",
    "attachments": [
        {
            "contentType": "application/vnd.microsoft.card.adaptive",
            "contentUrl": null,
            "content": {
                "$schema": "http://adaptivecards.io/schemas/adaptive-card.json",
                "type": "AdaptiveCard",
                "version": "1.4",
                "fallbackText": "Low stock: Hex bolt M8: 4 on hand (minimum 10).",
                "msteams": { "width": "Full" },
                "body": ["header, summary, facts and footer"],
                "actions": [
                    { "type": "Action.OpenUrl", "title": "Open in Inventoros", "url": "https://inventory.example.com/products/12" }
                ]
            }
        }
    ]
}
```

- The header colour follows the event: amber for low stock, red for out of stock and cancelled orders, green for received and delivered, blue for the rest.
- The footer time uses Teams' `DATE` and `TIME` functions, so every reader sees it in their own time zone.
- Product names, notes and other text people typed in Inventoros are escaped, so they cannot turn into links, mentions or formatting.
- Digests list up to 40 events (fewer when they are long, to stay under the roughly 28 KB Teams accepts); each line opens its record, and a final button opens the delivery log for the rest.
- The full examples are the snapshots in [tests/Fixtures/snapshots](../tests/Fixtures/snapshots).

## Troubleshooting

Open **Teams log** (the delivery log) and look at the failed delivery: its HTTP status and error code tell you what happened. Inventoros keeps only Power Automate's error code, never the URL.

| Status and error | Meaning | What to do |
|------------------|---------|------------|
| `404` `WorkflowNotFound` | The workflow was deleted. | Create a new workflow, edit the channel, paste the new URL, then **Resend all failed**. |
| `401` / `403`, for example `DirectApiAuthorizationRequired` | The signature in the URL is wrong, or the trigger is limited to signed-in users, or the workflow is turned off. | Turn the workflow on, set **Who can trigger the flow?** to **Anyone**, copy the URL again and paste it into the channel. |
| `400` `InvalidRequestContent` or similar | The workflow rejected the card, usually because its steps expect a different body. | Use the template, or the steps in [Building the workflow yourself](#building-the-workflow-yourself). |
| `429` `WorkflowRequestsThrottled` | Power Automate is slowing the workflow down. | Nothing: Inventoros waits as long as Microsoft asks and retries. Lower **Messages per minute** or use a digest if it happens often. |
| `5xx`, `connection_failed` | Microsoft or the network had a problem. | Nothing: retried after 30 seconds, 2, 8 and 32 minutes, then hourly, six attempts in all. |
| `invalid_workflow_url` | The saved URL is no longer an accepted workflow address. | Paste a current workflow URL into the channel. |
| `redirected` | The address answered with a redirect, which Inventoros never follows. | Copy the URL again from the workflow trigger. |

After fixing a channel, use **Resend** on one delivery or **Resend all failed** in the log. A message that was delivered is never sent twice.

The test message works but rule messages never arrive? Check that a rule points at the channel, that it is turned on, that its filters match, and whether quiet hours or a digest are holding the message (the log shows **Held until ...**).

## Moving from an Office 365 connector

Old connector URLs (`https://<tenant>.webhook.office.com/webhookb2/...`) stopped working when Microsoft retired the connectors, and the channel form refuses them. For each one, create a workflow as in [step 1](#1-create-the-workflow-in-teams) in the same channel, and paste the workflow URL instead.

## Not yet supported

- **Approve and reject buttons in Teams.** A button that changes data must know which Inventoros user pressed it. A Workflows webhook cannot tell Inventoros that, and Microsoft's way to do it securely is a Bot Framework bot (an Azure bot registration, a messaging endpoint that verifies Microsoft's signed tokens, and Teams single sign-on to map the Teams user to an Inventoros user). Until a bot-based version ships, approval cards carry **Review in Inventoros**, which opens the request where the user's own permissions apply.
- **Microsoft Graph.** Posting channel messages through Graph (`ChannelMessage.Send`) is a delegated permission: it needs a signed-in user. Microsoft offers no application permission for ordinary channel posts (`Teamwork.Migrate.All` is for importing history only), so the plugin does not ask for an app registration and uses Workflows instead.
- **Government and sovereign clouds.** Only the commercial workflow hosts are accepted for now.
