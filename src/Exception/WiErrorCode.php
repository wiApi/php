<?php

declare(strict_types=1);

namespace WiApi\Exception;

/**
 * Stable `error.code` values documented by the API (https://docs.wi.api.br/api/errors/).
 * Branch on these, never on the message. The set is open: a newer server can add
 * codes, so keep a default branch.
 *
 * @see WiException::$errorCode
 */
final class WiErrorCode
{
    // auth and limits
    public const UNAUTHORIZED = 'unauthorized';
    public const API_KEY_EXPIRED = 'api_key_expired';
    public const RATE_LIMITED = 'rate_limited';
    public const SEND_RATE_EXCEEDED = 'send_rate_exceeded';
    public const SENDING_FROZEN = 'sending_frozen';
    public const PAYMENT_REQUIRED = 'payment_required';

    // permission
    public const KEY_FORBIDDEN = 'key_forbidden';
    public const IP_NOT_ALLOWED = 'ip_not_allowed';
    public const SESSION_FORBIDDEN = 'session_forbidden';
    public const INSTANCE_LIMIT = 'instance_limit';
    public const NO_ORGANIZATION = 'no_organization';
    public const CHAT_REFUSED = 'chat_refused';
    public const NOT_IN_GROUP = 'not_in_group';
    public const GROUP_ADMINS_ONLY = 'group_admins_only';

    // session and connection
    public const SESSION_NOT_FOUND = 'session_not_found';
    public const SESSION_NOT_IN_INSTALLATION = 'session_not_in_installation';
    public const SESSION_NAME_AMBIGUOUS = 'session_name_ambiguous';
    public const MISSING_SESSION = 'missing_session';
    public const NOT_CONNECTED = 'not_connected';
    public const LOGGED_OUT = 'logged_out';
    public const ENGINE_UNREACHABLE = 'engine_unreachable';
    public const ENGINE_ERROR = 'engine_error';
    public const SERVICE_UNAVAILABLE = 'service_unavailable';
    public const UPSTREAM_ERROR = 'upstream_error';

    // request
    public const INVALID_INPUT = 'invalid_input';
    public const INVALID_JID = 'invalid_jid';
    public const INVALID_NAME = 'invalid_name';
    public const INVALID_METADATA = 'invalid_metadata';
    public const INVALID_EVENTS = 'invalid_events';
    public const INVALID_IDEMPOTENCY_KEY = 'invalid_idempotency_key';
    public const URL_NOT_ALLOWED = 'url_not_allowed';
    public const NOT_FOUND = 'not_found';
    public const NOT_ON_WHATSAPP = 'not_on_whatsapp';
    public const NAME_TAKEN = 'name_taken';
    public const CONFLICT = 'conflict';
    public const IDEMPOTENCY_CONFLICT = 'idempotency_conflict';
    public const IDEMPOTENCY_IN_PROGRESS = 'idempotency_in_progress';
    /** Interactive messages are unofficial; WhatsApp refused it. Retrying does not help. */
    public const INTERACTIVE_NOT_DELIVERED = 'interactive_not_delivered';
    public const MEDIA_FAILED = 'media_failed';
    public const UPLOAD_FAILED = 'upload_failed';
    public const MEDIA_GONE = 'media_gone';
    public const UNSUPPORTED = 'unsupported';

    // media by mediaId
    public const MEDIA_NOT_FOUND = 'media_not_found';
    public const MEDIA_NOT_READY = 'media_not_ready';
    public const MEDIA_TOO_LARGE = 'media_too_large';
    public const UPLOAD_URL_INVALID = 'upload_url_invalid';
    public const UPLOAD_URL_EXPIRED = 'upload_url_expired';
    public const UPLOAD_ALREADY_USED = 'upload_already_used';
    public const SIZE_MISMATCH = 'size_mismatch';
    public const HASH_MISMATCH = 'hash_mismatch';
    public const MIME_MISMATCH = 'mime_mismatch';

    public const INTERNAL_ERROR = 'internal_error';
}
