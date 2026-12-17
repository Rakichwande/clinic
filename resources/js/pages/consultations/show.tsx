import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import ConsultationController from '@/actions/App/Http/Controllers/ConsultationController';
import OrderController from '@/actions/App/Http/Controllers/OrderController';
import PrescriptionController from '@/actions/App/Http/Controllers/PrescriptionController';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as consultationsIndex } from '@/routes/consultations';

type DiagnosisFormData = {
    diagnosis: string;
    icd_code: string;
    type: 'provisional' | 'confirmed';
};

type ConsultationFormData = {
    chief_complaint: string;
    history: string;
    examination: string;
    assessment: string;
    plan: string;
    diagnoses: DiagnosisFormData[];
};

type TestOrderFormData = {
    service_id: string;
    clinical_notes: string;
};

type PrescriptionSource = 'stock' | 'external';

type PrescriptionFormData = {
    source: PrescriptionSource;
    product_id: string;
    external_name: string;
    dose: string;
    route: string;
    frequency: string;
    duration: string;
    quantity: string;
    instructions: string;
};

type AvailableProduct = {
    id: string;
    name: string;
    generic_name: string | null;
    dosage_form: string | null;
    strength: string | null;
    unit: string;
    available_quantity: string;
};

type VisitPrescription = {
    id: string;
    medicine_name: string;
    strength: string | null;
    dosage_form: string | null;
    external: boolean;
    dose: string | null;
    route: string | null;
    frequency: string | null;
    duration: string | null;
    quantity: string | null;
    instructions: string | null;
    prescribed_at: string;
};

type ApprovedLaboratoryResult = {
    id: string;
    test_name: string;
    component_name: string;
    value: string;
    unit: string | null;
    reference_range: string | null;
    notes: string | null;
    approved_by: string;
    approved_at: string;
};

type VitalRecord = {
    recorded_at: string;
    age_years: number | null;
    temperature_c: string | null;
    pulse_rate: number | null;
    respiratory_rate: number | null;
    systolic_bp: number | null;
    diastolic_bp: number | null;
    oxygen_saturation: number | null;
    weight_kg: string | null;
    height_cm: string | null;
    pain_score: number | null;
    abnormal_flags: string[];
    notes: string | null;
};

type HistoryDiagnosis = {
    diagnosis: string;
    icd_code: string | null;
    type: string;
};

type HistoryConsultation = {
    chief_complaint: string | null;
    history: string | null;
    examination: string | null;
    assessment: string | null;
    plan: string | null;
    recorded_at: string;
};

type CurrentConsultation = HistoryConsultation & {
    diagnoses: HistoryDiagnosis[];
};

type LaboratoryService = {
    id: string;
    name: string;
};

type HistoryVisit = {
    id: string;
    started_at: string;
    status: string;
    consultations: HistoryConsultation[];
    diagnoses: HistoryDiagnosis[];
    vitals: VitalRecord[];
};

type Visit = {
    id: string;
    started_at: string;
    emergency: boolean;
    patient: {
        id: string;
        name: string;
        patient_number: string;
        sex: string | null;
        age_years: number | null;
        age_estimated: boolean;
    };
};

function vitalMeasurements(vital: VitalRecord): Array<{
    label: string;
    value: string;
}> {
    return [
        {
            label: 'Temperature',
            value: vital.temperature_c ? `${vital.temperature_c} °C` : '',
        },
        {
            label: 'Pulse',
            value: vital.pulse_rate === null ? '' : `${vital.pulse_rate}/min`,
        },
        {
            label: 'Respiratory rate',
            value:
                vital.respiratory_rate === null
                    ? ''
                    : `${vital.respiratory_rate}/min`,
        },
        {
            label: 'Blood pressure',
            value:
                vital.systolic_bp === null || vital.diastolic_bp === null
                    ? ''
                    : `${vital.systolic_bp}/${vital.diastolic_bp} mmHg`,
        },
        {
            label: 'Oxygen saturation',
            value:
                vital.oxygen_saturation === null
                    ? ''
                    : `${vital.oxygen_saturation}%`,
        },
        {
            label: 'Weight',
            value: vital.weight_kg ? `${vital.weight_kg} kg` : '',
        },
        {
            label: 'Height',
            value: vital.height_cm ? `${vital.height_cm} cm` : '',
        },
        {
            label: 'Pain score',
            value: vital.pain_score === null ? '' : `${vital.pain_score}/10`,
        },
    ].filter((measurement) => measurement.value !== '');
}

