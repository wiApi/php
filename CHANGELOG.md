# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [0.3.0] - 2026-12-13

Updates the SDK to API 1.42.

### Added
- Groups: `$session->groups` with `list()` (`GET /sessions/{id}/groups`, `total` from `X-Total-Count`), `create()`, `info()`, `participantsDetailed()`, `updateParticipants()` and `add/remove/promote/demoteParticipants()`, `inviteLink()`, `revokeInviteLink()`, `inviteInfo()`, `join()`, `leave()`, `setName()`, `setTopic()`, `setPhoto()` (URL, base64 or `mediaId`), `removePhoto()`, `setAnnounce()`, `setLocked()`, `setEphemeral()`, `sendInvite()`, `joinRequests()`, `updateJoinRequests()`, `setJoinApproval()` and `setMemberAddMode()`. Typed results: `GroupList`, `GroupSummary`, `GroupInfo`, `GroupInfoResult`, `UpdateParticipantsResult`, `DetailedParticipantsResult`
- Webhook management: `$session->webhooks` with `list()` (cursor from `X-Next-Cursor`), `create()`, `update()`, `delete()`, `deliveries()` and `replay()`. `create()` generates the secret (32 random bytes as 64 hex characters) when you give none, because the server never does and an unsigned webhook cannot be verified
- Media: `$wi->media->upload()` (reserve, `PUT` to the signed URL with exactly the headers the server asks for and without the API key, confirm), `createUpload()` and `complete()`. Media sends take `mediaId` instead of `url`
- `Session`: `pause()`, `resume()`, `sendLink()`, `sendVoice()` (text to speech), `sendButtons()`, `sendCta()`, `sendList()`, `editMessage()`, `deleteMessage()` and `checkNumber()`
- `Session::status(wait:, since:)`: long poll on `statusVersion`; the request timeout is raised to `wait + 10` seconds. The answer carries `paused`, `canSend`, `canSendReason`, `statusVersion`, `changed`, `account`, `lastPairing`, `lastDisconnect`
- More send fields: `mentions`, `mentionAll`, `replyTo`, `linkPreview` (text), `replyTo` on every media send, `mediaId` on image/video/audio/document/sticker, `mimetype` (document), `address` (location), sticker `emojis`, `accessibilityLabel`, `packName`, `publisher` and `audio`, poll `maxAnswers`, `endTime`, `hideParticipantName`, `allowAddOption`, `pollType` and `correctAnswer`, `markRead(lastMessageId:)`
- `idempotencyKey` on every send: sent as the `Idempotency-Key` header; a replayed answer carries `replayed: true`
- `WebhookHandler`: verifies, decodes and routes a delivery to `onMessage`, `onMessageSent`, `onReceipt`, `onConnecting`, `onConnected`, `onDisconnected`, `onQr`, `onPairingFailed`, `onPairingSucceeded`, `onPollVote`, `onAccountSecurity`, `onAccountRestricted` and a catch-all `onEvent`; `handle()` returns the status to answer with
- Typed payloads: `WebhookEvent` (envelope with `session`, `sessionMetadata`, `payload()`), `IncomingMessage`, `Receipt`, `Connecting`, `Connected`, `QrCode`, `PollVote`, `AccountSecurity`, `AccountRestricted`, `SessionState`; `Disconnected` also carries `at` and `session`. Unknown event names, message types and fields still decode (`$raw` keeps the whole payload)
- `WebhookEventType` (the 64 event names, `ALL`, `isKnown()`) and constant classes `WiErrorCode`, `Presence`, `PollType`, `ParticipantAction`, `JoinRequestAction`, `MemberAddMode`, `GroupEphemeral`, `GroupRole`, `MediaPurpose`, `MediaStatus`, `ConnectionStatus`, `MessageType`, `AccountSecurityKind`, `ReceiptStatus`
- `WiException`: `retryAfterSeconds` (from the body, else the `Retry-After` header as seconds or an HTTP date), `details` (the other fields of the error object) and `isRateLimited()`
- `WiApi\Http\Transport` (default `CurlTransport`): pass your own to `new Wi(transport: ...)` to capture requests in tests without network
- `Webhook::verifyWebhook()` and `verifyDelivery()` take `allowLegacySignature`

