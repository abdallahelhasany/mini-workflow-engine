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
            'sky' => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            'amber' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
            'emerald' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            'rose' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
            'violet' => 'bg-violet-50 text-violet-700 ring-violet-600/20',
            default => 'bg-slate-100 text-slate-700 ring-slate-500/20',
        };
    }
}
