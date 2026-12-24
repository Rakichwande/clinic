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
import type { PaginatedQueue } from '@/components/triage/types';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { index as consultationsIndex } from '@/routes/consultations';
import { index as triageIndex } from '@/routes/triage';

export default function TriageIndex({
    queueEntries,
    isSignedInToTriageRoom,
    consultationRooms,
    procedureServices,
    canRecordVitals,
    canViewConsultations,
}: {
    queueEntries: PaginatedQueue;
    isSignedInToTriageRoom: boolean;
    consultationRooms: Array<{ id: string; name: string }>;
    procedureServices: Array<{ id: string; name: string }>;
    canRecordVitals: boolean;
    canViewConsultations: boolean;
}) {
    const [selectedEntryId, setSelectedEntryId] = useState<string | null>(null);
    const selectedEntry =
        queueEntries.data.find((entry) => entry.id === selectedEntryId) ?? null;

    return (
        <>
            <Head title="Triage" />

            <div className="grid gap-6">
                <PageHeader
                    title="Triage"
                    description="Select a patient, then record their measurements."
                    actions={
                        canViewConsultations && (
                            <Button variant="outline" asChild>
                                <Link href={consultationsIndex()}>
                                    Doctor consultation queue
                                </Link>
                            </Button>
                        )
                    }
                />

                {!isSignedInToTriageRoom ? (
                    <Card>
                        <CardContent className="py-10 text-center">
                            <p className="font-medium">
                                Choose a triage room with the Room button at the
                                top right to see its patients.
                            </p>
                        </CardContent>
                    </Card>
                ) : (
                    <>
                        <div className="grid items-start gap-4 lg:grid-cols-[18rem_minmax(0,1fr)]">
                            <div className="grid gap-3">
                                <QueueBrowser
                                    entries={queueEntries.data}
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
                                        <VitalsForm
                                            visitId={selectedEntry.visit.id}
                                        />
                                    ) : (
                                        <p className="p-5 text-sm text-muted-foreground">
                                            You can view this patient but do not
                                            have permission to record vitals.
                                        </p>
                                    )}
                                    {canRecordVitals && (
                                        <ProcedureForm
                                            visitId={selectedEntry.visit.id}
                                            services={procedureServices}
                                            procedures={
                                                selectedEntry.visit.procedures
                                            }
                                        />
                                    )}
                                    {canRecordVitals &&
                                        selectedEntry.status === 'triaged' && (
                                            <div className="px-5 pb-5">
                                                <MoveToRoomForm
                                                    visitId={
                                                        selectedEntry.visit.id
                                                    }
                                                    rooms={consultationRooms}
                                                />
                                            </div>
                                        )}
                                </article>
                            ) : (
                                <div className="grid justify-items-center gap-3 rounded-xl border border-dashed px-6 py-16 text-center">
                                    <p className="font-semibold">
                                        No patient open
                                    </p>
                                    <p className="text-sm text-muted-foreground">
                                        Choose someone from the list, or open
                                        the next patient.
                                    </p>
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
                    </>
                )}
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
