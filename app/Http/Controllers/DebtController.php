<?php

namespace App\Http\Controllers;

use App\Enums\Currency;
use App\Http\Requests\DebtRequest;
use App\Models\Debt;
use App\Models\DebtPayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DebtController extends Controller
{
    public function index(): Response
    {
        $debts = Debt::with(['payments' => fn ($query) => $query->orderByDesc('date')->orderByDesc('id')])
            ->latest('date')
            ->latest('id')
            ->get()
            ->map(function (Debt $debt) {
                $paid = (float) $debt->payments->sum('amount');

                return [...$debt->toArray(), 'paid' => $paid, 'remaining' => round((float) $debt->amount - $paid, 2)];
            });

        return Inertia::render('debts/index', [
            'debts' => $debts,
            'pendingTotals' => collect(Currency::cases())
                ->map(fn (Currency $code) => [
                    'currency' => $code->value,
                    'total' => round($debts->where('currency', $code->value)->where('remaining', '>', 0)->sum('remaining'), 2),
                ])
                ->where('total', '>', 0)
                ->values(),
        ]);
    }

    public function store(DebtRequest $request): RedirectResponse
    {
        Debt::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Deuda guardada.']);

        return back();
    }

    public function update(DebtRequest $request, Debt $debt): RedirectResponse
    {
        $debt->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Deuda actualizada.']);

        return back();
    }

    public function destroy(Debt $debt): RedirectResponse
    {
        $debt->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Deuda eliminada.']);

        return back();
    }

    public function storePayment(Request $request, Debt $debt): RedirectResponse
    {
        $debt->payments()->create($request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:'.$debt->remaining()],
            'date' => ['required', 'date', 'before_or_equal:today'],
        ], ['amount.max' => 'El abono no puede superar lo que falta por pagar.']));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Abono registrado.']);

        return back();
    }

    public function destroyPayment(DebtPayment $debtPayment): RedirectResponse
    {
        $debtPayment->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Abono eliminado.']);

        return back();
    }
}
