import { Head, Link } from '@inertiajs/react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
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

export default function Dashboard({ cards }: DashboardProps) {
    return (
        <>
            <Head title="Dashboard" />

            <div className="grid gap-6 p-4 sm:p-6">
                <header className="grid gap-1">
                    <h1 className="text-2xl font-semibold">Dashboard</h1>
                    <p className="text-muted-foreground">
                        Choose a clinic section to get started.
                    </p>
                </header>

                {cards.length === 0 ? (
                    <p className="text-muted-foreground">
                        Your account has no work areas. Ask an administrator.
                    </p>
                ) : (
                    <section
                        aria-label="Clinic sections"
                        className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
                    >
                        {cards.map((card) => (
                            <Link
                                key={card.key}
                                href={card.href}
                                prefetch
                                className="rounded-xl focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            >
                                <Card className="h-full transition-colors hover:border-primary/40 hover:bg-accent/30">
                                    <CardHeader>
                                        <CardTitle>{card.label}</CardTitle>
                                    </CardHeader>
                                    {card.count !== null && (
                                        <CardContent>
                                            <p className="text-2xl font-semibold">
                                                {card.count}
                                            </p>
                                        </CardContent>
                                    )}
                                </Card>
                            </Link>
                        ))}
                    </section>
                )}
            </div>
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
