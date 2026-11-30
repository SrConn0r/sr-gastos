<?php

namespace App\Http\Controllers;

use App\Enums\CategoryType;
use App\Enums\Currency;
use App\Models\Category;
use App\Models\RecurringExpense;
use App\Models\Transaction;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        // Currencies are never mixed or converted: charts show one at a time.
        $currency = Currency::tryFrom((string) $request->query('currency')) ?? Currency::COP;
        // Reports follow pay periods (e.g. the 30th to the 29th), not calendar months.
        $user = $request->user();
        $periodStart = $user->payPeriodStart(CarbonImmutable::today());
        $periodEnd = $user->paydayIn($periodStart->startOfMonth()->addMonth())->subDay();
        $firstStart = $user->paydayIn($periodStart->startOfMonth()->subMonths(11));

        // ponytail: aggregates a year of rows in PHP; move to SQL GROUP BY if volume grows past a household.
        $transactions = Transaction::with(['category:id,name,type', 'account:id,name'])
            ->whereBetween('date', [$firstStart->toDateString(), $periodEnd->toDateString()])
            ->get();

        $sum = fn (Collection $items, CategoryType $type): float => (float) $items
            ->filter(fn (Transaction $t) => $t->category->type === $type)
            ->sum('amount');

        $month = $transactions->filter(fn (Transaction $t) => $t->date->toDateString() >= $periodStart->toDateString());

        $totals = collect(Currency::cases())
            ->map(function (Currency $code) use ($month, $sum) {
                $items = $month->where('currency', $code);
                $income = $sum($items, CategoryType::Income);
                $expense = $sum($items, CategoryType::Expense);

                return $items->isEmpty() ? null : [
                    'currency' => $code->value,
                    'income' => $income,
                    'expense' => $expense,
                    'balance' => $income - $expense,
                ];
            })
            ->filter()
            ->values();

        $budgets = Category::where('type', CategoryType::Expense)
            ->whereNotNull('budget')
            ->orderBy('name')
            ->get()
            ->map(fn (Category $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'budget' => (float) $category->budget,
                'currency' => $category->budget_currency->value,
                'spent' => (float) $month
                    ->where('category_id', $category->id)
                    ->where('currency', $category->budget_currency)
                    ->sum('amount'),
            ]);

        // One row per account and currency: an account without movements this month is left out.
        $byAccount = $month
            ->groupBy(fn (Transaction $t) => ($t->account_id ?? 0).'|'.$t->currency->value)
            ->map(function (Collection $items) use ($sum) {
                $first = $items->first();

                return [
                    'name' => $first->account->name ?? 'Sin cuenta',
                    'currency' => $first->currency->value,
                    'income' => $sum($items, CategoryType::Income),
                    'expense' => $sum($items, CategoryType::Expense),
                ];
            })
            ->sortBy(fn (array $row) => [$row['name'] === 'Sin cuenta', $row['name'], $row['currency']])
            ->values();

        $inCurrency = $transactions->where('currency', $currency);

        $expensesByCategory = $inCurrency
            ->filter(fn (Transaction $t) => $t->date->toDateString() >= $periodStart->toDateString() && $t->category->type === CategoryType::Expense)
            ->groupBy('category.name')
            ->map(fn (Collection $items, string $name) => ['category' => $name, 'total' => (float) $items->sum('amount')])
            ->sortByDesc('total')
            ->values();

        // A period is named after the month holding most of it: 30 Nov – 29 Dec is December.
        $label = fn (CarbonImmutable $start): string => $start->addDays(15)->format('Y-m');
        $byPeriod = $inCurrency->groupBy(fn (Transaction $t) => $label($user->payPeriodStart(CarbonImmutable::parse($t->date))));
        $monthly = collect(range(11, 0))->map(function (int $periodsAgo) use ($user, $periodStart, $byPeriod, $label, $sum) {
            $key = $label($user->paydayIn($periodStart->startOfMonth()->subMonths($periodsAgo)));
            $items = $byPeriod->get($key, collect());

            return [
                'month' => $key,
                'income' => $sum($items, CategoryType::Income),
                'expense' => $sum($items, CategoryType::Expense),
            ];
        });

        // Active bills and subscriptions due this month without a payment recorded this month.
        $pending = RecurringExpense::where('active', true)
            ->withMax('transactions as last_paid_on', 'date')
            ->get()
            ->filter(fn (RecurringExpense $item) => in_array($item->status(), ['pending', 'overdue'], true))
            ->map(fn (RecurringExpense $item) => [
                ...$item->toArray(),
                'due_date' => $item->dueDateIn(CarbonImmutable::today()->startOfMonth())?->toDateString(),
                'overdue' => $item->status() === 'overdue',
            ])
            ->sortBy('due_date')
            ->values();

        return Inertia::render('dashboard', [
            'currency' => $currency->value,
            'period' => ['start' => $periodStart->toDateString(), 'end' => $periodEnd->toDateString()],
            'totals' => $totals,
            'budgets' => $budgets,
            'byAccount' => $byAccount,
            'expensesByCategory' => $expensesByCategory,
            'monthly' => $monthly,
            'pending' => $pending,
            'categories' => Category::where('type', CategoryType::Expense)->orderBy('name')->get(['id', 'name', 'type']),
        ]);
    }
}
