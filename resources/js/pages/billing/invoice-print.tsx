import { Head } from '@inertiajs/react';
import { Button } from '@/components/ui/button';

type Props = {
    invoice: {
        number: string;
        claim_id: string | null;
        member_number: string | null;
        issued_at: string | null;
        currency: string;
        total: string;
        status: string;
    };
    facility: string;
    branch: string;
    insurer: string;
    patient: { name: string; number: string };
    items: {
        id: string;
        description: string;
        quantity: number;
        unit_price: string;
        total: string;
    }[];
};

export default function InvoicePrint({
    invoice,
    facility,
    branch,
    insurer,
    patient,
    items,
}: Props) {
    const details = [
        ['Invoice', invoice.number],
        [
            'Date',
            invoice.issued_at
                ? new Date(invoice.issued_at).toLocaleDateString()
                : '—',
        ],
        ['Insurer', insurer],
        ['Member number', invoice.member_number ?? '—'],
        ['Claim ID', invoice.claim_id ?? '—'],
        ['Patient', `${patient.name} (${patient.number})`],
    ];

    return (
        <div className="mx-auto grid w-full max-w-2xl gap-4 p-6 text-sm">
            <Head title={`Invoice ${invoice.number}`} />
            <h1 className="text-xl font-semibold">
                {facility} · {branch}
            </h1>
            <dl className="grid grid-cols-2 gap-1">
                {details.map(([label, value]) => (
                    <div key={label} className="contents">
                        <dt className="text-muted-foreground">{label}</dt>
                        <dd>{value}</dd>
                    </div>
                ))}
            </dl>
            <table className="w-full text-left">
                <thead>
                    <tr className="border-b">
                        <th>Item</th>
                        <th>Qty</th>
                        <th>Price</th>
                        <th className="text-right">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    {items.map((item) => (
                        <tr key={item.id} className="border-b">
                            <td>{item.description}</td>
                            <td>{item.quantity}</td>
                            <td>{item.unit_price}</td>
                            <td className="text-right">{item.total}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
            <p className="text-right font-semibold">
                Total {invoice.currency} {invoice.total}
            </p>
            <p>
                {invoice.status === 'void'
                    ? 'VOID'
                    : 'Awaiting insurer payment'}
            </p>
            <Button className="print:hidden" onClick={() => window.print()}>
                Print
            </Button>
        </div>
    );
}
