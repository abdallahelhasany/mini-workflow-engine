<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

/** Base class for every reason the engine refuses to move a request. */
class TransitionException extends RuntimeException
{
    public function __construct(string $message, public readonly string $reason, public readonly int $status = 422)
    {
        parent::__construct($message);
    }

    public static function notAllowed(string $workflow, string $from, string $to): self
    {
        return new self(
            "\"{$workflow}\" does not allow moving a request from \"{$from}\" to \"{$to}\". The request was left unchanged.",
            'not_allowed'
        );
    }

    public static function alreadyInState(string $state): self
    {
        return new self("The request is already in \"{$state}\".", 'same_state');
    }

    public static function stale(string $actual): self
    {
        return new self(
            "This request has just been moved by someone else and is now in \"{$actual}\". Review it and try again.",
            'stale',
            409
        );
    }

    public static function commentRequired(string $label): self
    {
        return new self("\"{$label}\" requires a comment explaining the decision.", 'comment_required');
    }

    public static function foreignState(): self
    {
        return new self('That state does not belong to this request\'s workflow.', 'foreign_state');
    }

    public function render(Request $request): ?JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $this->getMessage(), 'reason' => $this->reason], $this->status);
        }

        return null; // the web controller catches and flashes the message
    }
}
