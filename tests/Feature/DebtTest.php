<?php

use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2026-11-30 12:00:00');
    $this->actingAs(User::factory()->create());
});

it('creates a debt', function () {
    $this->post(route('debts.store'), [
        'person' => 'Juan', 'concept' => 'Préstamo', 'amount' => 300000, 'currency' => 'COP', 'date' => '2026-11-15',
    ])->assertSessionHasNoErrors();

    expect(Debt::sole())->person->toBe('Juan')->amount->toBe('300000.00')->note->toBeNull();
});

it('tracks partial payments until the debt is settled', function () {
    $debt = Debt::factory()->create(['amount' => 300000]);
    Debt::factory()->create(['amount' => 20, 'currency' => 'USD']);

    $this->post(route('debts.payments.store', $debt), ['amount' => 100000, 'date' => '2026-11-20'])->assertSessionHasNoErrors();

    $this->get(route('debts.index'))->assertInertia(fn (Assert $page) => $page
        ->component('debts/index')
        ->where('debts.1.paid', 100000)
        ->where('debts.1.remaining', 200000)
        ->where('pendingTotals', [['currency' => 'COP', 'total' => 200000], ['currency' => 'USD', 'total' => 20]])
    );

    $this->post(route('debts.payments.store', $debt), ['amount' => 200000.01, 'date' => '2026-11-30'])->assertSessionHasErrors('amount');
    $this->post(route('debts.payments.store', $debt), ['amount' => 200000, 'date' => '2026-11-30'])->assertSessionHasNoErrors();

    expect($debt->remaining())->toBe(0.0);
});

it('rejects future payments and amounts below what was paid', function () {
    $debt = Debt::factory()->create(['amount' => 100]);
    $debt->payments()->create(['amount' => 60, 'date' => '2026-11-10']);

    $this->post(route('debts.payments.store', $debt), ['amount' => 10, 'date' => '2026-12-01'])->assertSessionHasErrors('date');
    $this->put(route('debts.update', $debt), [...$debt->only('person', 'concept'), 'currency' => 'COP', 'date' => '2026-11-01', 'amount' => 50])
        ->assertSessionHasErrors('amount');
});

it('deletes payments and debts with their payments', function () {
    $debt = Debt::factory()->create();
    $payment = $debt->payments()->create(['amount' => 10, 'date' => '2026-11-10']);
    $debt->payments()->create(['amount' => 20, 'date' => '2026-11-11']);

    $this->delete(route('debt-payments.destroy', $payment))->assertSessionHasNoErrors();
    expect(DebtPayment::count())->toBe(1);

    $this->delete(route('debts.destroy', $debt))->assertSessionHasNoErrors();
    expect(Debt::count())->toBe(0)->and(DebtPayment::count())->toBe(0);
});
