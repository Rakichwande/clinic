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
    from_room: string | null;
    waiting_minutes: number | null;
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
    occupied,
    isNext,
}: {
    entry: QueueEntry;
    rooms: Service[];
    occupied: string[];
    isNext: boolean;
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
                        {rooms.map((room) => {
                            const full =
                                occupied.includes(room.id) &&
                                room.id !== entry.triage_room_id;

                            return (
                                <option
                                    key={room.id}
                                    value={room.id}
                                    disabled={full && !entry.emergency}
                                >
                                    {room.name}
                                    {full ? ' (occupied)' : ''}
                                </option>
                            );
                        })}
                    </select>
                    {!isNext && !entry.emergency && !entry.triage_room_id && (
                        <input
                            name="skip_reason"
                            aria-label={`Reason for sending ${entry.patient.name} out of turn`}
                            placeholder="Reason for skipping the queue"
                            maxLength={255}
                            required
                            className="h-10 rounded-md border border-input bg-background px-3 text-sm"
                        />
                    )}
                    <Button disabled={processing}>
                        {entry.triage_room_id ? 'Change room' : 'Send'}
                    </Button>
                    <InputError message={errors.room_id ?? errors.skip_reason} />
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
    atTriage,
    nextVisitId,
}: {
    atTriage: QueueEntry[];
    nextVisitId: string | null;
    queueEntries: PaginatedQueue;
    consultationServices: Service[];
    canViewTriage: boolean;
    canAssignRooms: boolean;
    triageRooms: Service[];
}) {
    const { auth } = usePage().props;
    const occupied = atTriage.flatMap((entry) => entry.triage_room_id ?? []);

    return (
        <>
            <Head title="Waiting queue" />

            <PageHeader
                title="Waiting queue"
                description="Send patients to triage one at a time, in check-in order. Emergencies come first."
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

            <section className="grid gap-2">
                <h2 className="font-semibold">At triage</h2>
                {atTriage.length === 0 && (
                    <p className="text-sm text-muted-foreground">
                        All triage rooms are free.
                    </p>
                )}
                {atTriage.map((entry) => (
                    <div
                        key={entry.id}
                        className="flex flex-wrap items-center justify-between gap-2 rounded-md border px-4 py-2 text-sm"
                    >
                        <span>
                            <strong>{entry.patient.name}</strong> · {entry.room}
                            {entry.status === 'triaged' && ' · Vitals recorded'}
                        </span>
                        {canAssignRooms && entry.status === 'waiting' && (
                            <Form
                                {...QueueController.assign.form(entry.visit.id)}
                            >
                                <input type="hidden" name="room_id" value="" />
                                <Button variant="ghost" size="sm">
                                    Return to queue
                                </Button>
                            </Form>
                        )}
                    </div>
                ))}
            </section>

            <h2 className="font-semibold">Waiting to be sent</h2>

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
                                    {entry.visit.id === nextVisitId && (
                                        <Badge>Next</Badge>
                                    )}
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
                                <span className="font-medium tabular-nums">
                                    Waiting {entry.waiting_minutes ?? '—'} min
                                </span>
                                <span className="text-muted-foreground">
                                    From {entry.from_room ?? '—'}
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
                                        occupied={occupied}
                                        isNext={entry.visit.id === nextVisitId}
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
