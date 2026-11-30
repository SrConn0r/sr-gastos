<?php

namespace App\Http\Requests;

use App\Enums\Currency;
use App\Models\Debt;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DebtRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Debt|null $debt */
        $debt = $this->route('debt');
        // The amount can't drop below what has already been paid back.
        $paid = (float) $debt?->payments()->sum('amount');

        return [
            'person' => ['required', 'string', 'max:255'],
            'concept' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:'.max(0.01, $paid), 'max:9999999999'],
            'currency' => ['required', Rule::enum(Currency::class)],
            'date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['amount.min' => 'El monto no puede ser menor a lo ya abonado.'];
    }
}
