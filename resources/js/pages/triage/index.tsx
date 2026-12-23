import { useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import { LatestVitalsPanel } from '@/components/triage/latest-vitals-panel';
import { MoveToRoomForm } from '@/components/triage/move-to-room-form';
import { QueueBrowser } from '@/components/triage/queue-browser';
import { VitalsForm } from '@/components/triage/vitals-form';
import type { PaginatedQueue } from '@/components/triage/types';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { index as consultationsIndex } from '@/routes/consultations';
import { index as triageIndex } from '@/routes/triage';

export default function TriageIndex({
    queueEntries,
    isSignedInToTriageRoom,
    consultationRooms,
    canRecordVitals,
    canViewConsultations,
}: {
    queueEntries: PaginatedQueue;
    isSignedInToTriageRoom: boolean;
    consultationRooms: Array<{ id: string; name: string }>;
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
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div className="grid gap-1">
                        <h1 className="text-2xl font-semibold">Triage</h1>
                        <p className="text-sm text-muted-foreground">
                            Review the patients in your triage room and record
                            their measurements.
                        </p>
                    </div>
                    {canViewConsultations && (
                        <Button variant="outline" asChild>
                            <Link href={consultationsIndex()}>
                                Doctor consultation queue
                            </Link>
                        </Button>
                    )}
                </div>

                {!isSignedInToTriageRoom ? (
                    <Card>
                        <CardContent className="py-10 text-center">
                            <p className="font-medium">
                                Sign in to a triage room using the Room button
                                in the header to view its patients.
                            </p>
                        </CardContent>
                    </Card>
                ) : (
                    <>
                        <QueueBrowser
                            entries={queueEntries.data}
                            selectedEntry={selectedEntry}
                            selectedEntryId={selectedEntryId}
                            onSelect={setSelectedEntryId}
                        />

                        {queueEntries.links.length > 3 && (
                            <nav
                                className="flex flex-wrap gap-2"
                                aria-label="Triage queue pages"
                            >
                                {queueEntries.links.map((link, index) => (
                                    <Button
                                        key={`${link.label}-${index}`}
                                        variant={
                                            link.active ? 'default' : 'outline'
                                        }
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

                        {selectedEntry && (
                            <div className="grid gap-4">
                                <Card>
                                    <CardHeader>
                                        <CardTitle>
                                            Latest saved vitals
                                        </CardTitle>
                                    </CardHeader>
                                    <CardContent>
                                        <LatestVitalsPanel
                                            vitals={selectedEntry.latest_vitals}
                                        />
                                    </CardContent>
                                </Card>

                                <Card>
                                    <CardHeader>
                                        <CardTitle>
                                            Record vitals ·{' '}
                                            {selectedEntry.patient.name}
                                        </CardTitle>
                                    </CardHeader>
                                    <CardContent className="grid gap-4">
                                        {canRecordVitals ? (
                                            <VitalsForm
                                                entryId={selectedEntry.id}
                                                visitId={selectedEntry.visit.id}
                                            />
                                        ) : (
                                            <p className="text-sm text-muted-foreground">
                                                You can view the triage queue
                                                but do not have permission to
                                                record measurements.
                                            </p>
                                        )}
                                        {canRecordVitals &&
                                            selectedEntry.status ===
                                                'triaged' && (
                                                <MoveToRoomForm
                                                    visitId={
                                                        selectedEntry.visit.id
                                                    }
                                                    rooms={consultationRooms}
                                                />
                                            )}
                                    </CardContent>
                                </Card>
                            </div>
                        )}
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
