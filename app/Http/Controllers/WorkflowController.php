<?php

namespace App\Http\Controllers;

use App\Actions\CreateWorkflow;
use App\Http\Requests\StoreWorkflowRequest;
use App\Models\Workflow;
use App\Models\WorkflowState;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WorkflowController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Workflow::class);

        return view('workflows.index', [
            'workflows' => Workflow::query()->withCount(['states', 'transitions', 'requests'])->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Workflow::class);

        return view('workflows.create', ['colors' => WorkflowState::COLORS]);
    }

    public function store(StoreWorkflowRequest $request, CreateWorkflow $action): RedirectResponse
    {
        $workflow = $action->execute(...$request->payload());

        return redirect()->route('workflows.show', $workflow)->with('status', "Workflow \"{$workflow->name}\" created.");
    }

    public function show(Workflow $workflow): View
    {
        Gate::authorize('view', $workflow);

        $workflow->load(['states.outgoing.to', 'transitions']);
        $workflow->loadCount('requests');

        return view('workflows.show', ['workflow' => $workflow]);
    }
}