function VitalSummary({ vital }: { vital: VitalRecord }) {
    return (
        <div className="grid gap-3 rounded-md border p-4">
            <p className="text-sm text-muted-foreground">
                Recorded {new Date(vital.recorded_at).toLocaleString()}
                {vital.age_years === null
                    ? ''
                    : ` · Age at recording: ${vital.age_years} years`}
            </p>
            <dl className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                {vitalMeasurements(vital).map((measurement) => (
                    <div key={measurement.label}>
                        <dt className="text-sm text-muted-foreground">
                            {measurement.label}
                        </dt>
                        <dd className="font-medium">{measurement.value}</dd>
                    </div>
                ))}
            </dl>
            {vital.abnormal_flags.length > 0 && (
                <div className="flex flex-wrap gap-2">
                    {vital.abnormal_flags.map((flag) => (
                        <Badge key={flag} variant="destructive">
                            Review {flag.replaceAll('_', ' ')}
                        </Badge>
                    ))}
                </div>
            )}
            {vital.notes && (
                <p className="text-sm whitespace-pre-wrap">{vital.notes}</p>
            )}
        </div>
    );
}

export default function ConsultationShow({
    visit,
    currentVitals,
    laboratoryResults,
    currentConsultation,
    visitHistory,
    canRecordConsultation,
    canOrderTests,
    laboratoryServices,
    canPrescribe,
    availableProducts,
    prescriptions,
}: {
    visit: Visit;
    currentVitals: VitalRecord[];
    laboratoryResults: ApprovedLaboratoryResult[];
    currentConsultation: CurrentConsultation | null;
    visitHistory: HistoryVisit[];
    canRecordConsultation: boolean;
    canOrderTests: boolean;
    laboratoryServices: LaboratoryService[];
    canPrescribe: boolean;
    availableProducts: AvailableProduct[];
    prescriptions: VisitPrescription[];
}) {
    const defaultPrescriptionSource: PrescriptionSource =
        availableProducts.length > 0 ? 'stock' : 'external';
    const [prescriptionSource, setPrescriptionSource] =
        useState<PrescriptionSource>(defaultPrescriptionSource);
    const form = useForm<ConsultationFormData>({
        chief_complaint: '',
        history: '',
        examination: '',
        assessment: '',
        plan: '',
        diagnoses: [],
    });
    const orderForm = useForm<TestOrderFormData>({
        service_id: '',
        clinical_notes: '',
    });
    const prescriptionForm = useForm<PrescriptionFormData>({
        source: defaultPrescriptionSource,
        product_id: '',
        external_name: '',
        dose: '',
        route: '',
        frequency: '',
        duration: '',
        quantity: '',
        instructions: '',
    });
    const visitError =
        'visit' in form.errors && typeof form.errors.visit === 'string'
            ? form.errors.visit
            : undefined;
    const orderVisitError =
        'visit' in orderForm.errors &&
        typeof orderForm.errors.visit === 'string'
            ? orderForm.errors.visit
            : undefined;

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post(ConsultationController.store.url(visit.id));
    }

    function submitTestOrder(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        orderForm.post(OrderController.store.url(visit.id), {
            onSuccess: () => orderForm.reset(),
        });
    }

    function changePrescriptionSource(source: PrescriptionSource) {
        setPrescriptionSource(source);
        prescriptionForm.setData({
            ...prescriptionForm.data,
            source,
            product_id: '',
            external_name: '',
        });
    }

    function submitPrescription(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        prescriptionForm.post(PrescriptionController.store.url(visit.id), {
            onSuccess: () => {
                prescriptionForm.reset();
                setPrescriptionSource(defaultPrescriptionSource);
                prescriptionForm.setData('source', defaultPrescriptionSource);
            },
        });
    }

    function updateDiagnosis(
        index: number,
        field: keyof DiagnosisFormData,
        value: string,
    ) {
        form.setData(
            'diagnoses',
            form.data.diagnoses.map((diagnosis, diagnosisIndex) =>
                diagnosisIndex === index
                    ? { ...diagnosis, [field]: value }
                    : diagnosis,
            ),
        );
    }

    return (
        <>
            <Head title={`Consultation · ${visit.patient.name}`} />

            <div className="grid gap-6">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div className="grid gap-2">
                        <h1 className="text-2xl font-semibold">
                            {visit.patient.name}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {visit.patient.patient_number}
                            {visit.patient.sex ? ` · ${visit.patient.sex}` : ''}
                            {visit.patient.age_years === null
                                ? ''
                                : ` · Age ${visit.patient.age_years}${visit.patient.age_estimated ? ' (estimated)' : ''}`}
                            {' · Visit started '}
                            {new Date(visit.started_at).toLocaleString()}
                        </p>
                        {visit.emergency && (
                            <Badge variant="destructive">Emergency</Badge>
                        )}
                    </div>
                    <Button variant="outline" asChild>
                        <Link href={consultationsIndex()}>
                            Back to consultation queue
                        </Link>
                    </Button>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Current visit vitals</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-3">
                        {currentVitals.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No vitals are recorded for this visit.
                            </p>
                        ) : (
                            currentVitals.map((vital) => (
                                <VitalSummary
                                    key={vital.recorded_at}
                                    vital={vital}
                                />
                            ))
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Approved laboratory results</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-3">
                        {laboratoryResults.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No approved laboratory results are available for
                                this visit.
                            </p>
                        ) : (
                            laboratoryResults.map((result) => (
                                <div
                                    key={result.id}
                                    className="grid gap-2 rounded-md border p-4"
                                >
                                    <div className="flex flex-wrap items-start justify-between gap-2">
                                        <div>
                                            <h3 className="font-medium">
                                                {result.test_name}
                                            </h3>
                                            <p className="text-sm text-muted-foreground">
                                                {result.component_name}
                                                {result.unit
                                                    ? ` · ${result.unit}`
                                                    : ''}
                                            </p>
                                        </div>
                                        <Badge>Approved</Badge>
                                    </div>
                                    <p className="whitespace-pre-wrap">
                                        {result.value}
                                    </p>
                                    {result.reference_range && (
                                        <p className="text-sm text-muted-foreground">
                                            Reference range:{' '}
                                            {result.reference_range}
                                        </p>
                                    )}
                                    {result.notes && (
                                        <p className="text-sm whitespace-pre-wrap">
                                            Notes: {result.notes}
                                        </p>
                                    )}
                                    <p className="text-sm text-muted-foreground">
                                        Approved by {result.approved_by}
                                        {' · '}
                                        {new Date(
                                            result.approved_at,
                                        ).toLocaleString()}
                                    </p>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Previous visit history</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4">
                        {visitHistory.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No previous visits are recorded.
                            </p>
                        ) : (
                            visitHistory.map((historyVisit) => (
                                <section
                                    key={historyVisit.id}
                                    className="grid gap-3 rounded-md border p-4"
                                >
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <h2 className="font-medium">
                                            Visit{' '}
                                            {new Date(
                                                historyVisit.started_at,
                                            ).toLocaleString()}
                                        </h2>
                                        <Badge variant="secondary">
                                            {historyVisit.status}
                                        </Badge>
                                    </div>

                                    {historyVisit.consultations.map(
                                        (consultation, index) => (
                                            <div
                                                key={`${consultation.recorded_at}-${index}`}
                                                className="grid gap-2 text-sm"
                                            >
                                                {consultation.chief_complaint && (
                                                    <p>
                                                        <strong>
                                                            Chief complaint:
                                                        </strong>{' '}
                                                        {
                                                            consultation.chief_complaint
                                                        }
                                                    </p>
                                                )}
                                                {consultation.history && (
                                                    <p className="whitespace-pre-wrap">
                                                        <strong>
                                                            History:
                                                        </strong>{' '}
                                                        {consultation.history}
                                                    </p>
                                                )}
                                                {consultation.examination && (
                                                    <p className="whitespace-pre-wrap">
                                                        <strong>
                                                            Examination:
                                                        </strong>{' '}
                                                        {
                                                            consultation.examination
                                                        }
                                                    </p>
                                                )}
                                                {consultation.assessment && (
                                                    <p className="whitespace-pre-wrap">
                                                        <strong>
                                                            Assessment:
                                                        </strong>{' '}
                                                        {
                                                            consultation.assessment
                                                        }
                                                    </p>
                                                )}
                                                {consultation.plan && (
                                                    <p className="whitespace-pre-wrap">
                                                        <strong>Plan:</strong>{' '}
                                                        {consultation.plan}
                                                    </p>
                                                )}
                                            </div>
                                        ),
                                    )}

                                    {historyVisit.diagnoses.length > 0 && (
                                        <div className="grid gap-2">
                                            <h3 className="text-sm font-medium">
                                                Diagnoses
                                            </h3>
                                            {historyVisit.diagnoses.map(
                                                (diagnosis, index) => (
                                                    <p
                                                        key={`${diagnosis.diagnosis}-${index}`}
                                                        className="text-sm"
                                                    >
                                                        {diagnosis.diagnosis}
                                                        {diagnosis.icd_code
                                                            ? ` (${diagnosis.icd_code})`
                                                            : ''}
                                                        {' · '}
                                                        {diagnosis.type}
                                                    </p>
                                                ),
                                            )}
                                        </div>
                                    )}

                                    {historyVisit.vitals.map((vital, index) => (
                                        <VitalSummary
                                            key={`${vital.recorded_at}-${index}`}
                                            vital={vital}
                                        />
                                    ))}
                                </section>
                            ))
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Consultation notes and diagnoses</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {currentConsultation ? (
                            <div className="grid gap-3">
                                <p className="text-sm text-muted-foreground">
                                    Recorded{' '}
                                    {new Date(
                                        currentConsultation.recorded_at,
                                    ).toLocaleString()}
                                </p>
                                {currentConsultation.chief_complaint && (
                                    <p className="whitespace-pre-wrap">
                                        <strong>Chief complaint:</strong>{' '}
                                        {currentConsultation.chief_complaint}
                                    </p>
                                )}
                                {currentConsultation.history && (
                                    <p className="whitespace-pre-wrap">
                                        <strong>History:</strong>{' '}
                                        {currentConsultation.history}
                                    </p>
                                )}
                                {currentConsultation.examination && (
                                    <p className="whitespace-pre-wrap">
                                        <strong>Examination:</strong>{' '}
                                        {currentConsultation.examination}
                                    </p>
                                )}
                                {currentConsultation.assessment && (
                                    <p className="whitespace-pre-wrap">
                                        <strong>Assessment:</strong>{' '}
                                        {currentConsultation.assessment}
                                    </p>
                                )}
                                {currentConsultation.plan && (
                                    <p className="whitespace-pre-wrap">
                                        <strong>Plan:</strong>{' '}
                                        {currentConsultation.plan}
                                    </p>
                                )}
                                {currentConsultation.diagnoses.length > 0 && (
                                    <div className="grid gap-2">
                                        <h3 className="font-medium">
                                            Diagnoses
                                        </h3>
                                        {currentConsultation.diagnoses.map(
                                            (diagnosis, index) => (
                                                <p
                                                    key={`${diagnosis.diagnosis}-${index}`}
                                                    className="text-sm"
                                                >
                                                    {diagnosis.diagnosis}
                                                    {diagnosis.icd_code
                                                        ? ` (${diagnosis.icd_code})`
                                                        : ''}
                                                    {' · '}
                                                    {diagnosis.type}
                                                </p>
                                            ),
                                        )}
                                    </div>
                                )}
                            </div>
                        ) : canRecordConsultation ? (
                            <form onSubmit={submit} className="grid gap-4">
                                <div className="grid gap-2">
                                    <Label htmlFor="chief_complaint">
                                        Chief complaint
                                    </Label>
                                    <textarea
                                        id="chief_complaint"
                                        value={form.data.chief_complaint}
                                        onChange={(event) =>
                                            form.setData(
                                                'chief_complaint',
                                                event.target.value,
                                            )
                                        }
                                        maxLength={2000}
                                        rows={3}
                                        required
                                        className="rounded-md border border-input bg-background px-3 py-2 text-sm"
                                    />
                                    <InputError
                                        message={form.errors.chief_complaint}
                                    />
                                </div>

                                {(
                                    [
                                        [
                                            'history',
                                            'History of present illness',
                                        ],
                                        ['examination', 'Examination'],
                                        ['assessment', 'Assessment'],
                                        ['plan', 'Plan'],
                                    ] as const
                                ).map(([field, label]) => (
                                    <div key={field} className="grid gap-2">
                                        <Label htmlFor={field}>{label}</Label>
                                        <textarea
                                            id={field}
                                            value={form.data[field]}
                                            onChange={(event) =>
                                                form.setData(
                                                    field,
                                                    event.target.value,
                                                )
                                            }
                                            maxLength={5000}
                                            rows={3}
                                            className="rounded-md border border-input bg-background px-3 py-2 text-sm"
                                        />
                                        <InputError
                                            message={form.errors[field]}
                                        />
                                    </div>
                                ))}

                                <div className="grid gap-3">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <h2 className="font-medium">
                                            Diagnoses
                                        </h2>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={() =>
                                                form.setData('diagnoses', [
                                                    ...form.data.diagnoses,
                                                    {
                                                        diagnosis: '',
                                                        icd_code: '',
                                                        type: 'provisional',
                                                    },
                                                ])
                                            }
                                            disabled={
                                                form.data.diagnoses.length >= 10
                                            }
                                        >
                                            Add diagnosis
                                        </Button>
                                    </div>
                                    <InputError
                                        message={form.errors.diagnoses}
                                    />
                                    {form.data.diagnoses.map(
                                        (diagnosis, index) => (
                                            <div
                                                key={index}
                                                className="grid gap-3 rounded-md border p-4 sm:grid-cols-2"
                                            >
                                                <div className="grid gap-2">
                                                    <Label
                                                        htmlFor={`diagnosis-${index}`}
                                                    >
                                                        Diagnosis
                                                    </Label>
                                                    <Input
                                                        id={`diagnosis-${index}`}
                                                        value={
                                                            diagnosis.diagnosis
                                                        }
                                                        onChange={(event) =>
                                                            updateDiagnosis(
                                                                index,
                                                                'diagnosis',
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                        maxLength={1000}
                                                    />
                                                    <InputError
                                                        message={
                                                            form.errors[
                                                                `diagnoses.${index}.diagnosis`
                                                            ]
                                                        }
                                                    />
                                                </div>
                                                <div className="grid gap-2">
                                                    <Label
                                                        htmlFor={`icd-code-${index}`}
                                                    >
                                                        ICD code (optional)
                                                    </Label>
                                                    <Input
                                                        id={`icd-code-${index}`}
                                                        value={
                                                            diagnosis.icd_code
                                                        }
                                                        onChange={(event) =>
                                                            updateDiagnosis(
                                                                index,
                                                                'icd_code',
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                        maxLength={50}
                                                    />
                                                    <InputError
                                                        message={
                                                            form.errors[
                                                                `diagnoses.${index}.icd_code`
                                                            ]
                                                        }
                                                    />
                                                </div>
                                                <div className="grid gap-2">
                                                    <Label
                                                        htmlFor={`diagnosis-type-${index}`}
                                                    >
                                                        Certainty
                                                    </Label>
                                                    <select
                                                        id={`diagnosis-type-${index}`}
                                                        value={diagnosis.type}
                                                        onChange={(event) =>
                                                            updateDiagnosis(
                                                                index,
                                                                'type',
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                        className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                                                    >
                                                        <option value="provisional">
                                                            Provisional
                                                        </option>
                                                        <option value="confirmed">
                                                            Confirmed
                                                        </option>
                                                    </select>
                                                    <InputError
                                                        message={
                                                            form.errors[
                                                                `diagnoses.${index}.type`
                                                            ]
                                                        }
                                                    />
                                                </div>
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    className="self-end"
                                                    onClick={() =>
                                                        form.setData(
                                                            'diagnoses',
                                                            form.data.diagnoses.filter(
                                                                (
                                                                    _,
                                                                    diagnosisIndex,
                                                                ) =>
                                                                    diagnosisIndex !==
                                                                    index,
                                                            ),
                                                        )
                                                    }
                                                >
                                                    Remove diagnosis
                                                </Button>
                                            </div>
                                        ),
                                    )}
                                </div>

                                <InputError message={visitError} />
                                <Button
                                    type="submit"
                                    disabled={form.processing}
                                    className="justify-self-start"
                                >
                                    {form.processing
                                        ? 'Saving…'
                                        : 'Record consultation'}
                                </Button>
                            </form>
                        ) : (
                            <p className="text-sm text-muted-foreground">
                                You can review this visit but do not have
                                permission to record a consultation.
                            </p>
                        )}
                    </CardContent>
                </Card>

                {canOrderTests && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Order a laboratory test</CardTitle>
                        </CardHeader>
                        <CardContent>
                            {laboratoryServices.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    No active laboratory services are configured
                                    for this facility.
                                </p>
                            ) : (
                                <form
                                    onSubmit={submitTestOrder}
                                    className="grid gap-4"
                                >
                                    <div className="grid gap-2">
                                        <Label htmlFor="service_id">Test</Label>
                                        <select
                                            id="service_id"
                                            value={orderForm.data.service_id}
                                            onChange={(event) =>
                                                orderForm.setData(
                                                    'service_id',
                                                    event.target.value,
                                                )
                                            }
                                            required
                                            className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                                        >
                                            <option value="">
                                                Select a test
                                            </option>
                                            {laboratoryServices.map(
                                                (service) => (
                                                    <option
                                                        key={service.id}
                                                        value={service.id}
                                                    >
                                                        {service.name}
                                                    </option>
                                                ),
                                            )}
                                        </select>
                                        <InputError
                                            message={
                                                orderForm.errors.service_id
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="clinical_notes">
                                            Clinical notes (optional)
                                        </Label>
                                        <textarea
                                            id="clinical_notes"
                                            value={
                                                orderForm.data.clinical_notes
                                            }
                                            onChange={(event) =>
                                                orderForm.setData(
                                                    'clinical_notes',
                                                    event.target.value,
                                                )
                                            }
                                            maxLength={2000}
                                            rows={3}
                                            className="rounded-md border border-input bg-background px-3 py-2 text-sm"
                                        />
                                        <InputError
                                            message={
                                                orderForm.errors.clinical_notes
                                            }
                                        />
                                    </div>
                                    <InputError message={orderVisitError} />
                                    <Button
                                        type="submit"
                                        disabled={orderForm.processing}
                                        className="justify-self-start"
                                    >
                                        {orderForm.processing
                                            ? 'Ordering…'
                                            : 'Order test'}
                                    </Button>
                                </form>
                            )}
                        </CardContent>
                    </Card>
                )}

                {canPrescribe && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Prescribe medicine</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-5">
                            <form
                                onSubmit={submitPrescription}
                                className="grid gap-4"
                            >
                                <fieldset className="grid gap-2">
                                    <legend className="text-sm font-medium">
                                        Medicine source
                                    </legend>
                                    <div className="flex flex-wrap gap-4">
                                        <label className="flex items-center gap-2 text-sm">
                                            <input
                                                type="radio"
                                                name="prescription_source"
                                                value="stock"
                                                checked={
                                                    prescriptionSource ===
                                                    'stock'
                                                }
                                                disabled={
                                                    availableProducts.length ===
                                                    0
                                                }
                                                onChange={() =>
                                                    changePrescriptionSource(
                                                        'stock',
                                                    )
                                                }
                                            />
                                            Facility stock
                                        </label>
                                        <label className="flex items-center gap-2 text-sm">
                                            <input
                                                type="radio"
                                                name="prescription_source"
                                                value="external"
                                                checked={
                                                    prescriptionSource ===
                                                    'external'
                                                }
                                                onChange={() =>
                                                    changePrescriptionSource(
                                                        'external',
                                                    )
                                                }
                                            />
                                            External prescription
                                        </label>
                                    </div>
                                    <InputError
                                        message={prescriptionForm.errors.source}
                                    />
                                </fieldset>

                                {prescriptionSource === 'stock' ? (
                                    <div className="grid gap-2">
                                        <Label htmlFor="prescription_product_id">
                                            Available medicine
                                        </Label>
                                        <select
                                            id="prescription_product_id"
                                            value={
                                                prescriptionForm.data.product_id
                                            }
                                            onChange={(event) =>
                                                prescriptionForm.setData(
                                                    'product_id',
                                                    event.target.value,
                                                )
                                            }
                                            required
                                            className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                                        >
                                            <option value="">
                                                Select medicine
                                            </option>
                                            {availableProducts.map(
                                                (product) => (
                                                    <option
                                                        key={product.id}
                                                        value={product.id}
                                                    >
                                                        {product.name}
                                                        {product.strength
                                                            ? ` · ${product.strength}`
                                                            : ''}
                                                        {product.dosage_form
                                                            ? ` · ${product.dosage_form}`
                                                            : ''}
                                                        {` · ${product.available_quantity} ${product.unit}`}
                                                    </option>
                                                ),
                                            )}
                                        </select>
                                        <InputError
                                            message={
                                                prescriptionForm.errors
                                                    .product_id
                                            }
                                        />
                                    </div>
                                ) : (
                                    <div className="grid gap-2">
                                        <Label htmlFor="external_name">
                                            External medicine
                                        </Label>
                                        <Input
                                            id="external_name"
                                            value={
                                                prescriptionForm.data
                                                    .external_name
                                            }
                                            onChange={(event) =>
                                                prescriptionForm.setData(
                                                    'external_name',
                                                    event.target.value,
                                                )
                                            }
                                            maxLength={255}
                                            required
                                        />
                                        <InputError
                                            message={
                                                prescriptionForm.errors
                                                    .external_name
                                            }
                                        />
                                        <p className="text-sm text-muted-foreground">
                                            External prescriptions are printed
                                            and are not billed by this step.
                                        </p>
                                    </div>
                                )}

                                <div className="grid gap-3 sm:grid-cols-2">
                                    {(
                                        [
                                            ['dose', 'Dose'],
                                            ['route', 'Route'],
                                            ['frequency', 'Frequency'],
                                            ['duration', 'Duration'],
                                        ] as const
                                    ).map(([field, label]) => (
                                        <div key={field} className="grid gap-2">
                                            <Label
                                                htmlFor={`prescription_${field}`}
                                            >
                                                {label}
                                            </Label>
                                            <Input
                                                id={`prescription_${field}`}
                                                value={
                                                    prescriptionForm.data[field]
                                                }
                                                onChange={(event) =>
                                                    prescriptionForm.setData(
                                                        field,
                                                        event.target.value,
                                                    )
                                                }
                                                maxLength={
                                                    field === 'route' ? 50 : 100
                                                }
                                                required
                                            />
                                            <InputError
                                                message={
                                                    prescriptionForm.errors[
                                                        field
                                                    ]
                                                }
                                            />
                                        </div>
                                    ))}
                                    <div className="grid gap-2">
                                        <Label htmlFor="prescription_quantity">
                                            Quantity
                                        </Label>
                                        <Input
                                            id="prescription_quantity"
                                            type="number"
                                            min="0.001"
                                            step="0.001"
                                            value={
                                                prescriptionForm.data.quantity
                                            }
                                            onChange={(event) =>
                                                prescriptionForm.setData(
                                                    'quantity',
                                                    event.target.value,
                                                )
                                            }
                                            required
                                        />
                                        <InputError
                                            message={
                                                prescriptionForm.errors.quantity
                                            }
                                        />
                                    </div>
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="prescription_instructions">
                                        Instructions (optional)
                                    </Label>
                                    <textarea
                                        id="prescription_instructions"
                                        value={
                                            prescriptionForm.data.instructions
                                        }
                                        onChange={(event) =>
                                            prescriptionForm.setData(
                                                'instructions',
                                                event.target.value,
                                            )
                                        }
                                        maxLength={5000}
                                        rows={3}
                                        className="rounded-md border border-input bg-background px-3 py-2 text-sm"
                                    />
                                    <InputError
                                        message={
                                            prescriptionForm.errors.instructions
                                        }
                                    />
                                </div>

                                <InputError
                                    message={
                                        'visit' in prescriptionForm.errors &&
                                        typeof prescriptionForm.errors.visit ===
                                            'string'
                                            ? prescriptionForm.errors.visit
                                            : undefined
                                    }
                                />
                                <Button
                                    type="submit"
                                    disabled={prescriptionForm.processing}
                                    className="justify-self-start"
                                >
                                    {prescriptionForm.processing
                                        ? 'Saving…'
                                        : 'Record prescription'}
                                </Button>
                            </form>

                            {prescriptions.length > 0 && (
                                <div className="grid gap-3 border-t pt-4">
                                    <h3 className="font-medium">
                                        Prescriptions for this visit
                                    </h3>
                                    {prescriptions.map((prescription) => (
                                        <div
                                            key={prescription.id}
                                            className="grid gap-2 rounded-md border p-4 sm:grid-cols-[1fr_auto]"
                                        >
                                            <div className="grid gap-1 text-sm">
                                                <p className="font-medium">
                                                    {prescription.medicine_name}
                                                    {prescription.strength
                                                        ? ` · ${prescription.strength}`
                                                        : ''}
                                                </p>
                                                <p>
                                                    {prescription.dose} ·{' '}
                                                    {prescription.route} ·{' '}
                                                    {prescription.frequency} ·{' '}
                                                    {prescription.duration} ·{' '}
                                                    {prescription.quantity}
                                                </p>
                                                {prescription.instructions && (
                                                    <p className="whitespace-pre-wrap">
                                                        {
                                                            prescription.instructions
                                                        }
                                                    </p>
                                                )}
                                                <p className="text-muted-foreground">
                                                    {prescription.external
                                                        ? 'External'
                                                        : 'Facility stock'}
                                                    {' · '}
                                                    {new Date(
                                                        prescription.prescribed_at,
                                                    ).toLocaleString()}
                                                </p>
                                            </div>
                                            {prescription.external && (
                                                <Button
                                                    variant="outline"
                                                    asChild
                                                    className="print:hidden"
                                                >
                                                    <Link
                                                        href={PrescriptionController.print.url(
                                                            {
                                                                visit: visit.id,
                                                                prescription:
                                                                    prescription.id,
                                                            },
                                                        )}
                                                    >
                                                        Print external
                                                        prescription
                                                    </Link>
                                                </Button>
                                            )}
                                        </div>
                                    ))}
                                </div>
                            )}
                        </CardContent>
                    </Card>
                )}
            </div>
        </>
    );
}

ConsultationShow.layout = {
    breadcrumbs: [
        {
            title: 'Consultations',
            href: consultationsIndex(),
        },
    ],
};
