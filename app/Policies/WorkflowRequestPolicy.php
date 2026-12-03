<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WorkflowRequest;

class WorkflowRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, WorkflowRequest $request): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->canOperate();
    }

    public function transition(User $user, WorkflowRequest $request): bool
    {
        return $user->canOperate();
    }
}
