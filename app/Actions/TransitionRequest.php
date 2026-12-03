<?php

namespace App\Actions;

use App\Exceptions\TransitionException;
use App\Models\TransitionLog;
use App\Models\User;
use App\Models\WorkflowRequest;
use App\Models\WorkflowState;
use App\Models\WorkflowTransition;
use Illuminate\Support\Facades\DB;

/**
 * The single place where a request changes state.
 *
 * Everything happens in one transaction:
 *  1. the request row is locked (SELECT ... FOR UPDATE on MySQL/Postgres),
 *  2. the transition is looked up in the workflow definition (no definition = refused),
 *  3. the state is changed with a compare-and-swap UPDATE (WHERE current_state_id = :from),
 *  4. an audit row is appended with a per-request sequence number protected by a unique key.
 * If any step fails nothing is written.
 */
class TransitionRequest
{
    public function execute(
        WorkflowRequest $request,
        int $targetStateId,
        User $actor,
        ?string $comment = null,
        ?int $expectedStateId = null,
    ): TransitionLog {
        $comment = filled($comment) ? trim($comment) : null;

        return DB::transaction(function () use ($request, $targetStateId, $actor, $comment, $expectedStateId) {
            /** @var WorkflowRequest $locked */
            $locked = WorkflowRequest::query()->whereKey($request->getKey())->lockForUpdate()->firstOrFail();
            $from = WorkflowState::query()->findOrFail($locked->current_state_id);

            // The user decided based on the state they saw; refuse if it has moved on.
            if ($expectedStateId !== null && $expectedStateId !== $from->id) {
                throw TransitionException::stale($from->name);
            }

            $to = WorkflowState::query()->where('workflow_id', $locked->workflow_id)->find($targetStateId);
            if ($to === null) {
                throw TransitionException::foreignState();
            }
            if ($to->id === $from->id) {
                throw TransitionException::alreadyInState($from->name);
            }

            $transition = WorkflowTransition::query()
                ->where('workflow_id', $locked->workflow_id)
                ->where('from_state_id', $from->id)
                ->where('to_state_id', $to->id)
                ->first();

            if ($transition === null) {
                throw TransitionException::notAllowed($locked->workflow->name, $from->name, $to->name);
            }
            if ($transition->requires_comment && $comment === null) {
                throw TransitionException::commentRequired($transition->label);
            }

            $swapped = WorkflowRequest::query()
                ->whereKey($locked->getKey())
                ->where('current_state_id', $from->id)
                ->update(['current_state_id' => $to->id, 'updated_at' => now()]);

            if ($swapped !== 1) {
                throw TransitionException::stale($locked->fresh()->currentState->name);
            }

            $sequence = (int) TransitionLog::query()->where('workflow_request_id', $locked->id)->max('sequence') + 1;

            return TransitionLog::create([
                'workflow_request_id' => $locked->id,
                'sequence' => $sequence,
                'transition_id' => $transition->id,
                'from_state_id' => $from->id,
                'to_state_id' => $to->id,
                'from_state_name' => $from->name,
                'to_state_name' => $to->name,
                'actor_id' => $actor->id,
                'actor_name' => $actor->name,
                'comment' => $comment,
            ]);
        });
    }
}
