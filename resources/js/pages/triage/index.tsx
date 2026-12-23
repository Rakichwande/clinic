import { Head, Link } from '@inertiajs/react';
import { MoveToRoomForm } from '@/components/triage/move-to-room-form';
import { VitalsForm } from '@/components/triage/vitals-form';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { index as consultationsIndex } from '@/routes/consultations';
import { index as triageIndex } from '@/routes/triage';

type TriageQueueEntry = {
    id: string;
    emergency: boolean;
    status: 'waiting' | 'triaged';
    queued_at: string;
    from_room: string | null;
    minutes_since_arrived: number | null;
    patient: {
        name: string;
        patient_number: string;
        age_years: number | null;
        age_estimated: boolean;
    };
    visit: {
        id: string;
    };
};

type PaginatedQueue = {
    data: TriageQueueEntry[];
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
};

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
    return (
        <>
            <Head title="Triage" />

            <div className="grid gap-6">
                <div>
                    <h1 className="text-2xl font-semibold">Triage</h1>
                    <p className="text-sm text-muted-foreground">
                        Manage patients assigned to your triage room.
                    </p>
                    <p className="mt-2 text-sm text-muted-foreground">
                        Age-based abnormal flags use only clinician-approved
                        reference ranges configured on this server. No ranges
                        are preloaded.
                    </p>
                    {canViewConsultations && (
                        <Button variant="outline" asChild className="mt-3">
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
                ) : queueEntries.data.length === 0 ? (
                    <Card>
                        <CardContent className="py-10 text-center">
                            <p className="font-medium">
                                No patients are assigned to this triage room.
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
                                                {' · '}
                                                {entry.patient.age_years ===
                                                null
                                                    ? 'Age not recorded'
                                                    : `${entry.patient.age_years} years${entry.patient.age_estimated ? ' (estimated)' : ''}`}
                                            </p>
                                            <p className="text-sm text-muted-foreground">
                                                From:{' '}
                                                {entry.from_room ?? 'Unknown'}
                                                {' · Mins: '}
                                                {entry.minutes_since_arrived ??
                                                    '—'}
                                            </p>
                                        </div>
                                        {entry.emergency && (
                                            <Badge variant="destructive">
                                                Emergency
                                            </Badge>
                                        )}
                                    </div>
                                </CardHeader>
                                <CardContent>
                                    {canRecordVitals ? (
                                        <VitalsForm
                                            entryId={entry.id}
                                            visitId={entry.visit.id}
                                        />
                                    ) : (
                                        <p className="text-sm text-muted-foreground">
                                            You can view the triage queue but do
                                            not have permission to record
                                            measurements.
                                        </p>
                                    )}
                                    {canRecordVitals &&
                                        entry.status === 'triaged' && (
                                            <MoveToRoomForm
                                                visitId={entry.visit.id}
                                                rooms={consultationRooms}
                                            />
                                        )}
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                )}

                {queueEntries.links.length > 3 && (
                    <nav
                        className="flex flex-wrap gap-2"
                        aria-label="Triage queue pages"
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

TriageIndex.layout = {
    breadcrumbs: [
        {
            title: 'Triage',
            href: triageIndex(),
        },
    ],
};
