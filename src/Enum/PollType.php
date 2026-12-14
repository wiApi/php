<?php

declare(strict_types=1);

namespace WiApi\Enum;

/** `pollType` of {@see \WiApi\Session::sendPoll()}. A quiz takes a single answer and requires `correctAnswer`. */
final class PollType
{
    public const POLL = 'poll';
    public const QUIZ = 'quiz';
}
