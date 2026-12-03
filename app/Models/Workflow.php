<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'slug', 'description', 'is_active'])]
class Workflow extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function states(): HasMany
    {
        return $this->hasMany(WorkflowState::class)->orderBy('position');
    }

    public function transitions(): HasMany
    {
        return $this->hasMany(WorkflowTransition::class);
    }

    public function requests(): HasMany
    {
        return $this->hasMany(WorkflowRequest::class);
    }

    public function initialState(): ?WorkflowState
    {
        return $this->states->firstWhere('is_initial', true);
    }
}
