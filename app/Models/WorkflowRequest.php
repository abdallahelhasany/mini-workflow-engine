<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['reference', 'workflow_id', 'current_state_id', 'created_by', 'title', 'description'])]
class WorkflowRequest extends Model
{
    public function workflow(): BelongsTo
    {
        return $this->belongsTo(Workflow::class);
    }

    public function currentState(): BelongsTo
    {
        return $this->belongsTo(WorkflowState::class, 'current_state_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(TransitionLog::class)->orderBy('sequence');
    }

    /** Transitions leaving the current state. */
    public function availableTransitions()
    {
        return WorkflowTransition::query()
            ->where('workflow_id', $this->workflow_id)
            ->where('from_state_id', $this->current_state_id)
            ->with('to')
            ->get();
    }
}
