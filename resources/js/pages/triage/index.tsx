import { Form, Head, Link } from '@inertiajs/react';
import TriageController from '@/actions/App/Http/Controllers/TriageController';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as consultationsIndex } from '@/routes/consultations';
import { index as triageIndex } from '@/routes/triage';

type TriageQueueEntry = {
    id: string;
    emergency: boolean;
    queued_at: string;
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

type MeasurementFieldProps = {
    id: string;
    name: string;
    label: string;
    error?: string;
    step?: string;
    min?: number;
    max?: number;
};

function MeasurementField({
    id,
    name,
    label,
    error,
    step = '1',
    min = 0,
    max,
}: MeasurementFieldProps) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>{label}</Label>
            <Input
                id={id}
                name={name}
                type="number"
                step={step}
                min={min}
                max={max}
            />
            <InputError message={error} />
        </div>
    );
}

export default function TriageIndex({
    queueEntries,
    canRecordVitals,
    canViewConsultations,
}: {
    queueEntries: PaginatedQueue;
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
                        Record observations for patients waiting for triage.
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

                {queueEntries.data.length === 0 ? (
                    <Card>
                        <CardContent className="py-10 text-center">
                            <p className="font-medium">
                                No patients are waiting for triage.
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
                                        <Form
                                            {...TriageController.store.form(
                                                entry.visit.id,
                                            )}
                                            resetOnSuccess
                                            className="grid gap-4"
                                        >
                                            {({ errors, processing }) => (
                                                <>
                                                    <InputError
                                                        message={errors.visit}
                                                    />
                                                    <InputError
                                                        message={errors.vitals}
                                                    />
                                                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                                        <MeasurementField
                                                            id={`temperature-${entry.id}`}
                                                            name="temperature_c"
                                                            label="Temperature (°C)"
                                                            step="0.1"
                                                            max={100}
                                                            error={
                                                                errors.temperature_c
                                                            }
                                                        />
                                                        <MeasurementField
                                                            id={`pulse-${entry.id}`}
                                                            name="pulse_rate"
                                                            label="Pulse (beats/min)"
                                                            max={1000}
                                                            error={
                                                                errors.pulse_rate
                                                            }
                                                        />
                                                        <MeasurementField
                                                            id={`respiratory-${entry.id}`}
                                                            name="respiratory_rate"
                                                            label="Respiratory rate (breaths/min)"
                                                            max={1000}
                                                            error={
                                                                errors.respiratory_rate
                                                            }
                                                        />
                                                        <MeasurementField
                                                            id={`systolic-${entry.id}`}
                                                            name="systolic_bp"
                                                            label="Systolic blood pressure (mmHg)"
                                                            max={1000}
                                                            error={
                                                                errors.systolic_bp
                                                            }
                                                        />
                                                        <MeasurementField
                                                            id={`diastolic-${entry.id}`}
                                                            name="diastolic_bp"
                                                            label="Diastolic blood pressure (mmHg)"
                                                            max={1000}
                                                            error={
                                                                errors.diastolic_bp
                                                            }
                                                        />
                                                        <MeasurementField
                                                            id={`oxygen-${entry.id}`}
                                                            name="oxygen_saturation"
                                                            label="Oxygen saturation (%)"
                                                            max={100}
                                                            error={
                                                                errors.oxygen_saturation
                                                            }
                                                        />
                                                        <MeasurementField
                                                            id={`weight-${entry.id}`}
                                                            name="weight_kg"
                                                            label="Weight (kg)"
                                                            step="0.01"
                                                            max={1000}
                                                            error={
                                                                errors.weight_kg
                                                            }
                                                        />
                                                        <MeasurementField
                                                            id={`height-${entry.id}`}
                                                            name="height_cm"
                                                            label="Height (cm)"
                                                            step="0.01"
                                                            max={300}
                                                            error={
                                                                errors.height_cm
                                                            }
                                                        />
                                                        <MeasurementField
                                                            id={`pain-${entry.id}`}
                                                            name="pain_score"
                                                            label="Pain score (0-10)"
                                                            max={10}
                                                            error={
                                                                errors.pain_score
                                                            }
                                                        />
                                                    </div>
                                                    <div className="grid gap-2">
                                                        <Label
                                                            htmlFor={`notes-${entry.id}`}
                                                        >
                                                            Notes
                                                        </Label>
                                                        <textarea
                                                            id={`notes-${entry.id}`}
                                                            name="notes"
                                                            maxLength={2000}
                                                            rows={3}
                                                            className="rounded-md border border-input bg-background px-3 py-2 text-sm"
                                                        />
                                                        <InputError
                                                            message={
                                                                errors.notes
                                                            }
                                                        />
                                                    </div>
                                                    <Button
                                                        disabled={processing}
                                                        className="justify-self-start"
                                                    >
                                                        {processing
                                                            ? 'Saving…'
                                                            : 'Record vitals'}
                                                    </Button>
                                                </>
                                            )}
                                        </Form>
                                    ) : (
                                        <p className="text-sm text-muted-foreground">
                                            You can view the triage queue but do
                                            not have permission to record
                                            measurements.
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
