<?php

namespace App\Actions;

use App\Models\TransitionLog;
use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowRequest;
use Illuminate\Support\Facades\DB;

class CreateRequest
{
    public function execute(Workflow $workflow, User $creator, string $title, ?string $description): WorkflowRequest
    {
        return DB::transaction(function () use ($workflow, $creator, $title, $description) {
            $initial = $workflow->states()->where('is_initial', true)->firstOrFail();

            $request = WorkflowRequest::create([
                'workflow_id' => $workflow->id,
                'current_state_id' => $initial->id,
                'created_by' => $creator->id,
                'title' => $title,
                'description' => $description,
            ]);

            $request->forceFill(['reference' => sprintf('REQ-%04d', $request->id)])->save();

            TransitionLog::create([
                'workflow_request_id' => $request->id,
                'sequence' => 1,
                'from_state_id' => null,
                'to_state_id' => $initial->id,
                'from_state_name' => null,
                'to_state_name' => $initial->name,
                'actor_id' => $creator->id,
                'actor_name' => $creator->name,
                'comment' => 'Request created',
            ]);

            return $request;
        });
    }
}
