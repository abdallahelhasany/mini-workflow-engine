<?php

namespace App\Http\Controllers;

use App\Actions\CreateRequest;
use App\Actions\TransitionRequest;
use App\Exceptions\TransitionException;
use App\Http\Requests\StoreRequestRequest;
use App\Http\Requests\TransitionRequestRequest;
use App\Models\Workflow;
use App\Models\WorkflowRequest;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RequestController extends Controller
{
    public function index(Request $http): View
    {
        Gate::authorize('viewAny', WorkflowRequest::class);

        $requests = WorkflowRequest::query()
            ->with(['workflow', 'currentState', 'creator'])
            ->when($http->integer('workflow'), fn ($q, $id) => $q->where('workflow_id', $id))
            ->when($http->integer('state'), fn ($q, $id) => $q->where('current_state_id', $id))
            ->when($http->string('q')->trim()->toString(), fn ($q, $term) => $q->where(function ($q) use ($term) {
                $q->where('title', 'like', "%{$term}%")->orWhere('reference', 'like', "%{$term}%");
            }))
            ->latest('updated_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $workflows = Workflow::query()->with('states')->orderBy('name')->get();

        return view('requests.index', [
            'requests' => $requests,
            'workflows' => $workflows,
            'states' => $http->integer('workflow') ? $workflows->firstWhere('id', $http->integer('workflow'))?->states ?? collect() : collect(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', WorkflowRequest::class);

        return view('requests.create', ['workflows' => Workflow::query()->where('is_active', true)->orderBy('name')->get()]);
    }

    public function store(StoreRequestRequest $http, CreateRequest $action): RedirectResponse
    {
        $workflow = Workflow::findOrFail($http->integer('workflow_id'));
        $request = $action->execute($workflow, $http->user(), $http->string('title')->toString(), $http->input('description'));

        return redirect()->route('requests.show', $request)->with('status', "{$request->reference} created in \"{$request->currentState->name}\".");
    }

    public function show(WorkflowRequest $workflowRequest): View
    {
        Gate::authorize('view', $workflowRequest);

        $workflowRequest->load(['workflow.states', 'currentState', 'creator', 'logs.toState', 'logs.fromState']);

        $allowed = $workflowRequest->availableTransitions();
        $allowedIds = $allowed->pluck('to_state_id')->all();

        return view('requests.show', [
            'req' => $workflowRequest,
            'allowed' => $allowed,
            'otherStates' => $workflowRequest->workflow->states
                ->where('id', '!=', $workflowRequest->current_state_id)
                ->reject(fn ($s) => in_array($s->id, $allowedIds, true)),
        ]);
    }

    public function transition(TransitionRequestRequest $http, WorkflowRequest $workflowRequest, TransitionRequest $action): RedirectResponse
    {
        try {
            $log = $action->execute(
                $workflowRequest,
                $http->integer('to_state_id'),
                $http->user(),
                $http->input('comment'),
                $http->filled('expected_state_id') ? $http->integer('expected_state_id') : null,
            );
        } catch (TransitionException $e) {
            return redirect()->route('requests.show', $workflowRequest)
                ->with('transition_error', $e->getMessage())
                ->withInput($http->only('comment'));
        }

        return redirect()->route('requests.show', $workflowRequest)
            ->with('status', "Moved from \"{$log->from_state_name}\" to \"{$log->to_state_name}\".");
    }
}
