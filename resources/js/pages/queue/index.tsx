import { Form, Head, Link } from '@inertiajs/react';
import ChargeController from '@/actions/App/Http/Controllers/ChargeController';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { index as patientsIndex } from '@/routes/patients';
import { index as queueIndex } from '@/routes/queue';
import { index as triageIndex } from '@/routes/triage';

type Service = {
    id: string;
    name: string;
};

type Charge = {
    id: string;
    service: string;
    currency: string;
    total_amount: string;
    status: string;
};

type QueueEntry = {
    id: string;
    emergency: boolean;
    queued_at: string;
    patient: {
        id: string;
        patient_number: string;
        name: string;
        phone: string | null;
    };
    visit: {
        id: string;
        payer: string | null;
        charges: Charge[];
    };
};

type PaginatedQueue = {
    data: QueueEntry[];
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
};

export default function QueueIndex({
    queueEntries,
    consultationServices,
    canViewTriage,
}: {
    queueEntries: PaginatedQueue;
    consultationServices: Service[];
    canViewTriage: boolean;
}) {
    return (
        <>
            <Head title="Waiting queue" />

            <div className="grid gap-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold">
                            Waiting queue
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Emergency visits are listed before other patients.
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        {canViewTriage && (
                            <Button variant="outline" asChild>
                                <Link href={triageIndex()}>
                                    Triage waiting patients
                                </Link>
                            </Button>
                        )}
                        <Button variant="outline" asChild>
                            <Link href={patientsIndex()}>
                                Reception and patient search
                            </Link>
                        </Button>
                    </div>
                </div>

                {queueEntries.data.length === 0 ? (
                    <Card>
                        <CardContent className="py-10 text-center">
                            <p className="font-medium">
                                No patients are waiting.
                            </p>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Search or register a patient to start a visit.
                            </p>
                        </CardContent>
                    </Card>
                ) : (
                    <div className="grid gap-4">
                        {queueEntries.data.map((entry) => (
                            <Card key={entry.id}>
                                <CardHeader>
                                    <div className="flex flex-wrap items-start justify-between gap-3">
                                        <div className="grid gap-1">
                                            <CardTitle>
                                                {entry.patient.name}
                                            </CardTitle>
                                            <p className="text-sm text-muted-foreground">
                                                {entry.patient.patient_number}
                                                {entry.patient.phone
                                                    ? ` · ${entry.patient.phone}`
                                                    : ''}
                                            </p>
                                        </div>
                                        <div className="flex items-center gap-2">
                                            {entry.emergency && (
                                                <Badge variant="destructive">
                                                    Emergency
                                                </Badge>
                                            )}
                                            <Badge variant="secondary">
                                                {entry.visit.payer ??
                                                    'Cash / unspecified'}
                                            </Badge>
                                        </div>
                                    </div>
                                </CardHeader>
                                <CardContent className="grid gap-4">
                                    <p className="text-sm text-muted-foreground">
                                        Added{' '}
                                        {new Date(
                                            entry.queued_at,
                                        ).toLocaleString()}
                                    </p>

                                    {entry.visit.charges.length > 0 ? (
                                        <div className="grid gap-2">
                                            {entry.visit.charges.map(
                                                (charge) => (
                                                    <div
                                                        key={charge.id}
                                                        className="flex flex-wrap items-center justify-between gap-2 rounded-md border p-3 text-sm"
                                                    >
                                                        <span>
                                                            {charge.service} ·{' '}
                                                            {charge.status}
                                                        </span>
                                                        <span className="font-medium">
                                                            {charge.currency}{' '}
                                                            {
                                                                charge.total_amount
                                                            }
                                                        </span>
                                                    </div>
                                                ),
                                            )}
                                        </div>
                                    ) : consultationServices.length > 0 ? (
                                        <Form
                                            {...ChargeController.store.form(
                                                entry.visit.id,
                                            )}
                                            className="grid gap-3 sm:max-w-md sm:grid-cols-[1fr_auto]"
                                        >
                                            {({ processing, errors }) => (
                                                <>
                                                    <div className="grid gap-2">
                                                        <Label
                                                            htmlFor={`service-${entry.id}`}
                                                        >
                                                            Consultation fee
                                                        </Label>
                                                        <select
                                                            id={`service-${entry.id}`}
                                                            name="service_id"
                                                            required
                                                            className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                                                        >
                                                            <option value="">
                                                                Select a service
                                                            </option>
                                                            {consultationServices.map(
                                                                (service) => (
                                                                    <option
                                                                        key={
                                                                            service.id
                                                                        }
                                                                        value={
                                                                            service.id
                                                                        }
                                                                    >
                                                                        {
                                                                            service.name
                                                                        }
                                                                    </option>
                                                                ),
                                                            )}
                                                        </select>
                                                        <InputError
                                                            message={
                                                                errors.service_id
                                                            }
                                                        />
                                                    </div>
                                                    <Button
                                                        disabled={processing}
                                                        className="self-end"
                                                    >
                                                        Add fee
                                                    </Button>
                                                </>
                                            )}
                                        </Form>
                                    ) : (
                                        <p className="text-sm text-amber-700 dark:text-amber-300">
                                            No active consultation service is
                                            configured. Add the clinic service
                                            and its current price before
                                            charging this visit.
                                        </p>
                                    )}
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                )}

                {queueEntries.links.length > 3 && (
                    <nav
                        className="flex flex-wrap gap-2"
                        aria-label="Queue pages"
                    >
                        {queueEntries.links.map((link, index) => (
                            <Button
                                key={`${link.label}-${index}`}
                                variant={link.active ? 'default' : 'outline'}
                                size="sm"
                                disabled={link.url === null}
                                asChild={link.url !== null}
                            >
                                {link.url ? (
                                    <Link href={link.url}>
                                        {link.label
                                            .replace(/<[^>]*>/g, '')
                                            .replace(/&laquo;/g, '<')
                                            .replace(/&raquo;/g, '>')}
                                    </Link>
                                ) : (
                                    <span>
                                        {link.label
                                            .replace(/<[^>]*>/g, '')
                                            .replace(/&laquo;/g, '<')
                                            .replace(/&raquo;/g, '>')}
                                    </span>
                                )}
                            </Button>
                        ))}
                    </nav>
                )}
            </div>
        </>
    );
}

QueueIndex.layout = {
    breadcrumbs: [
        {
            title: 'Queue',
            href: queueIndex(),
        },
    ],
};
