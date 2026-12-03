<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Append-only audit entry. Updates and deletes through Eloquent are refused,
 * so history cannot be rewritten by accident from application code.
 */
#[Fillable([
    'workflow_request_id', 'sequence', 'transition_id', 'from_state_id', 'to_state_id',
    'from_state_name', 'to_state_name', 'actor_id', 'actor_name', 'comment',
])]
class TransitionLog extends Model
{
    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Transition log entries are immutable.'));
        static::deleting(fn () => throw new LogicException('Transition log entries cannot be deleted.'));
    }

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(WorkflowRequest::class, 'workflow_request_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function fromState(): BelongsTo
    {
        return $this->belongsTo(WorkflowState::class, 'from_state_id');
    }

    public function toState(): BelongsTo
    {
        return $this->belongsTo(WorkflowState::class, 'to_state_id');
    }
}
