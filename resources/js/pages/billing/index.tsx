import { ManageRoomsButton, RoomTabs } from '@/components/room-tabs';
import type { StationRoom } from '@/components/room-tabs';
import { index as billingIndex } from '@/routes/billing';
import HandOverController from '@/actions/App/Http/Controllers/HandOverController';
import { HandOverPanel } from '@/components/handover-panel';
import type { HandOverPatient } from '@/components/handover-panel';
import { VoidButton } from '@/components/void-button';
import { Form, Head, Link, router } from '@inertiajs/react';
import BillingController from '@/actions/App/Http/Controllers/BillingController';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

type Paginated<T> = {
    data: T[];
    links: PaginationLink[];
};

type Charge = {
    id: string;
    service: string;
    prescription_id: string | null;
    voidable: boolean;
    quantity: number;
    unit_price: string;
    total_amount: string;
    charged_at: string;
};

type ChargeGroup = {
    currency: string;
    charges: Charge[];
};

type PendingVisit = {
    id: string;
    started_at: string;
    emergency: boolean;
    waiting_for_lab: boolean;
    patient: {
        name: string;
        patient_number: string;
    };
    payer: {
        name: string;
        type: string;
    };
    charge_groups: ChargeGroup[];
};

type InvoiceItem = {
    id: string;
    description: string;
    quantity: number;
    unit_price: string;
    total_amount: string;
    status: string;
    voidable: boolean;
};

type Payment = {
    id: string;
    method: string;
    currency: string;
    amount: string;
    invoice_amount: string;
    paid_at: string;
    receipt_url: string;
};

type Invoice = {
    id: string;
    invoice_number: string;
    claim_id: string | null;
    currency: string;
    total_amount: string;
    paid_amount: string;
    balance: string;
    status: string;
    issued_at: string | null;
    patient: {
        name: string;
        patient_number: string;
    };
    payer: {
        name: string;
        type: string;
    };
    items: InvoiceItem[];
    payments: Payment[];
    payment_currencies: string[];
    payment_exchange_rates: Record<string, string>;
    payment_idempotency_key: string;
};

type CashShift = {
    id: string;
    status: 'open' | 'closed';
    opening_ssp: string;
    opening_usd: string;
    expected_ssp: string | null;
    expected_usd: string | null;
    counted_ssp: string | null;
    counted_usd: string | null;
    variance_ssp: string | null;
    variance_usd: string | null;
    opened_at: string;
    closed_at: string | null;
    opened_by: string | null;
    closed_by: string | null;
    notes: string | null;
};

function formatAmount(currency: string, amount: string): string {
    return `${currency} ${Number(amount).toLocaleString(undefined, {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    })}`;
}

function Pagination<T>({ page }: { page: Paginated<T> }) {
    if (page.links.length <= 3) {
        return null;
    }

    return (
        <nav aria-label="Pagination" className="flex flex-wrap gap-2">
            {page.links.map((link, index) => {
                const label = link.label
                    .replace('&laquo;', '‹')
                    .replace('&raquo;', '›');
                const className = `rounded-md border px-3 py-1.5 text-sm ${
                    link.active
                        ? 'border-primary bg-primary text-primary-foreground'
                        : 'border-input text-foreground'
                } ${link.url === null ? 'pointer-events-none opacity-50' : ''}`;

                return link.url === null ? (
                    <span key={`${label}-${index}`} className={className}>
                        {label}
                    </span>
                ) : (
                    <Link
                        key={`${label}-${index}`}
                        href={link.url}
                        className={className}
                        preserveScroll
                    >
                        {label}
                    </Link>
                );
            })}
        </nav>
    );
}

