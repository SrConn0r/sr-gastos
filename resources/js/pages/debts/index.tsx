import { Head, router } from '@inertiajs/react';
import { HandCoins, Plus } from 'lucide-react';
import { ConfirmDelete } from '@/components/confirm-delete';
import { DebtDialog } from '@/components/debt-dialog';
import Heading from '@/components/heading';
import { ListLabel, ListRow } from '@/components/list-row';
import { Button } from '@/components/ui/button';
import { formatDate, formatMoney } from '@/lib/utils';
import { destroy, index } from '@/routes/debts';
import type { Currency, Debt } from '@/types';

type Props = {
    debts: Debt[];
    pendingTotals: { currency: Currency; total: number }[];
};

export default function Debts({ debts, pendingTotals }: Props) {
    const sections = [
        { title: 'Pendientes', items: debts.filter((d) => d.remaining > 0) },
        { title: 'Pagadas', items: debts.filter((d) => d.remaining <= 0) },
    ].filter((section) => section.items.length > 0);

    return (
        <>
            <Head title="Me deben" />
            <div className="mx-auto flex w-full max-w-3xl flex-col gap-4 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title="Me deben"
                        description="Dinero que prestaste y los abonos que te han hecho"
                    />
                    <DebtDialog
                        trigger={
                            <Button>
                                <Plus /> Nueva
                            </Button>
                        }
                    />
                </div>

                {pendingTotals.length > 0 && (
                    <section className="rounded-xl bg-primary p-6 text-primary-foreground">
                        <p className="text-sm font-semibold opacity-80">
                            Por cobrar
                        </p>
                        {pendingTotals.map((row, i) => (
                            <p
                                key={row.currency}
                                className={
                                    i === 0
                                        ? 'mt-1 text-4xl font-bold tracking-tight tabular-nums'
                                        : 'text-lg font-semibold tabular-nums opacity-80'
                                }
                            >
                                {formatMoney(row.total, row.currency)}
                            </p>
                        ))}
                    </section>
                )}

                {sections.map((section) => (
                    <section
                        key={section.title}
                        className="flex flex-col gap-2"
                    >
                        <ListLabel>{section.title}</ListLabel>
                        {section.items.map((debt) => (
                            <DebtDialog
                                key={debt.id}
                                debt={debt}
                                footer={
                                    <ConfirmDelete
                                        label="Eliminar deuda"
                                        description="Se eliminará la deuda junto con sus abonos."
                                        onConfirm={() =>
                                            router.delete(
                                                destroy.url(debt.id),
                                                { preserveScroll: true },
                                            )
                                        }
                                    />
                                }
                                trigger={
                                    <ListRow
                                        icon={<HandCoins />}
                                        title={debt.person}
                                        subtitle={[
                                            debt.concept,
                                            formatDate(debt.date),
                                            debt.paid > 0 &&
                                                debt.remaining > 0 &&
                                                `abonado ${formatMoney(debt.paid, debt.currency)}`,
                                        ]
                                            .filter(Boolean)
                                            .join(' · ')}
                                        value={
                                            <span className="font-semibold tabular-nums">
                                                {formatMoney(
                                                    debt.remaining > 0
                                                        ? debt.remaining
                                                        : debt.amount,
                                                    debt.currency,
                                                )}
                                            </span>
                                        }
                                    />
                                }
                            />
                        ))}
                    </section>
                ))}

                {debts.length === 0 && (
                    <p className="py-16 text-center text-muted-foreground">
                        Nadie te debe dinero. Cuando prestes algo, regístralo
                        aquí.
                    </p>
                )}
            </div>
        </>
    );
}

Debts.layout = {
    breadcrumbs: [{ title: 'Me deben', href: index() }],
};
