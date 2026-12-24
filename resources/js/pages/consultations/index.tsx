import { Head, Link } from '@inertiajs/react';
import ConsultationController from '@/actions/App/Http/Controllers/ConsultationController';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { index as consultationsIndex } from '@/routes/consultations';

type QueueEntry = {
    id: string;
    emergency: boolean;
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
    isSignedInToConsultationRoom,
    canRecordConsultation,
}: {
    openVisits: { visit_id: string; name: string; patient_number: string }[];
    queueEntries: PaginatedQueue;
    isSignedInToConsultationRoom: boolean;
    canRecordConsultation: boolean;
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
                    <Button variant="outline" asChild>
                        <Link href={consultationsIndex()}>Refresh queue</Link>
                    </Button>
                </div>

                {!isSignedInToConsultationRoom ? (
                    <Card>
                        <CardContent className="py-10 text-center">
                            <p className="font-medium">
                                Sign in to a consultation room using the Room
                                button in the header to view its patients.
                            </p>
                        </CardContent>
                    </Card>
                ) : queueEntries.data.length === 0 ? (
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
