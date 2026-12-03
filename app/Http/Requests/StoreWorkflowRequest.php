<?php

namespace App\Http\Requests;

use App\Models\Workflow;
use App\Models\WorkflowState;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorkflowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Workflow::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120', Rule::unique('workflows', 'name')],
            'description' => ['nullable', 'string', 'max:1000'],
            'states' => ['required', 'array', 'min:2', 'max:20'],
            'states.*.name' => ['required', 'string', 'max:80', 'distinct:ignore_case'],
            'states.*.color' => ['nullable', Rule::in(WorkflowState::COLORS)],
            'states.*.is_final' => ['nullable', 'boolean'],
            'initial' => ['required', 'integer'],
            'transitions' => ['required', 'array', 'min:1', 'max:80'],
            'transitions.*.from' => ['required', 'integer'],
            'transitions.*.to' => ['required', 'integer'],
            'transitions.*.label' => ['required', 'string', 'max:80'],
            'transitions.*.requires_comment' => ['nullable', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $states = array_values($this->input('states', []));
            $count = count($states);
            $initial = (int) $this->input('initial');

            if ($initial < 0 || $initial >= $count) {
                $v->errors()->add('initial', 'Choose which state a new request starts in.');

                return;
            }
            if (! collect($states)->contains(fn ($s) => (bool) ($s['is_final'] ?? false))) {
                $v->errors()->add('states', 'Mark at least one state as final.');
            }
            if ((bool) ($states[$initial]['is_final'] ?? false)) {
                $v->errors()->add('initial', 'The starting state cannot also be a final state.');
            }

            $seen = [];
            foreach (array_values($this->input('transitions', [])) as $i => $t) {
                $from = (int) $t['from'];
                $to = (int) $t['to'];
                $row = $i + 1;

                if ($from < 0 || $from >= $count || $to < 0 || $to >= $count) {
                    $v->errors()->add('transitions', "Transition {$row} points to a state that does not exist.");

                    continue;
                }
                if ($from === $to) {
                    $v->errors()->add('transitions', "Transition {$row} starts and ends in the same state.");
                }
                if ((bool) ($states[$from]['is_final'] ?? false)) {
                    $v->errors()->add('transitions', "Transition {$row} leaves a final state; final states cannot be left.");
                }
                if (isset($seen["{$from}-{$to}"])) {
                    $v->errors()->add('transitions', "Transition {$row} duplicates an earlier one.");
                }
                $seen["{$from}-{$to}"] = true;
            }
        });
    }

    /** Normalised payload for the CreateWorkflow action. */
    public function payload(): array
    {
        $data = $this->validated();

        return [
            $data['name'],
            $data['description'] ?? null,
            array_values($data['states']),
            (int) $data['initial'],
            array_map(fn ($t) => [
                'from' => (int) $t['from'],
                'to' => (int) $t['to'],
                'label' => $t['label'],
                'requires_comment' => (bool) ($t['requires_comment'] ?? false),
            ], array_values($data['transitions'])),
        ];
    }
}
