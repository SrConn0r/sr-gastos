<?php

namespace App\Models;

use App\Enums\Currency;
use Database\Factories\DebtFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Money someone owes; it is settled once its payments add up to the amount.
 *
 * @property int $id
 * @property string $person
 * @property string $concept
 * @property string $amount
 * @property Currency $currency
 * @property Carbon $date
 * @property string|null $note
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['person', 'concept', 'amount', 'currency', 'date', 'note'])]
class Debt extends Model
{
    /** @use HasFactory<DebtFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'currency' => Currency::class,
            'date' => 'date:Y-m-d',
        ];
    }

    /** @return HasMany<DebtPayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(DebtPayment::class);
    }

    /** What is still owed. */
    public function remaining(): float
    {
        return round((float) $this->amount - (float) $this->payments()->sum('amount'), 2);
    }
}
