<?php

namespace App\Actions;

use App\Models\Workflow;
use App\Models\WorkflowState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateWorkflow
{
    /**
     * @param  array<int, array{name:string,color?:string,is_final?:bool}>  $states  ordered; the one flagged by $initialIndex is the entry state
     * @param  array<int, array{from:int,to:int,label:string,requires_comment?:bool}>  $transitions  from/to are indexes into $states
     */
    public function execute(string $name, ?string $description, array $states, int $initialIndex, array $transitions): Workflow
    {
        return DB::transaction(function () use ($name, $description, $states, $initialIndex, $transitions) {
            $workflow = Workflow::create([
                'name' => $name,
                'slug' => $this->uniqueSlug($name),
                'description' => $description,
            ]);

            $created = [];
            foreach (array_values($states) as $i => $state) {
                $created[$i] = WorkflowState::create([
                    'workflow_id' => $workflow->id,
                    'name' => trim($state['name']),
                    'color' => $state['color'] ?? 'slate',
                    'is_initial' => $i === $initialIndex,
                    'is_final' => (bool) ($state['is_final'] ?? false),
                    'position' => $i,
                ]);
            }

            foreach ($transitions as $t) {
                $workflow->transitions()->create([
                    'from_state_id' => $created[$t['from']]->id,
                    'to_state_id' => $created[$t['to']]->id,
                    'label' => trim($t['label']),
                    'requires_comment' => (bool) ($t['requires_comment'] ?? false),
                ]);
            }

            return $workflow->load('states', 'transitions');
        });
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'workflow';
        $slug = $base;
        $n = 2;
        while (Workflow::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }
}
