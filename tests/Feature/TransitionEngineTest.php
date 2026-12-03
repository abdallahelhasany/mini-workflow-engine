<?php

namespace Tests\Feature;

use App\Actions\TransitionRequest;
use App\Exceptions\TransitionException;
use App\Models\TransitionLog;
use App\Models\User;
use App\Models\Workflow;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use LogicException;
use Tests\Concerns\BuildsWorkflows;
use Tests\TestCase;

class TransitionEngineTest extends TestCase
{
    use BuildsWorkflows, RefreshDatabase;

    private TransitionRequest $engine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->engine = app(TransitionRequest::class);
    }

    public function test_a_new_request_starts_in_the_initial_state_with_a_creation_entry(): void
    {
        $creator = User::factory()->create(['name' => 'Sara']);
        $request = $this->makeRequest(creator: $creator);

        $this->assertSame('Draft', $request->currentState->name);
        $this->assertSame('REQ-'.str_pad((string) $request->id, 4, '0', STR_PAD_LEFT), $request->reference);

        $log = $request->logs()->sole();
        $this->assertSame(1, $log->sequence);
        $this->assertNull($log->from_state_name);
        $this->assertSame('Draft', $log->to_state_name);
        $this->assertSame('Sara', $log->actor_name);
    }

    public function test_an_allowed_transition_changes_state_and_writes_a_complete_audit_entry(): void
    {
        Carbon::setTestNow('2026-03-10 14:30:00');
        $workflow = $this->makeWorkflow();
        $request = $this->makeRequest($workflow);
        $actor = User::factory()->create(['name' => 'Omar']);

        $log = $this->engine->execute($request, $this->stateId($workflow, 'Review'), $actor, '  Ready for you  ');

        $this->assertSame('Review', $request->fresh()->currentState->name);
        $this->assertSame(2, $log->sequence);
        $this->assertSame('Draft', $log->from_state_name);
        $this->assertSame('Review', $log->to_state_name);
        $this->assertSame($this->stateId($workflow, 'Draft'), $log->from_state_id);
        $this->assertSame($this->stateId($workflow, 'Review'), $log->to_state_id);
        $this->assertSame($actor->id, $log->actor_id);
        $this->assertSame('Omar', $log->actor_name);
        $this->assertSame('Ready for you', $log->comment);
        $this->assertTrue($log->created_at->equalTo(Carbon::parse('2026-03-10 14:30:00')));
        $this->assertNotNull($log->transition_id);
        $this->assertCount(2, $request->logs);

        Carbon::setTestNow();
    }

    public function test_a_full_path_to_a_final_state_is_logged_in_order(): void
    {
        $workflow = $this->makeWorkflow();
        $request = $this->makeRequest($workflow);
        $actor = User::factory()->create();

        $this->engine->execute($request, $this->stateId($workflow, 'Review'), $actor);
        $this->engine->execute($request, $this->stateId($workflow, 'Approved'), $actor);

        $this->assertSame(['Draft', 'Review', 'Approved'], $request->logs->pluck('to_state_name')->all());
        $this->assertSame([1, 2, 3], $request->logs->pluck('sequence')->all());
        $this->assertSame('Approved', $request->fresh()->currentState->name);
    }

    public function test_a_forbidden_transition_is_rejected_and_nothing_changes(): void
    {
        $workflow = $this->makeWorkflow();
        $request = $this->makeRequest($workflow);
        $actor = User::factory()->create();

        try {
            $this->engine->execute($request, $this->stateId($workflow, 'Approved'), $actor, 'skip the queue');
            $this->fail('Draft -> Approved must be refused.');
        } catch (TransitionException $e) {
            $this->assertSame('not_allowed', $e->reason);
            $this->assertStringContainsString('"Draft" to "Approved"', $e->getMessage());
            $this->assertStringContainsString('left unchanged', $e->getMessage());
        }

        $this->assertSame('Draft', $request->fresh()->currentState->name);
        $this->assertCount(1, $request->logs()->get(), 'Only the creation entry may exist.');
    }

    public function test_a_final_state_cannot_be_left(): void
    {
        $workflow = $this->makeWorkflow();
        $request = $this->makeRequest($workflow);
        $actor = User::factory()->create();
        $this->engine->execute($request, $this->stateId($workflow, 'Review'), $actor);
        $this->engine->execute($request, $this->stateId($workflow, 'Approved'), $actor);

        foreach (['Draft', 'Review', 'Rejected', 'Cancelled'] as $name) {
            try {
                $this->engine->execute($request, $this->stateId($workflow, $name), $actor, 'try anyway');
                $this->fail("Approved -> {$name} must be refused.");
            } catch (TransitionException $e) {
                $this->assertSame('not_allowed', $e->reason);
            }
        }

        $this->assertSame('Approved', $request->fresh()->currentState->name);
        $this->assertCount(3, $request->logs()->get());
    }

    public function test_moving_to_the_current_state_is_refused(): void
    {
        $workflow = $this->makeWorkflow();
        $request = $this->makeRequest($workflow);

        $this->expectException(TransitionException::class);
        $this->expectExceptionMessage('already in "Draft"');
        $this->engine->execute($request, $this->stateId($workflow, 'Draft'), User::factory()->create());
    }

    public function test_a_state_from_another_workflow_is_refused(): void
    {
        $request = $this->makeRequest();
        $other = $this->makeWorkflow('Other');

        try {
            $this->engine->execute($request, $this->stateId($other, 'Review'), User::factory()->create());
            $this->fail('Foreign states must be refused.');
        } catch (TransitionException $e) {
            $this->assertSame('foreign_state', $e->reason);
        }

        $this->assertSame('Draft', $request->fresh()->currentState->name);
    }

    public function test_a_transition_that_requires_a_comment_is_refused_without_one(): void
    {
        $workflow = $this->makeWorkflow();
        $request = $this->makeRequest($workflow);
        $actor = User::factory()->create();
        $this->engine->execute($request, $this->stateId($workflow, 'Review'), $actor);

        foreach ([null, '', '   '] as $blank) {
            try {
                $this->engine->execute($request, $this->stateId($workflow, 'Rejected'), $actor, $blank);
                $this->fail('A comment is required for Reject.');
            } catch (TransitionException $e) {
                $this->assertSame('comment_required', $e->reason);
            }
        }
        $this->assertSame('Review', $request->fresh()->currentState->name);

        $log = $this->engine->execute($request, $this->stateId($workflow, 'Rejected'), $actor, 'Missing quote');
        $this->assertSame('Missing quote', $log->comment);
        $this->assertSame('Rejected', $request->fresh()->currentState->name);
    }

    public function test_a_rejected_request_can_be_reworked_and_resubmitted(): void
    {
        $workflow = $this->makeWorkflow();
        $request = $this->makeRequest($workflow);
        $actor = User::factory()->create();

        foreach (['Review', 'Rejected', 'Draft', 'Review', 'Approved'] as $i => $state) {
            $this->engine->execute($request, $this->stateId($workflow, $state), $actor, $state === 'Rejected' ? 'Needs work' : null);
        }

        $this->assertSame(['Draft', 'Review', 'Rejected', 'Draft', 'Review', 'Approved'], $request->logs->pluck('to_state_name')->all());
    }

    public function test_two_people_acting_on_the_same_state_cannot_both_succeed(): void
    {
        $workflow = $this->makeWorkflow();
        $request = $this->makeRequest($workflow);
        $alice = User::factory()->create(['name' => 'Alice']);
        $bob = User::factory()->create(['name' => 'Bob']);
        $draftId = $this->stateId($workflow, 'Draft');

        // Both loaded the page while the request was in Draft.
        $seenByAlice = $request->fresh();
        $seenByBob = $request->fresh();

        $this->engine->execute($seenByAlice, $this->stateId($workflow, 'Review'), $alice, null, $draftId);

        try {
            $this->engine->execute($seenByBob, $this->stateId($workflow, 'Cancelled'), $bob, 'Not needed', $draftId);
            $this->fail('Bob acted on a stale view and must be refused.');
        } catch (TransitionException $e) {
            $this->assertSame('stale', $e->reason);
            $this->assertSame(409, $e->status);
            $this->assertStringContainsString('"Review"', $e->getMessage());
        }

        $this->assertSame('Review', $request->fresh()->currentState->name);
        $this->assertSame(['Draft', 'Review'], $request->logs()->pluck('to_state_name')->all());
    }

    public function test_replaying_the_same_transition_does_not_duplicate_it(): void
    {
        $workflow = $this->makeWorkflow();
        $request = $this->makeRequest($workflow);
        $actor = User::factory()->create();
        $review = $this->stateId($workflow, 'Review');

        $this->engine->execute($request, $review, $actor);

        // A double-submitted form posts the same target again.
        $this->expectException(TransitionException::class);
        try {
            $this->engine->execute($request, $review, $actor);
        } finally {
            $this->assertCount(2, $request->logs()->get());
        }
    }

    public function test_the_database_itself_refuses_two_log_entries_with_the_same_sequence(): void
    {
        $request = $this->makeRequest();

        $this->expectException(QueryException::class);
        TransitionLog::create([
            'workflow_request_id' => $request->id,
            'sequence' => 1,
            'to_state_id' => $request->current_state_id,
            'to_state_name' => 'Draft',
            'actor_name' => 'Race',
        ]);
    }

    public function test_the_transition_pair_is_unique_per_workflow(): void
    {
        $workflow = $this->makeWorkflow();
        $existing = $workflow->transitions()->first();

        $this->expectException(QueryException::class);
        $workflow->transitions()->create([
            'from_state_id' => $existing->from_state_id,
            'to_state_id' => $existing->to_state_id,
            'label' => 'Duplicate',
        ]);
    }

    public function test_log_entries_are_immutable(): void
    {
        $log = $this->makeRequest()->logs()->first();

        try {
            $log->update(['comment' => 'rewritten']);
            $this->fail('Updating a log entry must be refused.');
        } catch (LogicException) {
        }

        try {
            $log->delete();
            $this->fail('Deleting a log entry must be refused.');
        } catch (LogicException) {
        }

        $this->assertSame('Request created', $log->fresh()->comment);
    }

    public function test_history_survives_a_state_rename(): void
    {
        $workflow = $this->makeWorkflow();
        $request = $this->makeRequest($workflow);
        $this->engine->execute($request, $this->stateId($workflow, 'Review'), User::factory()->create());

        $workflow->states->firstWhere('name', 'Review')->update(['name' => 'Under review']);

        $this->assertSame('Review', $request->logs()->get()->last()->to_state_name);
    }
}
