import { Form, router } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { ListLabel } from '@/components/list-row';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { CURRENCIES, formatDate, formatMoney } from '@/lib/utils';
import { destroy as destroyPayment } from '@/routes/debt-payments';
import { store, update } from '@/routes/debts';
import { store as storePayment } from '@/routes/debts/payments';
import type { Debt } from '@/types';

type Props = {
    debt?: Debt;
    trigger: ReactNode;
    /** Extra actions under the form, e.g. a delete button. */
    footer?: ReactNode;
};

export function DebtDialog({ debt, trigger, footer }: Props) {
    const [open, setOpen] = useState(false);
    const today = new Date().toLocaleDateString('en-CA');

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent className="max-h-[90dvh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>
                        {debt ? debt.person : 'Nueva deuda'}
                    </DialogTitle>
                </DialogHeader>

                {debt && <Payments debt={debt} today={today} />}

                <Form
                    {...(debt ? update.form(debt.id) : store.form())}
                    options={{ preserveScroll: true }}
                    onSuccess={() => !debt && setOpen(false)}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            {debt && <ListLabel>Datos de la deuda</ListLabel>}
                            <div className="grid gap-2">
                                <Label htmlFor="person">¿Quién te debe?</Label>
                                <Input
                                    id="person"
                                    name="person"
                                    required
                                    placeholder="Juan"
                                    defaultValue={debt?.person}
                                />
                                <InputError message={errors.person} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="concept">Concepto</Label>
                                <Input
                                    id="concept"
                                    name="concept"
                                    required
                                    placeholder="Préstamo para el arriendo"
                                    defaultValue={debt?.concept}
                                />
                                <InputError message={errors.concept} />
                            </div>

                            <div className="grid grid-cols-[1fr_7rem] gap-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="amount">Monto</Label>
                                    <Input
                                        id="amount"
                                        name="amount"
                                        type="number"
                                        inputMode="decimal"
                                        step="0.01"
                                        min="0.01"
                                        required
                                        defaultValue={debt?.amount}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="currency">Moneda</Label>
                                    <Select
                                        name="currency"
                                        defaultValue={debt?.currency ?? 'COP'}
                                    >
                                        <SelectTrigger
                                            id="currency"
                                            className="w-full"
                                        >
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {CURRENCIES.map((code) => (
                                                <SelectItem
                                                    key={code}
                                                    value={code}
                                                >
                                                    {code}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                                <InputError
                                    className="col-span-2"
                                    message={errors.amount ?? errors.currency}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="date">Fecha</Label>
                                <Input
                                    id="date"
                                    name="date"
                                    type="date"
                                    required
                                    defaultValue={debt?.date ?? today}
                                />
                                <InputError message={errors.date} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="note">Nota (opcional)</Label>
                                <Input
                                    id="note"
                                    name="note"
                                    defaultValue={debt?.note ?? ''}
                                />
                                <InputError message={errors.note} />
                            </div>

                            <Button
                                type="submit"
                                className="w-full"
                                variant={debt ? 'outline' : 'default'}
                                disabled={processing}
                            >
                                {processing && <Spinner />}
                                Guardar
                            </Button>
                        </>
                    )}
                </Form>
                {footer}
            </DialogContent>
        </Dialog>
    );
}

/** Balance, the form to record a payment and the list of past ones. */
function Payments({ debt, today }: { debt: Debt; today: string }) {
    return (
        <div className="space-y-3">
            <div className="rounded-lg bg-accent p-3 text-accent-foreground">
                <p className="text-sm">{debt.concept}</p>
                <p className="text-2xl font-bold tabular-nums">
                    {formatMoney(debt.remaining, debt.currency)}
                </p>
                <p className="text-sm">
                    pendiente de {formatMoney(debt.amount, debt.currency)}
                </p>
            </div>

            {debt.remaining > 0 && (
                <Form
                    {...storePayment.form(debt.id)}
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                    className="space-y-2"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid grid-cols-[1fr_1fr_auto] items-end gap-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="payment_amount">
                                        Abono
                                    </Label>
                                    <Input
                                        id="payment_amount"
                                        name="amount"
                                        type="number"
                                        inputMode="decimal"
                                        step="0.01"
                                        min="0.01"
                                        max={debt.remaining}
                                        required
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="payment_date">Fecha</Label>
                                    <Input
                                        id="payment_date"
                                        name="date"
                                        type="date"
                                        required
                                        max={today}
                                        defaultValue={today}
                                    />
                                </div>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Abonar
                                </Button>
                            </div>
                            <InputError
                                message={errors.amount ?? errors.date}
                            />
                        </>
                    )}
                </Form>
            )}

            {debt.payments.length > 0 && (
                <ul className="divide-y rounded-lg border">
                    {debt.payments.map((payment) => (
                        <li
                            key={payment.id}
                            className="flex items-center justify-between gap-2 py-1 pr-1 pl-3 text-sm"
                        >
                            <span className="text-muted-foreground">
                                {formatDate(payment.date)}
                            </span>
                            <span className="ml-auto font-semibold tabular-nums">
                                {formatMoney(payment.amount, debt.currency)}
                            </span>
                            <Button
                                variant="ghost"
                                size="icon"
                                aria-label="Eliminar abono"
                                onClick={() =>
                                    router.delete(
                                        destroyPayment.url(payment.id),
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                <Trash2 />
                            </Button>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}
