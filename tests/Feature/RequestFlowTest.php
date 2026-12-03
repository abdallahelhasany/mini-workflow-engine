<?php

namespace Tests\Feature;

use App\Actions\TransitionRequest;
use App\Exceptions\TransitionException;
use App\Models\User;
use App\Models\WorkflowRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\Concerns\BuildsWorkflows;
use Tests\TestCase;

class RequestFlowTest extends TestCase
{
    use BuildsWorkflows, RefreshDatabase;

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/requests')->assertRedirect('/login');
        $this->get('/workflows')->assertRedirect('/login');
    }

    public function test_login_works_and_bad_credentials_are_refused(): void
    {
        $user = User::factory()->create(['email' => 'a@example.com']);

        $this->post('/login', ['email' => 'a@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => 'a@example.com', 'password' => 'password'])->assertRedirect('/requests');
        $this->assertAuthenticatedAs($user);
    }

    public function test_an_operator_can_create_a_request_through_the_form(): void
    {
        $workflow = $this->makeWorkflow();
        $operator = User::factory()->create();

        $response = $this->actingAs($operator)->post('/requests', [
            'workflow_id' => $workflow->id,
            'title' => 'New monitor',
            'description' => '27 inch',
        ]);

        $request = WorkflowRequest::sole();
        $response->assertRedirect(route('requests.show', $request));
        $this->assertSame('Draft', $request->currentState->name);
        $this->assertSame($operator->id, $request->created_by);
        $this->assertSame(1, $request->logs()->count());
    }

    public function test_request_creation_is_validated(): void
    {
        $operator = User::factory()->create();

        $this->actingAs($operator)->post('/requests', ['title' => ''])->assertSessionHasErrors(['workflow_id', 'title']);
        $this->assertSame(0, WorkflowRequest::count());
    }

    public function test_an_operator_moves_a_request_and_sees_it_on_the_timeline(): void
    {
        $workflow = $this->makeWorkflow();
        $request = $this->makeRequest($workflow);
        $operator = User::factory()->create(['name' => 'Omar Haddad']);

        $this->actingAs($operator)->post("/requests/{$request->id}/transition", [
            'to_state_id' => $this->stateId($workflow, 'Review'),
            'expected_state_id' => $this->stateId($workflow, 'Draft'),
            'comment' => 'Over to you',
        ])->assertRedirect(route('requests.show', $request))->assertSessionHas('status');

        $this->actingAs($operator)->get("/requests/{$request->id}")
            ->assertOk()
            ->assertSeeInOrder(['Timeline', 'Draft', 'Review', 'by Omar Haddad', 'Over to you']);
    }

    public function test_a_forbidden_move_through_the_form_shows_an_error_and_changes_nothing(): void
    {
        $workflow = $this->makeWorkflow();
        $request = $this->makeRequest($workflow);
        $operator = User::factory()->create();

        $this->actingAs($operator)->from("/requests/{$request->id}")
            ->post("/requests/{$request->id}/transition", [
                'to_state_id' => $this->stateId($workflow, 'Approved'),
                'expected_state_id' => $this->stateId($workflow, 'Draft'),
            ])
            ->assertRedirect(route('requests.show', $request))
            ->assertSessionHas('transition_error');

        $this->actingAs($operator)->get("/requests/{$request->id}")->assertSee('Transition rejected')->assertSee('does not allow moving');
        $this->assertSame('Draft', $request->fresh()->currentState->name);
        $this->assertSame(1, $request->logs()->count());
    }

    public function test_a_stale_form_submission_is_refused_with_a_clear_message(): void
    {
        $workflow = $this->makeWorkflow();
        $request = $this->makeRequest($workflow);
        $operator = User::factory()->create();
        $draft = $this->stateId($workflow, 'Draft');

        // Someone else moves the request after this user opened the page.
        app(TransitionRequest::class)->execute($request, $this->stateId($workflow, 'Review'), User::factory()->create());

        $this->actingAs($operator)->post("/requests/{$request->id}/transition", [
            'to_state_id' => $this->stateId($workflow, 'Cancelled'),
            'expected_state_id' => $draft,
        ])->assertSessionHas('transition_error', fn ($m) => str_contains($m, 'just been moved') && str_contains($m, '"Review"'));

        $this->assertSame('Review', $request->fresh()->currentState->name);
        $this->assertSame(2, $request->logs()->count());
    }

    public function test_transition_errors_render_as_json_with_the_right_status_codes(): void
    {
        $json = fn (TransitionException $e) => $e->render(Request::create('/x', 'POST', [], [], [], ['HTTP_ACCEPT' => 'application/json']));

        $notAllowed = $json(TransitionException::notAllowed('Flow', 'A', 'B'));
        $this->assertSame(422, $notAllowed->getStatusCode());
        $this->assertSame('not_allowed', $notAllowed->getData(true)['reason']);

        $stale = $json(TransitionException::stale('B'));
        $this->assertSame(409, $stale->getStatusCode());
        $this->assertSame('stale', $stale->getData(true)['reason']);
    }

    public function test_a_viewer_can_read_but_not_create_or_move(): void
    {
        $workflow = $this->makeWorkflow();
        $request = $this->makeRequest($workflow);
        $viewer = User::factory()->viewer()->create();

        $this->actingAs($viewer)->get('/requests')->assertOk();
        $this->actingAs($viewer)->get("/requests/{$request->id}")->assertOk()->assertDontSee('Move request');
        $this->actingAs($viewer)->get('/requests/create')->assertForbidden();
        $this->actingAs($viewer)->post('/requests', ['workflow_id' => $workflow->id, 'title' => 'x'])->assertForbidden();
        $this->actingAs($viewer)->post("/requests/{$request->id}/transition", ['to_state_id' => $this->stateId($workflow, 'Review')])->assertForbidden();

        $this->assertSame('Draft', $request->fresh()->currentState->name);
        $this->assertSame(1, $request->logs()->count());
    }

    public function test_the_list_can_be_filtered_by_workflow_state_and_text(): void
    {
        $a = $this->makeWorkflow('Alpha');
        $b = $this->makeWorkflow('Beta');
        $user = User::factory()->create();
        $r1 = $this->makeRequest($a, $user);
        $r2 = $this->makeRequest($b, $user);
        $r2->forceFill(['title' => 'Unique pineapple order'])->save();
        app(TransitionRequest::class)->execute($r1, $this->stateId($a, 'Review'), $user);

        $this->actingAs($user)->get('/requests?workflow='.$b->id)->assertSee($r2->reference)->assertDontSee($r1->reference);
        $this->actingAs($user)->get('/requests?workflow='.$a->id.'&state='.$this->stateId($a, 'Review'))->assertSee($r1->reference)->assertDontSee($r2->reference);
        $this->actingAs($user)->get('/requests?q=pineapple')->assertSee($r2->reference)->assertDontSee($r1->reference);
    }
}
