<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransitionRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('transition', $this->route('workflowRequest')) ?? false;
    }

    public function rules(): array
    {
        return [
            'to_state_id' => ['required', 'integer'],
            'expected_state_id' => ['nullable', 'integer'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
