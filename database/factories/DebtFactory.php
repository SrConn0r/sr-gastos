<?php

namespace Database\Factories;

use App\Models\Debt;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Debt>
 */
class DebtFactory extends Factory
{
    public function definition(): array
    {
        return [
            'person' => fake()->firstName(),
            'concept' => 'Préstamo',
            'amount' => 100000,
            'currency' => 'COP',
            'date' => '2026-11-01',
            'note' => null,
        ];
    }
}
