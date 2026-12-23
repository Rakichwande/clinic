import { Head, Link } from '@inertiajs/react';
import {
    Activity,
    ChevronRight,
    ClipboardList,
    ListOrdered,
    Package,
    Receipt,
    Stethoscope,
    UserPlus,
    Users,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { PageHeader } from '@/components/page-header';
import { dashboard } from '@/routes';

type DashboardCard = {
    key: string;
    label: string;
    count: number | null;
    href: string;
};

type DashboardProps = {
    cards: DashboardCard[];
};

// Sections arrive from the server in patient-flow order.
const sections: Record<
    string,
    { icon: LucideIcon; hint: string; counted?: string }
> = {
    reception: { icon: UserPlus, hint: 'Register and check in patients' },
    queue: {
        icon: ListOrdered,
        hint: 'See who is waiting',
        counted: 'waiting',
    },
    triage: {
        icon: Activity,
        hint: 'Record vitals',
        counted: 'in your room',
    },
    consultations: {
        icon: Stethoscope,
        hint: 'See your patients',
        counted: 'ready for you',
    },
    laboratory: {
        icon: ClipboardList,
        hint: 'Samples and results',
        counted: 'open tests',
    },
    billing: {
        icon: Receipt,
        hint: 'Invoices and payments',
        counted: 'to invoice',
    },
    pharmacy: { icon: Package, hint: 'Dispense and manage stock' },
    users: { icon: Users, hint: 'Staff accounts' },
};

export default function Dashboard({ cards }: DashboardProps) {
    return (
        <>
            <Head title="Dashboard" />

            <PageHeader
                title="Dashboard"
                description="Sections are listed in the order a patient moves through them."
            />

            {cards.length === 0 ? (
                <p className="text-muted-foreground">
                    Your account has no work areas. Ask an administrator.
                </p>
            ) : (
                <ul
                    aria-label="Clinic sections"
                    className="max-w-3xl divide-y overflow-hidden rounded-xl border bg-card"
                >
                    {cards.map((card) => {
                        const section = sections[card.key];
                        const Icon = section?.icon ?? ChevronRight;

                        return (
                            <li key={card.key}>
                                <Link
                                    href={card.href}
                                    prefetch
                                    className="flex min-h-18 items-center gap-4 px-4 py-3 outline-none hover:bg-accent focus-visible:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset sm:px-5"
                                >
                                    <Icon
                                        className="size-5 shrink-0 text-primary"
                                        aria-hidden="true"
                                    />
                                    <span className="grid flex-1">
                                        <span className="font-semibold">
                                            {card.label}
                                        </span>
                                        <span className="text-sm text-muted-foreground">
                                            {section?.hint}
                                        </span>
                                    </span>
                                    {card.count !== null && (
                                        <span className="flex items-baseline gap-2 text-right">
                                            <span className="text-2xl font-semibold tabular-nums">
                                                {card.count}
                                            </span>
                                            <span className="w-24 text-left text-sm text-muted-foreground">
                                                {section?.counted}
                                            </span>
                                        </span>
                                    )}
                                    <ChevronRight
                                        className="size-4 shrink-0 text-muted-foreground"
                                        aria-hidden="true"
                                    />
                                </Link>
                            </li>
                        );
                    })}
                </ul>
            )}
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
