import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Printer } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { index as billingIndex } from '@/routes/billing';

type ReceiptItem = {
    description: string;
    quantity: number;
    total_amount: string;
    status: string;
};

function formatAmount(currency: string, amount: string): string {
    return `${currency} ${Number(amount).toLocaleString(undefined, {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    })}`;
}

export default function BillingReceipt({
    facilityName,
    branchName,
    patient,
    invoice,
    payment,
}: {
    facilityName: string;
    branchName: string;
    patient: {
        name: string;
        patient_number: string;
    };
    invoice: {
        invoice_number: string;
        currency: string;
        total_amount: string;
        payer: string;
        status: string;
        current_paid_amount: string;
        current_balance: string;
        items: ReceiptItem[];
    };
    payment: {
        receipt_number: string;
        amount: string;
        currency: string;
        exchange_rate: string;
        invoice_amount: string;
        method: string;
        reference: string | null;
        paid_at: string;
        received_by: string | null;
    };
}) {
    return (
        <>
            <Head title={`Payment receipt · ${invoice.invoice_number}`} />

            <main className="mx-auto grid max-w-2xl gap-6 p-6 print:max-w-none print:bg-white print:p-8 print:text-black">
                <div className="flex flex-wrap justify-between gap-3 print:hidden">
                    <Button variant="outline" asChild>
                        <Link href={billingIndex()}>
                            <ArrowLeft />
                            Back to billing
                        </Link>
                    </Button>
                    <Button onClick={() => window.print()}>
                        <Printer />
                        Print receipt
                    </Button>
                </div>

                <article className="grid gap-6 rounded-md border p-6 print:rounded-none print:border-0 print:p-0">
                    <header className="grid gap-2 border-b pb-4">
                        <h1 className="text-2xl font-semibold">
                            {facilityName}
                        </h1>
                        <p>{branchName}</p>
                        <h2 className="text-xl font-medium">Payment receipt</h2>
                        <p className="text-sm">
                            Receipt: {payment.receipt_number}
                        </p>
                        <p className="text-sm">
                            Paid {new Date(payment.paid_at).toLocaleString()}
                        </p>
                    </header>

                    <section className="grid gap-1">
                        <p>
                            <strong>Patient:</strong> {patient.name}
                        </p>
                        <p>
                            <strong>Patient number:</strong>{' '}
                            {patient.patient_number}
                        </p>
                        <p>
                            <strong>Payer:</strong> {invoice.payer}
                        </p>
                        <p>
                            <strong>Invoice:</strong> {invoice.invoice_number}
                        </p>
                    </section>

                    <section className="grid gap-3">
                        <h3 className="font-semibold">Invoice items</h3>
                        {invoice.items.map((item, index) => (
                            <div
                                key={`${item.description}-${index}`}
                                className="flex justify-between gap-3 border-b pb-2 text-sm"
                            >
                                <span>
                                    {item.description} × {item.quantity}
                                    {item.status === 'voided' && ' (voided)'}
                                </span>
                                <span>
                                    {formatAmount(
                                        invoice.currency,
                                        item.total_amount,
                                    )}
                                </span>
                            </div>
                        ))}
                        <div className="grid justify-items-end gap-1 text-sm">
                            <p>
                                Invoice total:{' '}
                                <strong>
                                    {formatAmount(
                                        invoice.currency,
                                        invoice.total_amount,
                                    )}
                                </strong>
                            </p>
                            <p>
                                Paid to date:{' '}
                                {formatAmount(
                                    invoice.currency,
                                    invoice.current_paid_amount,
                                )}
                            </p>
                            <p>
                                Remaining balance:{' '}
                                {formatAmount(
                                    invoice.currency,
                                    invoice.current_balance,
                                )}
                            </p>
                        </div>
                    </section>

                    <section className="grid gap-2 border-t pt-4">
                        <h3 className="font-semibold">Payment recorded</h3>
                        <p className="text-lg font-semibold">
                            {formatAmount(payment.currency, payment.amount)}
                        </p>
                        {payment.currency !== invoice.currency && (
                            <p className="text-sm">
                                Credited:{' '}
                                {formatAmount(
                                    invoice.currency,
                                    payment.invoice_amount,
                                )}
                                {' · Rate: 1 '}
                                {payment.currency}
                                {' = '}
                                {payment.exchange_rate} {invoice.currency}
                            </p>
                        )}
                        <p>
                            <strong>Method:</strong>{' '}
                            {payment.method.replace('_', ' ')}
                        </p>
                        {payment.reference && (
                            <p>
                                <strong>Reference:</strong> {payment.reference}
                            </p>
                        )}
                        <p>
                            <strong>Received by:</strong>{' '}
                            {payment.received_by ?? 'Unknown'}
                        </p>
                    </section>

                    <footer className="grid gap-1 border-t pt-4 text-sm">
                        <p>Thank you.</p>
                        <p className="pt-6">
                            Cashier signature: ____________________
                        </p>
                    </footer>
                </article>
            </main>
        </>
    );
}
