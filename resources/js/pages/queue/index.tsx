import { Form, Head, Link, usePage } from '@inertiajs/react';
import ChargeController from '@/actions/App/Http/Controllers/ChargeController';
import QueueController from '@/actions/App/Http/Controllers/QueueController';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import type { PageLink } from '@/components/pagination';
import { cn } from '@/lib/utils';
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
    status: string;
    room: string | null;
    triage_room_id: string | null;
    destination_room: string | null;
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

type PaginatedQueue = { data: QueueEntry[]; links: PageLink[] };

function AssignRoom({
    entry,
    rooms,
}: {
    entry: QueueEntry;
    rooms: Service[];
}) {
    if (entry.status === 'awaiting_payment') {
        return (
            <p className="text-sm text-warning">
                Room can be assigned after payment
            </p>
        );
    }

    return (
        <Form
            {...QueueController.assign.form(entry.visit.id)}
            className="flex flex-wrap items-center gap-2"
        >
            {({ processing, errors }) => (
                <>
                    <select
                        key={entry.triage_room_id ?? ''}
                        name="room_id"
                        aria-label={`Triage room for ${entry.patient.name}`}
                        defaultValue={entry.triage_room_id ?? ''}
                        required
                        className="h-10 rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option value="">Select triage room</option>
                        {rooms.map((room) => (
                            <option key={room.id} value={room.id}>
                                {room.name}
                            </option>
                        ))}
                    </select>
                    <Button disabled={processing}>
                        {entry.triage_room_id ? 'Change room' : 'Send'}
                    </Button>
                    <InputError message={errors.room_id} />
                </>
            )}
        </Form>
    );
}

function FeeStatus({
    entry,
    services,
}: {
    entry: QueueEntry;
    services: Service[];
}) {
    const { auth } = usePage().props;

    if (entry.visit.charges.length > 0) {
        return (
            <ul className="grid gap-1 text-sm">
                {entry.visit.charges.map((charge) => (
                    <li key={charge.id}>
                        <span className="font-medium tabular-nums">
                            {charge.currency} {charge.total_amount}
                        </span>{' '}
                        <span className="text-muted-foreground">
                            {charge.service}, {charge.status}
                        </span>
                    </li>
                ))}
            </ul>
        );
    }

    if (!auth.canAddCharges || services.length === 0) {
        return (
            <p className="text-sm font-medium text-warning">
                No consultation fee yet
            </p>
        );
    }

    return (
        <Form
            {...ChargeController.store.form(entry.visit.id)}
            className="flex flex-wrap items-center gap-2"
        >
            {({ processing, errors }) => (
                <>
                    <select
                        name="service_id"
                        aria-label={`Consultation fee for ${entry.patient.name}`}
                        required
                        className="h-10 rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option value="">Select fee</option>
                        {services.map((service) => (
                            <option key={service.id} value={service.id}>
                                {service.name}
                            </option>
                        ))}
                    </select>
                    <Button variant="outline" disabled={processing}>
                        Add fee
                    </Button>
                    <InputError message={errors.service_id} />
                </>
            )}
        </Form>
    );
}

export default function QueueIndex({
    queueEntries,
    consultationServices,
    canViewTriage,
    canAssignRooms,
    triageRooms,
}: {
    queueEntries: PaginatedQueue;
    consultationServices: Service[];
    canViewTriage: boolean;
    canAssignRooms: boolean;
    triageRooms: Service[];
}) {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="Waiting queue" />

            <PageHeader
                title="Waiting queue"
                description="Patients waiting for triage. Emergencies come first."
                actions={
                    <>
                        {canViewTriage && (
                            <Button variant="outline" asChild>
                                <Link href={triageIndex()}>Go to triage</Link>
                            </Button>
                        )}
                        {auth.canViewPatients && (
                            <Button asChild>
                                <Link href={patientsIndex()}>
                                    Check in a patient
                                </Link>
                            </Button>
                        )}
                    </>
                }
            />

            {queueEntries.data.length === 0 ? (
                <div className="rounded-xl border border-dashed px-6 py-16 text-center">
                    <p className="font-semibold">No patients are waiting</p>
                    <p className="text-sm text-muted-foreground">
                        Patients appear here when reception starts their visit.
                    </p>
                </div>
            ) : (
                <ul className="divide-y overflow-hidden rounded-xl border bg-card">
                    {queueEntries.data.map((entry) => (
                        <li
                            key={entry.id}
                            className={cn(
                                'grid items-center gap-3 border-l-4 border-transparent px-4 py-3 md:grid-cols-[minmax(0,1fr)_9rem_minmax(0,1.5fr)]',
                                entry.emergency && 'border-l-destructive',
                            )}
                        >
                            <div className="grid">
                                <span className="flex flex-wrap items-center gap-2 font-semibold">
                                    {entry.patient.name}
                                    {entry.emergency && (
                                        <Badge variant="destructive">
                                            Emergency
                                        </Badge>
                                    )}
                                </span>
                                <span className="text-sm text-muted-foreground tabular-nums">
                                    {entry.patient.patient_number}
                                </span>
                            </div>
                            <div className="grid text-sm">
                                <span className="font-medium">
                                    Since{' '}
                                    {new Date(
                                        entry.queued_at,
                                    ).toLocaleTimeString([], {
                                        hour: '2-digit',
                                        minute: '2-digit',
                                    })}
                                </span>
                                <span className="text-muted-foreground">
                                    {entry.visit.payer ?? 'No payer'}
                                </span>
                                <span
                                    className={cn(
                                        entry.status === 'awaiting_payment' &&
                                            'font-medium text-warning',
                                    )}
                                >
                                    {entry.status === 'awaiting_payment'
                                        ? `Pay first, then ${entry.destination_room ?? 'assign a room'}`
                                        : entry.triage_room_id
                                          ? `In ${entry.room}`
                                          : 'Awaiting triage room'}
                                </span>
                            </div>
                            <div className="grid gap-2">
                                <FeeStatus
                                    entry={entry}
                                    services={consultationServices}
                                />
                                {canAssignRooms && (
                                    <AssignRoom
                                        entry={entry}
                                        rooms={triageRooms}
                                    />
                                )}
                            </div>
                        </li>
                    ))}
                </ul>
            )}

            <Pagination links={queueEntries.links} />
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
