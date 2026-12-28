import { Head, Link } from '@inertiajs/react';
import ConsultationController from '@/actions/App/Http/Controllers/ConsultationController';
import { RoomTabs } from '@/components/room-tabs';
import type { StationRoom } from '@/components/room-tabs';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { index as consultationsIndex } from '@/routes/consultations';
import { index as setupIndex } from '@/routes/setup';

type QueueEntry = {
    id: string;
    emergency: boolean;
    room: string | null;
    from_lab: boolean;
    patient: {
        id: string;
        name: string;
        patient_number: string;
        age_years: number | null;
        age_estimated: boolean;
    };
    visit: {
        id: string;
        started_at: string;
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

export default function ConsultationsIndex({
    openVisits,
    queueEntries,
    canRecordConsultation,
    consultationRooms,
    selectedRoomId,
    canManageRooms,
}: {
    openVisits: { visit_id: string; name: string; patient_number: string }[];
    queueEntries: PaginatedQueue;
    canRecordConsultation: boolean;
    consultationRooms: StationRoom[];
    selectedRoomId: string | null;
    canManageRooms: boolean;
}) {
    return (
        <>
            <Head title="Doctor consultation queue" />

            <div className="grid gap-6">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold">
                            Doctor consultation queue
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Patients who have completed triage appear here.
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        {canManageRooms && (
                            <Button variant="outline" asChild>
                                <Link
                                    href={setupIndex({
                                        query: {
                                            tab: 'rooms',
                                            type: 'consultation',
                                        },
                                    })}
                                >
                                    Manage rooms
                                </Link>
                            </Button>
                        )}
                        <Button variant="outline" asChild>
                            <Link
                                href={consultationsIndex(
                                    selectedRoomId
                                        ? { query: { room: selectedRoomId } }
                                        : undefined,
                                )}
                            >
                                Refresh queue
                            </Link>
                        </Button>
                    </div>
                </div>

                {consultationRooms.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        This branch has no active consultation room.
                    </p>
                ) : (
                    <RoomTabs
                        label="Consultation rooms"
                        rooms={consultationRooms}
                        selectedRoomId={selectedRoomId}
                        href={(room) =>
                            consultationsIndex(
                                room ? { query: { room } } : undefined,
                            )
                        }
                    />
                )}

                {queueEntries.data.length === 0 ? (
                    <Card>
                        <CardContent className="py-10 text-center">
                            <p className="font-medium">
                                No patients are waiting for consultation.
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
                                                    : `Age ${entry.patient.age_years}${entry.patient.age_estimated ? ' (estimated)' : ''}`}
                                                {selectedRoomId === null &&
                                                    entry.room &&
                                                    ` · ${entry.room}`}
                                                {' · Visit started '}
                                                {new Date(
                                                    entry.visit.started_at,
                                                ).toLocaleString()}
                                            </p>
                                        </div>
                                        {entry.from_lab && (
                                            <Badge>Back from lab</Badge>
                                        )}
                                        {entry.emergency && (
                                            <Badge variant="destructive">
                                                Emergency
                                            </Badge>
                                        )}
                                    </div>
                                </CardHeader>
                                <CardContent>
                                    {canRecordConsultation ? (
                                        <Button asChild>
                                            <Link
                                                href={ConsultationController.show.url(
                                                    entry.visit.id,
                                                )}
                                            >
                                                Review and consult
                                            </Link>
                                        </Button>
                                    ) : (
                                        <p className="text-sm text-muted-foreground">
                                            You can view the queue but do not
                                            have permission to record a
                                            consultation.
                                        </p>
                                    )}
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                )}

                {openVisits.length > 0 && (
                    <section className="grid gap-2">
                        <h2 className="font-semibold">
                            Seen, visit still open
                        </h2>
                        {openVisits.map((open) => (
                            <Link
                                key={open.visit_id}
                                href={ConsultationController.show.url(
                                    open.visit_id,
                                )}
                                className="text-sm underline underline-offset-4"
                            >
                                {open.name} · {open.patient_number}
                            </Link>
                        ))}
                    </section>
                )}

                {queueEntries.links.length > 3 && (
                    <nav
                        className="flex flex-wrap gap-2"
                        aria-label="Consultation queue pages"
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

ConsultationsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Consultations',
            href: consultationsIndex(),
        },
    ],
};
