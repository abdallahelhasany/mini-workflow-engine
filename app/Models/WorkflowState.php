<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['workflow_id', 'name', 'color', 'is_initial', 'is_final', 'position'])]
class WorkflowState extends Model
{
    public const COLORS = ['slate', 'sky', 'amber', 'emerald', 'rose', 'violet'];

    protected function casts(): array
    {
        return ['is_initial' => 'boolean', 'is_final' => 'boolean'];
    }

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(Workflow::class);
    }

    public function outgoing(): HasMany
    {
        return $this->hasMany(WorkflowTransition::class, 'from_state_id');
    }

    /** Tailwind classes for the state badge (full class names so the CDN scanner sees them). */
    public function badgeClasses(): string
    {
        return match ($this->color) {
            'sky' => 'bg-sky/15 text-ink',
            'amber' => 'bg-warn/10 text-warn',
            'emerald' => 'bg-ok/10 text-ok',
            'rose' => 'bg-danger/10 text-danger',
            'violet' => 'bg-brand/10 text-brand',
            default => 'bg-muted/10 text-muted',
        };
    }
}
