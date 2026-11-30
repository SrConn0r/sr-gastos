<?php

use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->travelTo('2026-11-20 12:00:00'));

it('redirects guests to login', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

it('summarizes the current month per currency without mixing them', function () {
    $food = Category::factory()->create(['name' => 'Food', 'budget' => 100, 'budget_currency' => 'COP']);
    $salary = Category::factory()->income()->create(['name' => 'Salary']);

    Transaction::factory()->for($salary)->create(['amount' => 500, 'currency' => 'COP', 'date' => '2026-11-01']);
    Transaction::factory()->for($food)->create(['amount' => 80, 'currency' => 'COP', 'date' => '2026-11-10']);
    Transaction::factory()->for($food)->create(['amount' => 30, 'currency' => 'COP', 'date' => '2026-11-11']);
    Transaction::factory()->for($food)->create(['amount' => 20, 'currency' => 'USD', 'date' => '2026-11-12']);
    Transaction::factory()->for($food)->create(['amount' => 999, 'currency' => 'COP', 'date' => '2026-10-31']);

    $this->actingAs(User::factory()->create(['payday' => 1]))
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('currency', 'COP')
            ->where('totals', [
                ['currency' => 'COP', 'income' => 500, 'expense' => 110, 'balance' => 390],
                ['currency' => 'USD', 'income' => 0, 'expense' => 20, 'balance' => -20],
            ])
            ->where('budgets.0.spent', 110)
            ->where('expensesByCategory', [['category' => 'Food', 'total' => 110]])
            ->has('monthly', 12)
            ->where('monthly.10', ['month' => '2026-10', 'income' => 0, 'expense' => 999])
            ->where('monthly.11', ['month' => '2026-11', 'income' => 500, 'expense' => 110])
        );
});

it('draws the charts in the selected currency', function () {
    $food = Category::factory()->create(['name' => 'Food']);
    Transaction::factory()->for($food)->create(['amount' => 20, 'currency' => 'USD', 'date' => '2026-11-12']);
    Transaction::factory()->for($food)->create(['amount' => 80, 'currency' => 'COP', 'date' => '2026-11-12']);

    $this->actingAs(User::factory()->create(['payday' => 1]))
        ->get(route('dashboard', ['currency' => 'USD']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('currency', 'USD')
            ->where('expensesByCategory', [['category' => 'Food', 'total' => 20]])
        );
});

it('summarizes this month per account', function () {
    $bbva = Account::factory()->create(['name' => 'BBVA']);
    $food = Category::factory()->create();
    $salary = Category::factory()->income()->create();

    Transaction::factory()->for($salary)->create(['account_id' => $bbva->id, 'amount' => 500, 'currency' => 'COP', 'date' => '2026-11-02']);
    Transaction::factory()->for($food)->create(['account_id' => $bbva->id, 'amount' => 80, 'currency' => 'COP', 'date' => '2026-11-03']);
    Transaction::factory()->for($food)->create(['amount' => 20, 'currency' => 'USD', 'date' => '2026-11-04']);
    Transaction::factory()->for($food)->create(['account_id' => $bbva->id, 'amount' => 999, 'currency' => 'COP', 'date' => '2026-10-30']);

    $this->actingAs(User::factory()->create(['payday' => 1]))
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('byAccount', [
            ['name' => 'BBVA', 'currency' => 'COP', 'income' => 500, 'expense' => 80],
            ['name' => 'Sin cuenta', 'currency' => 'USD', 'income' => 0, 'expense' => 20],
        ]));
});

it('reports the pay period from the payday to the day before the next one', function () {
    $food = Category::factory()->create(['name' => 'Food']);

    foreach (['2026-10-29' => 1, '2026-10-30' => 10, '2026-11-20' => 100, '2026-09-30' => 1000] as $date => $amount) {
        Transaction::factory()->for($food)->create(['amount' => $amount, 'currency' => 'COP', 'date' => $date]);
    }

    $this->actingAs(User::factory()->create(['payday' => 30]))
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('period', ['start' => '2026-10-30', 'end' => '2026-11-29'])
            ->where('totals.0.expense', 110)
            ->where('monthly.11', ['month' => '2026-11', 'income' => 0, 'expense' => 110])
            ->where('monthly.10', ['month' => '2026-10', 'income' => 0, 'expense' => 1001])
        );
});

it('starts pay periods on the last day of months too short for the payday', function (string $date, string $start) {
    $user = User::factory()->make(['payday' => 30]);

    expect($user->payPeriodStart(CarbonImmutable::parse($date))->toDateString())->toBe($start);
})->with([
    'payday itself' => ['2026-11-30', '2026-11-30'],
    'day before payday' => ['2026-11-29', '2026-10-30'],
    'february payday' => ['2026-02-28', '2026-02-28'],
    'early march' => ['2026-03-05', '2026-02-28'],
    'new year' => ['2027-01-02', '2026-12-30'],
]);
