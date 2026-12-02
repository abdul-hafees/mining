<?php

namespace App\Http\Requests;

use App\Rules\StratumUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMinerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->name) ? trim($this->name) : $this->name,
            'ip_address' => is_string($this->ip_address) ? trim($this->ip_address) : $this->ip_address,
            'worker_name' => is_string($this->worker_name) ? trim($this->worker_name) : $this->worker_name,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('miners', 'name')->where('user_id', $this->user()->id),
            ],
            'ip_address' => ['required', 'ip'],
            'pool_url' => ['required', 'string', new StratumUrl],
            'worker_name' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'You already have a miner with this name.',
            'worker_name.regex' => 'The worker name may only contain letters, numbers, dots, dashes and underscores.',
        ];
    }
}
