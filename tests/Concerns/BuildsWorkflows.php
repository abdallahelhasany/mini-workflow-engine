<?php

namespace Tests\Concerns;

use App\Actions\CreateRequest;
use App\Actions\CreateWorkflow;
use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowRequest;

trait BuildsWorkflows
{
    /**
     * Draft -> Review -> Approved (final), Review -> Rejected (comment required), Rejected -> Draft.
     * Cancelled (final) is reachable from Draft only.
     */
    protected function makeWorkflow(string $name = 'Approvals'): Workflow
    {
        return app(CreateWorkflow::class)->execute(
            $name,
            'Test workflow',
            [
                ['name' => 'Draft'],
                ['name' => 'Review'],
                ['name' => 'Approved', 'is_final' => true],
                ['name' => 'Rejected'],
                ['name' => 'Cancelled', 'is_final' => true],
            ],
            0,
            [
                ['from' => 0, 'to' => 1, 'label' => 'Submit'],
                ['from' => 1, 'to' => 2, 'label' => 'Approve'],
                ['from' => 1, 'to' => 3, 'label' => 'Reject', 'requires_comment' => true],
                ['from' => 3, 'to' => 0, 'label' => 'Rework'],
                ['from' => 0, 'to' => 4, 'label' => 'Cancel'],
            ],
        );
    }

    protected function makeRequest(?Workflow $workflow = null, ?User $creator = null): WorkflowRequest
    {
        $workflow ??= $this->makeWorkflow();
        $creator ??= User::factory()->create();

        return app(CreateRequest::class)->execute($workflow, $creator, 'Order a new chair', 'Ergonomic, black.');
    }

    protected function stateId(Workflow $workflow, string $name): int
    {
        return $workflow->states->firstWhere('name', $name)->id;
    }
}