### Changed
- Routes outside `/sessions/{id}` (`/chat/send/*`, `/chat/delete`, `/groups/*`, `/user/check`) name the session in the `session_id` query parameter instead of a header, so names outside Latin-1 (`Vendas – SP`) work
- The session ID is percent-encoded as one path segment
- `connect()`, `disconnect()`, `logout()`, `react()`, `markRead()`, `presence()` return the decoded answer instead of `void`
- The `url` parameter of `sendImage`, `sendVideo`, `sendAudio`, `sendDocument` and `sendSticker` is optional (give `url` or `mediaId`, exactly one)
- `Webhook::verifyWebhook()` returns `false` for an empty secret

### Deprecated
- `sendText(quoted:)`: use `replyTo`. It is sent as `replyTo` (`replyTo` wins when both are given)
- `Webhook::verify()` (legacy body-only signature, no replay protection): use `Webhook::verifyDelivery()`
- `IncomingMessage::$from`: the server never sends it; use `$sender`
- `WebhookEventType::MESSAGE_DELETED`, `CALL_INCOMING`, `CALL_ACCEPTED_DEPRECATED`, `CALL_REJECTED`: never sent

### Check before upgrading
- **If you call `Webhook::verify()`, move to `Webhook::verifyDelivery($rawBody, $headers, $secret)`.** `verify()` takes only the legacy `x-wi-signature`, which has no timestamp: anyone who captures one delivery can replay it to you forever. It keeps working for compatibility and now raises `E_USER_DEPRECATED` on every call.
- **Legacy-only deliveries are rejected.** `Webhook::verifyWebhook()` and `verifyDelivery()` used to fall back to `x-wi-signature` when no `x-wi-signature-v2` header came; that fallback has no replay protection and let anyone strip v2 and replay a capture. Every current delivery carries v2. If you still receive legacy-only deliveries, pass `allowLegacySignature: true`
- A request body sent as `quoted` now goes to the server as `replyTo`
- `WiException::$statusCode`, `$errorCode` and the constructor are unchanged; new properties are added after the existing ones
- `GET /sessions/{id}/groups` is the group list; nothing in this SDK called `/groups` before
- Code that mocks `Wi::request()` sees extra named arguments (`query`, `instance`, `idempotencyKey`, `timeout`); prefer a `Transport`
- Routes outside `/sessions/{id}` send the session as `?session_id=`, not the `x-instance` header
- `connect`, `disconnect`, `logout`, `react`, `markRead` and `presence` return the decoded answer instead of `void`
- Media sends take `url` or `mediaId` (exactly one)
- A webhook created without a secret gets a generated one (`bin2hex(random_bytes(32))`), so its deliveries are signed. Store the returned `secret`

## [0.2.1] - 2026-11-13

### Fixed
- The package no longer ships `vendor/` (PHPUnit and other dev dependencies) nor the tests and CI files. Version 0.2.0 on Packagist carried them by mistake; its code is the same, so upgrade to 0.2.1 for a clean install

## [0.2.0] - 2026-11-13

### Added
- `PairingFailed::fromEvent()`, `PairingSucceeded::fromEvent()` and `PairingFailureReason` for the `pairing.failed` / `pairing.succeeded` webhook events: `reason` is the closed set (`PairingFailureReason::ALL`) and a value a newer server adds still decodes (`isKnownReason()` tells them apart); treat it like `error`
- `Disconnected::fromEvent()` and `DisconnectReason` for the `disconnected` webhook event: `willReconnect` is always present, `reason` is the closed set (`DisconnectReason::ALL`) and a value a newer server adds still decodes (`isKnownReason()` tells them apart)
- `Webhook::verifyWebhook()` / `Webhook::verifyDelivery()`: verify `x-wi-signature-v2` (HMAC of `<t>.<body>`) with replay protection (default tolerance 300 s); fall back to the legacy `x-wi-signature` only when no v2 header is sent
- Tests with `receipt` payload fixtures (`status`, `rawType`, `messageIds`)

### Fixed
- README used a non-existent `getStatusCode()`; `WiException::$statusCode` is the property

## [0.1.1] - 2026-09-03

### Added
- Full PHPUnit test suite with 59 test cases covering client, session, and webhook flows
- Continuous integration with strict syntax checks and PHPUnit execution

### Fixed
- Added source and support repository links to `composer.json`
- Corrected homepage link to Packagist

## [0.1.0] - 2026-09-03

### Added
- Initial release of the official wi-api PHP SDK
- Ext-curl and ext-json based client with zero third-party dependencies
- Session lifecycle and complete WhatsApp messaging features
- Secure constant-time webhook signature verification
