import { useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import { LatestVitalsPanel } from '@/components/triage/latest-vitals-panel';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { MoveToRoomForm } from '@/components/triage/move-to-room-form';
import { PatientBanner } from '@/components/triage/patient-banner';
import { ProcedureForm } from '@/components/triage/procedure-form';
import { QueueBrowser } from '@/components/triage/queue-browser';
import { VitalsForm } from '@/components/triage/vitals-form';
import type { PaginatedQueue, TriageRoom } from '@/components/triage/types';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { index as queueIndex } from '@/routes/queue';
import { index as setupIndex } from '@/routes/setup';
import { index as consultationsIndex } from '@/routes/consultations';
import { index as triageIndex } from '@/routes/triage';

export default function TriageIndex({
    queueEntries,
    triageRooms,
    selectedRoomId,
    canManageRooms,
    consultationRooms,
    procedureServices,
    canRecordVitals,
    canViewConsultations,
}: {
    queueEntries: PaginatedQueue;
    triageRooms: TriageRoom[];
    selectedRoomId: string | null;
    canManageRooms: boolean;
    consultationRooms: Array<{ id: string; name: string }>;
    procedureServices: Array<{ id: string; name: string }>;
    canRecordVitals: boolean;
    canViewConsultations: boolean;
}) {
    const [selectedEntryId, setSelectedEntryId] = useState<string | null>(null);
    const selectedEntry =
        queueEntries.data.find((entry) => entry.id === selectedEntryId) ?? null;
    const tabs = [
        {
            id: null,
            name: 'All rooms',
            patients: triageRooms.reduce((sum, room) => sum + room.patients, 0),
        },
        ...triageRooms,
    ];
    const total = tabs.find((tab) => tab.id === selectedRoomId)?.patients ?? 0;

    return (
        <>
            <Head title="Triage" />

            <div className="grid gap-6">
                <PageHeader
                    title="Triage"
                    description="Select a patient, then record their measurements."
                    actions={
                        <div className="flex flex-wrap gap-2">
                            {canManageRooms && (
                                <Button variant="outline" asChild>
                                    <Link
                                        href={setupIndex({
                                            query: {
                                                tab: 'rooms',
                                                type: 'triage',
                                            },
                                        })}
                                    >
                                        Manage rooms
                                    </Link>
                                </Button>
                            )}
                            {canViewConsultations && (
                                <Button variant="outline" asChild>
                                    <Link href={consultationsIndex()}>
                                        Doctor consultation queue
                                    </Link>
                                </Button>
                            )}
                        </div>
                    }
                />

                {triageRooms.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        This branch has no active triage room.
                    </p>
                ) : (
                    <nav
                        aria-label="Triage rooms"
                        className="flex flex-wrap gap-2"
                    >
                        {tabs.map((tab) => (
                            <Button
                                key={tab.id ?? 'all'}
                                asChild
                                size="sm"
                                variant={
                                    tab.id === selectedRoomId
                                        ? 'default'
                                        : 'outline'
                                }
                            >
                                <Link
                                    href={triageIndex(
                                        tab.id
                                            ? { query: { room: tab.id } }
                                            : undefined,
                                    )}
                                    aria-current={
                                        tab.id === selectedRoomId
                                            ? 'page'
                                            : undefined
                                    }
                                >
                                    {tab.name} ({tab.patients})
                                </Link>
                            </Button>
                        ))}
                    </nav>
                )}

                <div className="grid items-start gap-4 lg:grid-cols-[18rem_minmax(0,1fr)]">
                    <div className="grid gap-3">
                        <QueueBrowser
                            entries={queueEntries.data}
                            total={total}
                            showRoom={selectedRoomId === null}
                            selectedEntryId={selectedEntryId}
                            onSelect={setSelectedEntryId}
                        />
                        <Pagination links={queueEntries.links} />
                    </div>

                    {selectedEntry ? (
                        <article
                            key={selectedEntry.id}
                            className="overflow-hidden rounded-xl border bg-card"
                        >
                            <PatientBanner entry={selectedEntry} />
                            <div className="border-b bg-muted px-5 py-3">
                                <LatestVitalsPanel
                                    vitals={selectedEntry.latest_vitals}
                                />
                            </div>
                            {canRecordVitals ? (
                                <VitalsForm visitId={selectedEntry.visit.id} />
                            ) : (
                                <p className="p-5 text-sm text-muted-foreground">
                                    You can view this patient but do not have
                                    permission to record vitals.
                                </p>
                            )}
                            {canRecordVitals && (
                                <ProcedureForm
                                    visitId={selectedEntry.visit.id}
                                    services={procedureServices}
                                    procedures={selectedEntry.visit.procedures}
                                />
                            )}
                            {canRecordVitals &&
                                selectedEntry.status === 'triaged' && (
                                    <div className="px-5 pb-5">
                                        <MoveToRoomForm
                                            visitId={selectedEntry.visit.id}
                                            rooms={consultationRooms}
                                        />
                                    </div>
                                )}
                        </article>
                    ) : (
                        <div className="grid justify-items-center gap-3 rounded-xl border border-dashed px-6 py-16 text-center">
                            <p className="font-semibold">No patient open</p>
                            <p className="text-sm text-muted-foreground">
                                Choose someone from the list, or open the next
                                patient.
                            </p>
                            {queueEntries.data.length === 0 && (
                                <Button variant="outline" asChild>
                                    <Link href={queueIndex()}>
                                        Send a patient from the queue
                                    </Link>
                                </Button>
                            )}
                            {queueEntries.data.length > 0 && (
                                <Button
                                    onClick={() =>
                                        setSelectedEntryId(
                                            queueEntries.data[0].id,
                                        )
                                    }
                                >
                                    Open next patient
                                </Button>
                            )}
                        </div>
                    )}
                </div>
            </div>
        </>
    );
}

TriageIndex.layout = {
    breadcrumbs: [
        {
            title: 'Triage',
            href: triageIndex(),
        },
    ],
};
