import { OrderAndSend } from '@/components/consultation/order-and-send';
import type { DiagnosisRow } from '@/components/consultation/diagnoses-panel';
import { DiagnosesPanel } from '@/components/consultation/diagnoses-panel';
import HandOverController from '@/actions/App/Http/Controllers/HandOverController';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { ActionsMenu } from '@/components/consultation/actions-menu';
import { DoctorPanel } from '@/components/consultation/doctor-panel';
import { FinishConsultationForm } from '@/components/consultation/finish-consultation-form';
import type { ClinicalEntry } from '@/components/consultation/types';
import OrderController from '@/actions/App/Http/Controllers/OrderController';
import PrescriptionController from '@/actions/App/Http/Controllers/PrescriptionController';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as consultationsIndex } from '@/routes/consultations';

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
    next_expiry: string;
    price: { currency: string; amount: string } | null;
};

type VisitPrescription = {
    id: string;
    status: string;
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
    interpretation: string | null;
    is_anomalous: boolean;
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
    canSendToLab,
    handover,
    diagnosisHistory,
    canAddDiagnosis,
    canOrderAndSend,
    canPrescribe,
    availableProducts,
    prescriptions,
    clinicalEntries,
    canEditClinicalEntries,
}: {
    visit: Visit;
    currentVitals: VitalRecord[];
    laboratoryResults: ApprovedLaboratoryResult[];
    currentConsultation: CurrentConsultation | null;
    visitHistory: HistoryVisit[];
    canRecordConsultation: boolean;
    canOrderTests: boolean;
    laboratoryServices: LaboratoryService[];
    canSendToLab: boolean;
    handover: { canSend: boolean; note: string | null };
    diagnosisHistory: DiagnosisRow[];
    canAddDiagnosis: boolean;
    canOrderAndSend: boolean;
    canPrescribe: boolean;
    availableProducts: AvailableProduct[];
    prescriptions: VisitPrescription[];
    clinicalEntries: ClinicalEntry[];
    canEditClinicalEntries: boolean;
}) {
    const allergies = clinicalEntries
        .filter((entry) => entry.category === 'allergy')
        .map((entry) => entry.body);
    const defaultPrescriptionSource: PrescriptionSource =
        availableProducts.length > 0 ? 'stock' : 'external';
    const [prescriptionSource, setPrescriptionSource] =
        useState<PrescriptionSource>(defaultPrescriptionSource);
    const [course, setCourse] = useState({
        perDose: '',
        perDay: '',
        days: '',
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
    const orderVisitError =
        'visit' in orderForm.errors &&
        typeof orderForm.errors.visit === 'string'
            ? orderForm.errors.visit
            : undefined;

    const [handoverError, setHandoverError] = useState<string>();

    function handOver(url: string) {
        router.post(
            url,
            {},
            { onError: (errors) => setHandoverError(errors.visit) },
        );
    }

    function sendToLab() {
        router.post(OrderController.sendToLab.url(visit.id));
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

    function changeCourse(field: keyof typeof course, value: string) {
        const next = { ...course, [field]: value };
        setCourse(next);
        const total =
            Number(next.perDose) * Number(next.perDay) * Number(next.days);

        if (total > 0) {
            const unit = availableProducts.find(
                (product) => product.id === prescriptionForm.data.product_id,
            )?.unit;
            prescriptionForm.setData((data) => ({
                ...data,
                dose: `${next.perDose}${unit ? ` ${unit}` : ''}`,
                frequency: `${next.perDay} times a day`,
                duration: `${next.days} days`,
                // Stock is billed in whole units, so round up.
                quantity: String(
                    prescriptionSource === 'stock'
                        ? Math.ceil(total - 1e-9)
                        : total,
                ),
            }));
        }
    }

    function submitPrescription(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        prescriptionForm.post(PrescriptionController.store.url(visit.id), {
            onSuccess: () => {
                prescriptionForm.reset();
                setCourse({ perDose: '', perDay: '', days: '' });
                setPrescriptionSource(defaultPrescriptionSource);
                prescriptionForm.setData('source', defaultPrescriptionSource);
            },
        });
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
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" asChild>
                            <Link href={consultationsIndex()}>
                                Back to consultation queue
                            </Link>
                        </Button>
                        {handover.note && (
                            <p className="text-sm text-warning">
                                Sent back: {handover.note}
                            </p>
                        )}
                        {handover.canSend && (
                            <>
                                <Button
                                    onClick={() =>
                                        handOver(
                                            HandOverController.toBilling.url(
                                                visit.id,
                                            ),
                                        )
                                    }
                                >
                                    Send to billing
                                </Button>
                                <Button
                                    variant="outline"
                                    onClick={() =>
                                        handOver(
                                            HandOverController.close.url(
                                                visit.id,
                                            ),
                                        )
                                    }
                                >
                                    Finish visit
                                </Button>
                                <InputError message={handoverError} />
                            </>
                        )}
                        {canSendToLab && (
                            <Button variant="outline" onClick={sendToLab}>
                                Send to lab
                            </Button>
                        )}
                        <ActionsMenu
                            onSendToLab={canSendToLab ? sendToLab : undefined}
                            visitId={visit.id}
                            canOrderTests={canOrderTests}
                            canPrescribe={canPrescribe}
                        />
                    </div>
                </div>

                {allergies.length > 0 && (
                    <p
                        role="alert"
                        className="rounded-md border border-destructive px-4 py-2 text-sm font-semibold text-destructive"
                    >
                        Allergies: {allergies.join(', ')}
                    </p>
                )}

                <DoctorPanel
                    visitId={visit.id}
                    vitals={currentVitals[0]}
                    entries={clinicalEntries}
                    canEdit={canEditClinicalEntries}
                />

                <DiagnosesPanel
                    visitId={visit.id}
                    rows={diagnosisHistory}
                    canAdd={canAddDiagnosis}
                />
                {canOrderAndSend && laboratoryServices.length > 0 && (
                    <OrderAndSend
                        visitId={visit.id}
                        services={laboratoryServices}
                    />
                )}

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
                            <FinishConsultationForm
                                visitId={visit.id}
                                entries={clinicalEntries}
                            />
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
                            <CardTitle id="lab-request">
                                Order a laboratory test
                            </CardTitle>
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
                            <CardTitle id="prescription">
                                Prescribe medicine
                            </CardTitle>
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
                                            onChange={(event) => {
                                                const chosen =
                                                    availableProducts.find(
                                                        (product) =>
                                                            product.id ===
                                                            event.target.value,
                                                    );

                                                if (
                                                    chosen &&
                                                    Number(
                                                        chosen.available_quantity,
                                                    ) < 1
                                                ) {
                                                    // Nothing to sell here: prescribe it for outside purchase.
                                                    setPrescriptionSource(
                                                        'external',
                                                    );
                                                    prescriptionForm.setData(
                                                        (data) => ({
                                                            ...data,
                                                            source: 'external',
                                                            product_id: '',
                                                            external_name: [
                                                                chosen.name,
                                                                chosen.strength,
                                                            ]
                                                                .filter(Boolean)
                                                                .join(' '),
                                                        }),
                                                    );

                                                    return;
                                                }

                                                prescriptionForm.setData(
                                                    'product_id',
                                                    event.target.value,
                                                );
                                            }}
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
                                                        {Number(
                                                            product.available_quantity,
                                                        ) < 1
                                                            ? ' · OUT OF STOCK (buy outside)'
                                                            : ` · ${product.available_quantity} ${product.unit}`}
                                                        {product.next_expiry
                                                            ? ` · expires ${product.next_expiry}`
                                                            : ''}
                                                        {product.price
                                                            ? ` · ${product.price.currency} ${product.price.amount} per ${product.unit}`
                                                            : ' · no price set'}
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

                                <fieldset className="grid gap-3 sm:grid-cols-3">
                                    <legend className="mb-2 text-sm font-medium">
                                        Calculate total (optional)
                                    </legend>
                                    {(
                                        [
                                            ['perDose', 'Amount per dose'],
                                            ['perDay', 'Times per day'],
                                            ['days', 'Days'],
                                        ] as const
                                    ).map(([field, label]) => (
                                        <div key={field} className="grid gap-2">
                                            <Label htmlFor={`calc_${field}`}>
                                                {label}
                                            </Label>
                                            <Input
                                                id={`calc_${field}`}
                                                type="number"
                                                min="0"
                                                step="any"
                                                value={course[field]}
                                                onChange={(event) =>
                                                    changeCourse(
                                                        field,
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                    ))}
                                </fieldset>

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
                                                    {prescription.status ===
                                                        'cancelled' &&
                                                        ' · Cancelled'}
                                                    {' · '}
                                                    {new Date(
                                                        prescription.prescribed_at,
                                                    ).toLocaleString()}
                                                </p>
                                            </div>
                                            {prescription.status ===
                                                'prescribed' &&
                                                canPrescribe && (
                                                    <Button
                                                        variant="ghost"
                                                        className="print:hidden"
                                                        onClick={() =>
                                                            router.delete(
                                                                PrescriptionController.destroy.url(
                                                                    {
                                                                        visit: visit.id,
                                                                        prescription:
                                                                            prescription.id,
                                                                    },
                                                                ),
                                                                {
                                                                    onError: (
                                                                        errors,
                                                                    ) =>
                                                                        alert(
                                                                            errors.prescription,
                                                                        ),
                                                                },
                                                            )
                                                        }
                                                    >
                                                        Cancel prescription
                                                    </Button>
                                                )}
                                            {prescription.external &&
                                                prescription.status !==
                                                    'cancelled' && (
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
                                        <div className="flex gap-2">
                                            {result.interpretation && (
                                                <Badge
                                                    variant={
                                                        result.is_anomalous
                                                            ? 'destructive'
                                                            : 'secondary'
                                                    }
                                                    className="capitalize"
                                                >
                                                    {result.interpretation}
                                                </Badge>
                                            )}
                                            <Badge>Approved</Badge>
                                        </div>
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