export default function BillingIndex({
    branchName,
    pendingVisits,
    invoices,
    canCreateInvoices,
    canTakePayments,
    activeShift,
    recentShifts,
    canOpenCashShift,
    canCloseCashShift,
    canVoid,
    patients,
    rooms,
    selectedRoomId,
    canManageRooms,
}: {
    rooms: StationRoom[];
    selectedRoomId: string | null;
    canManageRooms: boolean;
    patients: HandOverPatient[];
    canVoid: boolean;
    branchName: string;
    pendingVisits: Paginated<PendingVisit>;
    invoices: Paginated<Invoice>;
    canCreateInvoices: boolean;
    canTakePayments: boolean;
    activeShift: CashShift | null;
    recentShifts: CashShift[];
    canOpenCashShift: boolean;
    canCloseCashShift: boolean;
}) {
    return (
        <>
            <Head title="Billing" />

            <div className="grid gap-6">
                <header className="grid gap-1">
                    <h1 className="text-2xl font-semibold">Billing</h1>
                    <p className="text-sm text-muted-foreground">
                        {branchName} · Review visit charges, issue invoices, and
                        record payments.
                    </p>
                </header>

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <RoomTabs
                        label="Cashier rooms"
                        rooms={rooms}
                        selectedRoomId={selectedRoomId}
                        href={(room) =>
                            billingIndex(room ? { query: { room } } : undefined)
                        }
                    />
                    {canManageRooms && <ManageRoomsButton type="billing" />}
                </div>

                <HandOverPanel patients={patients} place="billing" />

                <section className="grid gap-4">
                    <div>
                        <h2 className="text-xl font-semibold">Cash shift</h2>
                        <p className="text-sm text-muted-foreground">
                            Count opening and closing cash in SSP and USD.
                        </p>
                    </div>

                    {activeShift ? (
                        <Card>
                            <CardHeader>
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div className="grid gap-1">
                                        <CardTitle>Shift open</CardTitle>
                                        <p className="text-sm text-muted-foreground">
                                            Opened{' '}
                                            {new Date(
                                                activeShift.opened_at,
                                            ).toLocaleString()}
                                            {activeShift.opened_by
                                                ? ` by ${activeShift.opened_by}`
                                                : ''}
                                        </p>
                                    </div>
                                    <Badge variant="default">Open</Badge>
                                </div>
                            </CardHeader>
                            <CardContent className="grid gap-4">
                                <div className="grid gap-1 text-sm sm:grid-cols-2">
                                    <p>
                                        Opening SSP:{' '}
                                        <strong>
                                            {formatAmount(
                                                'SSP',
                                                activeShift.opening_ssp,
                                            )}
                                        </strong>
                                    </p>
                                    <p>
                                        Opening USD:{' '}
                                        <strong>
                                            {formatAmount(
                                                'USD',
                                                activeShift.opening_usd,
                                            )}
                                        </strong>
                                    </p>
                                </div>

                                {canCloseCashShift ? (
                                    <Form
                                        {...BillingController.closeCashShift.form(
                                            activeShift.id,
                                        )}
                                        className="grid gap-3 border-t pt-4 sm:grid-cols-2"
                                    >
                                        {({ errors, processing }) => (
                                            <>
                                                <div className="grid gap-2">
                                                    <Label
                                                        htmlFor={`counted-ssp-${activeShift.id}`}
                                                    >
                                                        Counted SSP
                                                    </Label>
                                                    <Input
                                                        id={`counted-ssp-${activeShift.id}`}
                                                        name="counted_ssp"
                                                        type="number"
                                                        min="0"
                                                        step="0.01"
                                                        required
                                                    />
                                                    <InputError
                                                        message={
                                                            errors.counted_ssp ??
                                                            errors.counted
                                                        }
                                                    />
                                                </div>
                                                <div className="grid gap-2">
                                                    <Label
                                                        htmlFor={`counted-usd-${activeShift.id}`}
                                                    >
                                                        Counted USD
                                                    </Label>
                                                    <Input
                                                        id={`counted-usd-${activeShift.id}`}
                                                        name="counted_usd"
                                                        type="number"
                                                        min="0"
                                                        step="0.01"
                                                        required
                                                    />
                                                    <InputError
                                                        message={
                                                            errors.counted_usd
                                                        }
                                                    />
                                                </div>
                                                <div className="grid gap-2 sm:col-span-2">
                                                    <Label
                                                        htmlFor={`shift-close-notes-${activeShift.id}`}
                                                    >
                                                        Closing notes
                                                    </Label>
                                                    <Input
                                                        id={`shift-close-notes-${activeShift.id}`}
                                                        name="notes"
                                                        maxLength={2000}
                                                    />
                                                    <InputError
                                                        message={errors.notes}
                                                    />
                                                </div>
                                                <div className="sm:col-span-2">
                                                    <Button
                                                        disabled={processing}
                                                    >
                                                        {processing
                                                            ? 'Closing…'
                                                            : 'Close shift'}
                                                    </Button>
                                                </div>
                                            </>
                                        )}
                                    </Form>
                                ) : (
                                    <p className="border-t pt-3 text-sm text-muted-foreground">
                                        You do not have permission to close this
                                        cash shift.
                                    </p>
                                )}
                            </CardContent>
                        </Card>
                    ) : canOpenCashShift ? (
                        <Card>
                            <CardHeader>
                                <CardTitle>Open a cash shift</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <Form
                                    {...BillingController.openCashShift.form()}
                                    className="grid gap-3 sm:grid-cols-2"
                                >
                                    {({ errors, processing }) => (
                                        <>
                                            <div className="grid gap-2">
                                                <Label htmlFor="opening-ssp">
                                                    Opening SSP
                                                </Label>
                                                <Input
                                                    id="opening-ssp"
                                                    name="opening_ssp"
                                                    type="number"
                                                    min="0"
                                                    step="0.01"
                                                    defaultValue="0.00"
                                                    required
                                                />
                                                <InputError
                                                    message={
                                                        errors.opening_ssp ??
                                                        errors.opening
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label htmlFor="opening-usd">
                                                    Opening USD
                                                </Label>
                                                <Input
                                                    id="opening-usd"
                                                    name="opening_usd"
                                                    type="number"
                                                    min="0"
                                                    step="0.01"
                                                    defaultValue="0.00"
                                                    required
                                                />
                                                <InputError
                                                    message={errors.opening_usd}
                                                />
                                            </div>
                                            <div className="grid gap-2 sm:col-span-2">
                                                <Label htmlFor="shift-open-notes">
                                                    Opening notes
                                                </Label>
                                                <Input
                                                    id="shift-open-notes"
                                                    name="notes"
                                                    maxLength={2000}
                                                />
                                                <InputError
                                                    message={errors.notes}
                                                />
                                            </div>
                                            <div className="sm:col-span-2">
                                                <Button disabled={processing}>
                                                    {processing
                                                        ? 'Opening…'
                                                        : 'Open shift'}
                                                </Button>
                                            </div>
                                            <InputError
                                                message={errors.shift}
                                            />
                                        </>
                                    )}
                                </Form>
                            </CardContent>
                        </Card>
                    ) : (
                        <Card>
                            <CardContent className="py-6 text-sm text-muted-foreground">
                                No cash shift is open. You do not have
                                permission to open one.
                            </CardContent>
                        </Card>
                    )}

                    {recentShifts.length > 0 && (
                        <Card>
                            <CardHeader>
                                <CardTitle>Recent closed shifts</CardTitle>
                            </CardHeader>
                            <CardContent className="grid gap-3">
                                {recentShifts.map((shift) => (
                                    <div
                                        key={shift.id}
                                        className="grid gap-1 border-b pb-3 text-sm last:border-b-0 last:pb-0"
                                    >
                                        <p>
                                            Closed{' '}
                                            {shift.closed_at
                                                ? new Date(
                                                      shift.closed_at,
                                                  ).toLocaleString()
                                                : ''}
                                            {shift.closed_by
                                                ? ` by ${shift.closed_by}`
                                                : ''}
                                        </p>
                                        <p>
                                            SSP: counted{' '}
                                            {formatAmount(
                                                'SSP',
                                                shift.counted_ssp ?? '0.00',
                                            )}
                                            , expected{' '}
                                            {formatAmount(
                                                'SSP',
                                                shift.expected_ssp ?? '0.00',
                                            )}
                                            , variance{' '}
                                            {formatAmount(
                                                'SSP',
                                                shift.variance_ssp ?? '0.00',
                                            )}
                                        </p>
                                        <p>
                                            USD: counted{' '}
                                            {formatAmount(
                                                'USD',
                                                shift.counted_usd ?? '0.00',
                                            )}
                                            , expected{' '}
                                            {formatAmount(
                                                'USD',
                                                shift.expected_usd ?? '0.00',
                                            )}
                                            , variance{' '}
                                            {formatAmount(
                                                'USD',
                                                shift.variance_usd ?? '0.00',
                                            )}
                                        </p>
                                    </div>
                                ))}
                            </CardContent>
                        </Card>
                    )}
                </section>

                <section className="grid gap-4">
                    <div className="grid gap-1">
                        <h2 className="text-xl font-semibold">
                            Visits ready for invoicing
                        </h2>
                        <p className="text-sm text-muted-foreground">
                            Charges in different currencies are invoiced
                            separately.
                        </p>
                    </div>

                    {pendingVisits.data.length === 0 ? (
                        <Card>
                            <CardContent className="py-8 text-center text-sm text-muted-foreground">
                                There are no unbilled charges for this branch.
                            </CardContent>
                        </Card>
                    ) : (
                        <div className="grid gap-4">
                            {pendingVisits.data.map((visit) => (
                                <Card key={visit.id}>
                                    <CardHeader>
                                        <div className="flex flex-wrap items-start justify-between gap-3">
                                            <div className="grid gap-1">
                                                <CardTitle>
                                                    {visit.patient.name}
                                                </CardTitle>
                                                <p className="text-sm text-muted-foreground">
                                                    {
                                                        visit.patient
                                                            .patient_number
                                                    }
                                                    {' · '}
                                                    {visit.payer.name}
                                                    {' · Visit '}
                                                    {new Date(
                                                        visit.started_at,
                                                    ).toLocaleString()}
                                                </p>
                                            </div>
                                            {visit.waiting_for_lab && (
                                                <Badge>Waiting for lab</Badge>
                                            )}
                                            {visit.emergency && (
                                                <Badge variant="destructive">
                                                    Emergency
                                                </Badge>
                                            )}
                                        </div>
                                    </CardHeader>
                                    <CardContent className="grid gap-4">
                                        {visit.charge_groups.map((group) => (
                                            <div
                                                key={group.currency}
                                                className="grid gap-3 rounded-md border p-4"
                                            >
                                                <div className="grid gap-2">
                                                    <h3 className="font-medium">
                                                        {group.currency} charges
                                                    </h3>
                                                    <div className="grid gap-2">
                                                        {group.charges.map(
                                                            (charge) => (
                                                                <div
                                                                    key={
                                                                        charge.id
                                                                    }
                                                                    className="flex flex-wrap justify-between gap-2 text-sm"
                                                                >
                                                                    <span>
                                                                        {canCreateInvoices && (
                                                                            <input
                                                                                type="checkbox"
                                                                                name="charge_ids[]"
                                                                                value={
                                                                                    charge.id
                                                                                }
                                                                                form={`invoice-${visit.id}-${group.currency}`}
                                                                                // The patient chooses each medicine, so none is pre-ticked.
                                                                                defaultChecked={
                                                                                    !charge.prescription_id
                                                                                }
                                                                                aria-label={`Include ${charge.service}`}
                                                                                className="mr-2"
                                                                            />
                                                                        )}
                                                                        {
                                                                            charge.service
                                                                        }{' '}
                                                                        ×{' '}
                                                                        {
                                                                            charge.quantity
                                                                        }
                                                                    </span>
                                                                    <span>
                                                                        {formatAmount(
                                                                            group.currency,
                                                                            charge.total_amount,
                                                                        )}
                                                                    </span>
                                                                    {canCreateInvoices &&
                                                                        charge.prescription_id && (
                                                                            <Button
                                                                                type="button"
                                                                                variant="outline"
                                                                                size="sm"
                                                                                onClick={() =>
                                                                                    router.post(
                                                                                        HandOverController.buyOutside.url(
                                                                                            {
                                                                                                visit: visit.id,
                                                                                                prescription:
                                                                                                    charge.prescription_id!,
                                                                                            },
                                                                                        ),
                                                                                    )
                                                                                }
                                                                            >
                                                                                Buy
                                                                                outside
                                                                            </Button>
                                                                        )}
                                                                    {canVoid &&
                                                                        charge.voidable && (
                                                                            <VoidButton
                                                                                form={BillingController.voidCharge.form(
                                                                                    charge.id,
                                                                                )}
                                                                            />
                                                                        )}
                                                                </div>
                                                            ),
                                                        )}
                                                    </div>
                                                </div>

                                                {canCreateInvoices ? (
                                                    <Form
                                                        {...BillingController.createInvoice.form(
                                                            visit.id,
                                                        )}
                                                        id={`invoice-${visit.id}-${group.currency}`}
                                                        className="grid justify-items-start gap-2 border-t pt-3"
                                                    >
                                                        {({
                                                            errors,
                                                            processing,
                                                        }) => (
                                                            <>
                                                                {visit.payer
                                                                    .type ===
                                                                    'sponsor' && (
                                                                    <>
                                                                        <input
                                                                            name="claim_id"
                                                                            aria-label="Claim ID"
                                                                            placeholder="Claim ID"
                                                                            maxLength={
                                                                                100
                                                                            }
                                                                            required
                                                                            className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                                                                        />
                                                                        <InputError
                                                                            message={
                                                                                errors.claim_id
                                                                            }
                                                                        />
                                                                    </>
                                                                )}
                                                                <input
                                                                    type="hidden"
                                                                    name="selecting"
                                                                    value="1"
                                                                />
                                                                <InputError
                                                                    message={
                                                                        errors.charge_ids
                                                                    }
                                                                />
                                                                <input
                                                                    type="hidden"
                                                                    name="currency"
                                                                    value={
                                                                        group.currency
                                                                    }
                                                                />
                                                                <InputError
                                                                    message={
                                                                        errors.visit ??
                                                                        errors.currency
                                                                    }
                                                                />
                                                                <Button
                                                                    disabled={
                                                                        processing
                                                                    }
                                                                >
                                                                    {processing
                                                                        ? 'Creating…'
                                                                        : `Create ${group.currency} invoice`}
                                                                </Button>
                                                            </>
                                                        )}
                                                    </Form>
                                                ) : (
                                                    <p className="border-t pt-3 text-sm text-muted-foreground">
                                                        You can view charges but
                                                        do not have permission
                                                        to create invoices.
                                                    </p>
                                                )}
                                            </div>
                                        ))}
                                    </CardContent>
                                </Card>
                            ))}
                        </div>
                    )}

                    <Pagination page={pendingVisits} />
                </section>

                <section className="grid gap-4">
                    <div>
                        <h2 className="text-xl font-semibold">Invoices</h2>
                        <p className="text-sm text-muted-foreground">
                            Review balances, record payments, and open receipts.
                        </p>
                    </div>

                    {invoices.data.length === 0 ? (
                        <Card>
                            <CardContent className="py-8 text-center text-sm text-muted-foreground">
                                No invoices have been issued for this branch.
                            </CardContent>
                        </Card>
                    ) : (
                        <div className="grid gap-4">
                            {invoices.data.map((invoice) => (
                                <Card key={invoice.id}>
                                    <CardHeader>
                                        <div className="flex flex-wrap items-start justify-between gap-3">
                                            <div className="grid gap-1">
                                                <CardTitle>
                                                    {invoice.invoice_number}
                                                    {' · '}
                                                    {invoice.patient.name}
                                                </CardTitle>
                                                <p className="text-sm text-muted-foreground">
                                                    {
                                                        invoice.patient
                                                            .patient_number
                                                    }
                                                    {' · '}
                                                    {invoice.payer.name}
                                                    {invoice.issued_at
                                                        ? ` · ${new Date(invoice.issued_at).toLocaleString()}`
                                                        : ''}
                                                </p>
                                            </div>
                                            <Badge
                                                variant={
                                                    invoice.status === 'paid'
                                                        ? 'default'
                                                        : 'secondary'
                                                }
                                            >
                                                {invoice.payer.type ===
                                                    'sponsor' &&
                                                invoice.status !== 'void'
                                                    ? 'Awaiting insurer'
                                                    : invoice.status.replace(
                                                          '_',
                                                          ' ',
                                                      )}
                                            </Badge>
                                        </div>
                                    </CardHeader>
                                    <CardContent className="grid gap-4">
                                        <div className="grid gap-2">
                                            <div className="overflow-x-auto rounded-md border">
                                                <table className="w-full min-w-[32rem] text-left text-sm">
                                                    <thead className="bg-muted/50">
                                                        <tr>
                                                            <th className="px-3 py-2 font-medium">
                                                                Item
                                                            </th>
                                                            <th className="px-3 py-2 font-medium">
                                                                Quantity
                                                            </th>
                                                            <th className="px-3 py-2 font-medium">
                                                                Unit price
                                                            </th>
                                                            <th className="px-3 py-2 text-right font-medium">
                                                                Total
                                                            </th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        {invoice.items.map(
                                                            (item) => (
                                                                <tr
                                                                    key={
                                                                        item.id
                                                                    }
                                                                    className="border-t"
                                                                >
                                                                    <td className="px-3 py-2">
                                                                        {
                                                                            item.description
                                                                        }
                                                                        {canVoid &&
                                                                            item.voidable && (
                                                                                <VoidButton
                                                                                    form={BillingController.voidItem.form(
                                                                                        item.id,
                                                                                    )}
                                                                                />
                                                                            )}
                                                                        {item.status ===
                                                                            'void' && (
                                                                            <span className="ml-2 text-xs text-muted-foreground">
                                                                                Voided
                                                                            </span>
                                                                        )}
                                                                    </td>
                                                                    <td className="px-3 py-2">
                                                                        {
                                                                            item.quantity
                                                                        }
                                                                    </td>
                                                                    <td className="px-3 py-2">
                                                                        {formatAmount(
                                                                            invoice.currency,
                                                                            item.unit_price,
                                                                        )}
                                                                    </td>
                                                                    <td className="px-3 py-2 text-right">
                                                                        {formatAmount(
                                                                            invoice.currency,
                                                                            item.total_amount,
                                                                        )}
                                                                    </td>
                                                                </tr>
                                                            ),
                                                        )}
                                                    </tbody>
                                                </table>
                                            </div>
                                            <div className="grid justify-items-end gap-1 text-sm">
                                                <p>
                                                    Total:{' '}
                                                    <strong>
                                                        {formatAmount(
                                                            invoice.currency,
                                                            invoice.total_amount,
                                                        )}
                                                    </strong>
                                                </p>
                                                <p>
                                                    Paid:{' '}
                                                    {formatAmount(
                                                        invoice.currency,
                                                        invoice.paid_amount,
                                                    )}
                                                </p>
                                                <p>
                                                    Balance:{' '}
                                                    <strong>
                                                        {formatAmount(
                                                            invoice.currency,
                                                            invoice.balance,
                                                        )}
                                                    </strong>
                                                </p>
                                            </div>
                                        </div>

                                        {invoice.payments.length > 0 && (
                                            <div className="grid gap-2 border-t pt-4">
                                                <h3 className="font-medium">
                                                    Payments
                                                </h3>
                                                {invoice.payments.map(
                                                    (payment) => (
                                                        <div
                                                            key={payment.id}
                                                            className="flex flex-wrap items-center justify-between gap-2 text-sm"
                                                        >
                                                            <span>
                                                                {formatAmount(
                                                                    payment.currency,
                                                                    payment.amount,
                                                                )}
                                                                {payment.currency !==
                                                                    invoice.currency &&
                                                                    ` (${formatAmount(invoice.currency, payment.invoice_amount)} credited)`}
                                                                {' · '}
                                                                {payment.method.replace(
                                                                    '_',
                                                                    ' ',
                                                                )}
                                                                {' · '}
                                                                {new Date(
                                                                    payment.paid_at,
                                                                ).toLocaleString()}
                                                            </span>
                                                            <Button
                                                                variant="outline"
                                                                size="sm"
                                                                asChild
                                                            >
                                                                <Link
                                                                    href={
                                                                        payment.receipt_url
                                                                    }
                                                                >
                                                                    Receipt
                                                                </Link>
                                                            </Button>
                                                        </div>
                                                    ),
                                                )}
                                            </div>
                                        )}

                                        {invoice.payer.type === 'sponsor' && (
                                            <a
                                                href={`/billing/invoices/${invoice.id}/print`}
                                                className="text-sm underline underline-offset-4"
                                            >
                                                Print insurer invoice
                                                {invoice.claim_id
                                                    ? ` · Claim ${invoice.claim_id}`
                                                    : ''}
                                            </a>
                                        )}

                                        {canTakePayments &&
                                            invoice.payer.type !== 'sponsor' &&
                                            Number(invoice.balance) > 0 && (
                                                <Form
                                                    {...BillingController.takePayment.form(
                                                        invoice.id,
                                                    )}
                                                    className="grid gap-3 border-t pt-4 sm:grid-cols-2"
                                                >
                                                    {({
                                                        errors,
                                                        processing,
                                                    }) => (
                                                        <>
                                                            <div className="grid gap-2">
                                                                <Label
                                                                    htmlFor={`payment-method-${invoice.id}`}
                                                                >
                                                                    Method
                                                                </Label>
                                                                <select
                                                                    id={`payment-method-${invoice.id}`}
                                                                    name="method"
                                                                    defaultValue="cash"
                                                                    className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                                                                >
                                                                    <option value="cash">
                                                                        Cash
                                                                    </option>
                                                                    <option value="mobile_money">
                                                                        Mobile
                                                                        money
                                                                    </option>
                                                                </select>
                                                                <InputError
                                                                    message={
                                                                        errors.method
                                                                    }
                                                                />
                                                            </div>

                                                            <div className="grid gap-2">
                                                                <Label
                                                                    htmlFor={`payment-currency-${invoice.id}`}
                                                                >
                                                                    Payment
                                                                    currency
                                                                </Label>
                                                                <select
                                                                    id={`payment-currency-${invoice.id}`}
                                                                    name="currency"
                                                                    defaultValue={
                                                                        invoice.currency
                                                                    }
                                                                    className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                                                                >
                                                                    {invoice.payment_currencies.map(
                                                                        (
                                                                            currency,
                                                                        ) => (
                                                                            <option
                                                                                key={
                                                                                    currency
                                                                                }
                                                                                value={
                                                                                    currency
                                                                                }
                                                                            >
                                                                                {
                                                                                    currency
                                                                                }
                                                                                {invoice
                                                                                    .payment_exchange_rates[
                                                                                    currency
                                                                                ] &&
                                                                                    ` (1 ${currency} = ${invoice.payment_exchange_rates[currency]} ${invoice.currency})`}
                                                                            </option>
                                                                        ),
                                                                    )}
                                                                </select>
                                                                <InputError
                                                                    message={
                                                                        errors.currency
                                                                    }
                                                                />
                                                            </div>

                                                            <div className="grid gap-2">
                                                                <Label
                                                                    htmlFor={`payment-amount-${invoice.id}`}
                                                                >
                                                                    Amount
                                                                </Label>
                                                                <Input
                                                                    id={`payment-amount-${invoice.id}`}
                                                                    name="amount"
                                                                    type="number"
                                                                    min="0.01"
                                                                    step="0.01"
                                                                    required
                                                                />
                                                                <InputError
                                                                    message={
                                                                        errors.amount
                                                                    }
                                                                />
                                                            </div>

                                                            <div className="grid gap-2">
                                                                <Label
                                                                    htmlFor={`payment-reference-${invoice.id}`}
                                                                >
                                                                    Mobile money
                                                                    reference
                                                                </Label>
                                                                <Input
                                                                    id={`payment-reference-${invoice.id}`}
                                                                    name="reference"
                                                                    maxLength={
                                                                        255
                                                                    }
                                                                />
                                                                <InputError
                                                                    message={
                                                                        errors.reference
                                                                    }
                                                                />
                                                            </div>

                                                            <input
                                                                type="hidden"
                                                                name="idempotency_key"
                                                                value={
                                                                    invoice.payment_idempotency_key
                                                                }
                                                            />
                                                            <div className="flex flex-wrap items-center gap-3 sm:col-span-2">
                                                                <Button
                                                                    disabled={
                                                                        processing
                                                                    }
                                                                >
                                                                    {processing
                                                                        ? 'Recording…'
                                                                        : 'Record payment'}
                                                                </Button>
                                                                <InputError
                                                                    message={
                                                                        errors.invoice
                                                                    }
                                                                />
                                                            </div>
                                                        </>
                                                    )}
                                                </Form>
                                            )}
                                    </CardContent>
                                </Card>
                            ))}
                        </div>
                    )}

                    <Pagination page={invoices} />
                </section>
            </div>
        </>
    );
}
