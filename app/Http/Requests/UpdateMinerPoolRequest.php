<?php

namespace App\Http\Requests;

use App\Models\Miner;
use App\Rules\StratumUrl;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateMinerPoolRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('update', $this->miner());
    }

    public function rules(): array
    {
        return [
            'pool_url' => ['required', 'string', new StratumUrl],
        ];
    }

    public function miner(): Miner
    {
        return $this->route('miner');
    }
}
