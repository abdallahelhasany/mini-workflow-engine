<?php

namespace App\Http\Requests;

use App\Models\WorkflowRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', WorkflowRequest::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'workflow_id' => ['required', Rule::exists('workflows', 'id')->where('is_active', true)],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:4000'],
        ];
    }
}
