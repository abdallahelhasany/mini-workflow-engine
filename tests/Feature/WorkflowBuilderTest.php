<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsWorkflows;
use Tests\TestCase;

class WorkflowBuilderTest extends TestCase
{
    use BuildsWorkflows, RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Onboarding',
            'description' => 'New hire steps',
            'states' => [
                ['name' => 'Offer sent', 'color' => 'sky', 'is_final' => '0'],
                ['name' => 'Accepted', 'color' => 'emerald', 'is_final' => '0'],
                ['name' => 'Started', 'color' => 'slate', 'is_final' => '1'],
            ],
            'initial' => 0,
            'transitions' => [
                ['from' => 0, 'to' => 1, 'label' => 'Candidate accepts', 'requires_comment' => '0'],
                ['from' => 1, 'to' => 2, 'label' => 'First day', 'requires_comment' => '1'],
            ],
        ], $overrides);
    }

    public function test_an_admin_creates_a_workflow_with_states_and_transitions(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post('/workflows', $this->payload());

        $workflow = Workflow::with('states', 'transitions.from', 'transitions.to')->sole();
        $response->assertRedirect(route('workflows.show', $workflow));
        $this->assertSame('onboarding', $workflow->slug);
        $this->assertSame(['Offer sent', 'Accepted', 'Started'], $workflow->states->pluck('name')->all());
        $this->assertSame('Offer sent', $workflow->initialState()->name);
        $this->assertTrue($workflow->states->firstWhere('name', 'Started')->is_final);
        $this->assertSame(2, $workflow->transitions->count());
        $second = $workflow->transitions->firstWhere('label', 'First day');
        $this->assertSame(['Accepted', 'Started', true], [$second->from->name, $second->to->name, $second->requires_comment]);

        $this->actingAs($admin)->get("/workflows/{$workflow->id}")->assertOk()->assertSee('Candidate accepts')->assertSee('comment required');
    }

    public function test_only_admins_can_build_workflows(): void
    {
        foreach ([User::factory()->create(), User::factory()->viewer()->create()] as $user) {
            $this->actingAs($user)->get('/workflows/create')->assertForbidden();
            $this->actingAs($user)->post('/workflows', $this->payload())->assertForbidden();
        }
        $this->assertSame(0, Workflow::count());
    }

    public function test_invalid_definitions_are_rejected_and_nothing_is_saved(): void
    {
        $admin = User::factory()->admin()->create();

        $cases = [
            'same-state transition' => [['transitions' => [['from' => 0, 'to' => 0, 'label' => 'Loop']]], 'starts and ends in the same state'],
            'leaving a final state' => [['transitions' => [['from' => 2, 'to' => 1, 'label' => 'Undo']]], 'final states cannot be left'],
            'duplicate transition' => [['transitions' => [['from' => 0, 'to' => 1, 'label' => 'A'], ['from' => 0, 'to' => 1, 'label' => 'B']]], 'duplicates an earlier one'],
            'unknown state index' => [['transitions' => [['from' => 0, 'to' => 9, 'label' => 'Ghost']]], 'does not exist'],
            'no final state' => [['states' => [['name' => 'A'], ['name' => 'B']], 'transitions' => [['from' => 0, 'to' => 1, 'label' => 'Go']]], 'at least one state as final'],
            'start state is final' => [['initial' => 2, 'transitions' => [['from' => 0, 'to' => 1, 'label' => 'Go']]], 'starting state cannot also be a final'],
        ];

        foreach ($cases as $label => [$override, $message]) {
            $response = $this->actingAs($admin)->post('/workflows', $this->payload($override));
            $response->assertSessionHasErrors();
            $errors = collect(session('errors')->all())->implode(' | ');
            $this->assertStringContainsString($message, $errors, $label);
        }

        $this->assertSame(0, Workflow::count());
    }

    public function test_names_and_state_names_must_be_unique(): void
    {
        $admin = User::factory()->admin()->create();
        $this->makeWorkflow('Approvals');

        $this->actingAs($admin)->post('/workflows', $this->payload(['name' => 'Approvals']))->assertSessionHasErrors('name');
        $this->actingAs($admin)->post('/workflows', $this->payload(['states' => [['name' => 'Same'], ['name' => 'same', 'is_final' => '1']]]))
            ->assertSessionHasErrors('states.0.name');
        $this->assertSame(1, Workflow::count());
    }

    public function test_a_workflow_needs_two_states_and_one_transition(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/workflows', $this->payload(['states' => [['name' => 'Only']], 'transitions' => []]))
            ->assertSessionHasErrors(['states', 'transitions']);
    }

    public function test_the_builder_page_renders(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/workflows/create')->assertOk()->assertSee('Allowed transitions');
    }
}
