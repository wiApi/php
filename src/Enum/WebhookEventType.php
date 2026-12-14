<?php

declare(strict_types=1);

namespace WiApi\Enum;

/**
 * Event names the server delivers (https://docs.wi.api.br/api/webhooks/#eventos).
 * Pass them in `events` when registering a webhook; any other name is `400 invalid_events`.
 * `message.history`, `history.chats` and `history.contacts` only reach webhooks that list them by name.
 *
 * The set is open: a newer server can add events, so a `match` on the event name needs a default arm.
 */
final class WebhookEventType
{
    public const MESSAGE = 'message';
    public const MESSAGE_SENT = 'message.sent';
    public const RECEIPT = 'receipt';
    public const MESSAGE_EDIT = 'message.edit';
    public const MESSAGE_DELETE = 'message.delete';
    public const MESSAGE_REACTION = 'message.reaction';
    public const POLL_VOTE = 'poll.vote';
    public const AI_GENERATION_COMPLETED = 'ai.generation.completed';
    public const AI_IMAGE = 'ai.image';
    public const MESSAGE_STAR = 'message.star';
    public const MESSAGE_DELETE_FOR_ME = 'message.delete_for_me';
    public const MESSAGE_UNDECRYPTABLE = 'message.undecryptable';
    public const MESSAGE_HISTORY = 'message.history';
    public const HISTORY_SYNC = 'history.sync';
    public const HISTORY_CHATS = 'history.chats';
    public const HISTORY_CONTACTS = 'history.contacts';
    public const OFFLINE_SYNC = 'offline.sync';
    public const CONNECTING = 'connecting';
    public const CONNECTED = 'connected';
    public const DISCONNECTED = 'disconnected';
    public const QR = 'qr';
    public const PAIRING_FAILED = 'pairing.failed';
    public const PAIRING_SUCCEEDED = 'pairing.succeeded';
    public const CALL_OFFER = 'call_offer';
    public const CALL_OUTGOING = 'call_outgoing';
    public const CALL_ACTIVE = 'call_active';
    public const CALL_TERMINATE = 'call_terminate';
    public const CALL_REJECT = 'call_reject';
    public const PRESENCE = 'presence';
    public const CHAT_PRESENCE = 'chat_presence';
    public const CONTACT_UPDATE = 'contact.update';
    public const PICTURE_UPDATE = 'picture.update';
    public const CONTACT_ABOUT = 'contact.about';
    public const USER_STATUS_MUTE = 'user.status_mute';
    public const PUSHNAME_SELF = 'pushname.self';
    public const BLOCKLIST_UPDATE = 'blocklist.update';
    public const IDENTITY_CHANGE = 'identity.change';
    public const PRIVACY_UPDATE = 'privacy.update';
    public const CHAT_UPDATE = 'chat.update';
    public const GROUP_UPDATE = 'group.update';
    public const LABEL_CHAT = 'label.chat';
    public const LABEL_MESSAGE = 'label.message';
    public const LABEL_EDIT = 'label.edit';
    public const NEWSLETTER_JOIN = 'newsletter.join';
    public const NEWSLETTER_LEAVE = 'newsletter.leave';
    public const NEWSLETTER_MUTE = 'newsletter.mute';
    public const NEWSLETTER_UPDATE = 'newsletter.update';
    public const ACCOUNT_RESTRICTED = 'account.restricted';
    public const ACCOUNT_SECURITY = 'account.security';
    public const APPSTATE_ERROR = 'appstate.error';
    public const APPSTATE_RECOVERED = 'appstate.recovered';
    public const CONNECTION_UNSTABLE = 'connection.unstable';
    public const CONNECTION_ERROR = 'connection.error';
    public const CALL = 'call';
    public const CALL_ACCEPTED = 'call_accepted';
    public const CALL_ACCEPT_FAILED = 'call_accept_failed';
    public const EVENT_RESPONSE = 'event.response';
    public const EVENT_RESPONSE_FAILED = 'event.response.failed';
    public const PASSKEY_REQUEST = 'passkey.request';
    public const PASSKEY_CONFIRMATION = 'passkey.confirmation';
    public const PASSKEY_ERROR = 'passkey.error';
    public const CALL_TRANSCRIPT = 'call.transcript';
    public const CALL_AGENT_STATE = 'call.agent_state';
    public const CALL_AGENT_RESULT = 'call.agent_result';

    /** @deprecated Never sent; the server sends `message.delete`. */
    public const MESSAGE_DELETED = 'message.deleted';
    /** @deprecated Never sent; calls arrive as `call_offer`. */
    public const CALL_INCOMING = 'call.incoming';
    /** @deprecated Never sent; an accepted call arrives as `call_accepted` (by this session) or `call_active`. */
    public const CALL_ACCEPTED_DEPRECATED = 'call.accepted';
    /** @deprecated Never sent; calls arrive as `call_reject`. */
    public const CALL_REJECTED = 'call.rejected';

    /** Every event name the server delivers today (the 64 of the catalog). */
    public const ALL = [
        self::MESSAGE,
        self::MESSAGE_SENT,
        self::RECEIPT,
        self::MESSAGE_EDIT,
        self::MESSAGE_DELETE,
        self::MESSAGE_REACTION,
        self::POLL_VOTE,
        self::AI_GENERATION_COMPLETED,
        self::AI_IMAGE,
        self::MESSAGE_STAR,
        self::MESSAGE_DELETE_FOR_ME,
        self::MESSAGE_UNDECRYPTABLE,
        self::MESSAGE_HISTORY,
        self::HISTORY_SYNC,
        self::HISTORY_CHATS,
        self::HISTORY_CONTACTS,
        self::OFFLINE_SYNC,
        self::CONNECTING,
        self::CONNECTED,
        self::DISCONNECTED,
        self::QR,
        self::PAIRING_FAILED,
        self::PAIRING_SUCCEEDED,
        self::CALL_OFFER,
        self::CALL_OUTGOING,
        self::CALL_ACTIVE,
        self::CALL_TERMINATE,
        self::CALL_REJECT,
        self::PRESENCE,
        self::CHAT_PRESENCE,
        self::CONTACT_UPDATE,
        self::PICTURE_UPDATE,
        self::CONTACT_ABOUT,
        self::USER_STATUS_MUTE,
        self::PUSHNAME_SELF,
        self::BLOCKLIST_UPDATE,
        self::IDENTITY_CHANGE,
        self::PRIVACY_UPDATE,
        self::CHAT_UPDATE,
        self::GROUP_UPDATE,
        self::LABEL_CHAT,
        self::LABEL_MESSAGE,
        self::LABEL_EDIT,
        self::NEWSLETTER_JOIN,
        self::NEWSLETTER_LEAVE,
        self::NEWSLETTER_MUTE,
        self::NEWSLETTER_UPDATE,
        self::ACCOUNT_RESTRICTED,
        self::ACCOUNT_SECURITY,
        self::APPSTATE_ERROR,
        self::APPSTATE_RECOVERED,
        self::CONNECTION_UNSTABLE,
        self::CONNECTION_ERROR,
        self::CALL,
        self::CALL_ACCEPTED,
        self::CALL_ACCEPT_FAILED,
        self::EVENT_RESPONSE,
        self::EVENT_RESPONSE_FAILED,
        self::PASSKEY_REQUEST,
        self::PASSKEY_CONFIRMATION,
        self::PASSKEY_ERROR,
        self::CALL_TRANSCRIPT,
        self::CALL_AGENT_STATE,
        self::CALL_AGENT_RESULT,
    ];

    public static function isKnown(string $event): bool
    {
        return in_array($event, self::ALL, true);
    }
}
