import { Head, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import ConsultationController from '@/actions/App/Http/Controllers/ConsultationController';
import { sections } from '@/components/consultation/types';
import type { ClinicalEntry } from '@/components/consultation/types';
import { Button } from '@/components/ui/button';

type Props = {
    facility: { name: string; branch: string };
    visit: { id: string; started_at: string; payer: string | null };
    patient: {
        name: string;
        patient_number: string;
        sex: string | null;
        age_years: number | null;
        phone: string | null;
        town: string | null;
    };
    vitals: Array<{
        recorded_at: string;
        recorded_by: string | null;
        temperature_c: string | null;
        pulse_rate: number | null;
        respiratory_rate: number | null;
        systolic_bp: number | null;
        diastolic_bp: number | null;
        oxygen_saturation: number | null;
        weight_kg: string | null;
        height_cm: string | null;
        pain_score: number | null;
        notes: string | null;
    }>;
    entries: ClinicalEntry[];
    consultations: Array<{
        clinician: string | null;
        examination: string | null;
        assessment: string | null;
        plan: string | null;
        diagnoses: Array<{ diagnosis: string; type: string }>;
    }>;
    results: Array<{
        id: string;
        name: string;
        value: string;
        unit: string | null;
    }>;
    prescriptions: Array<{
        id: string;
        medicine: string | null;
        dose: string | null;
        route: string | null;
        frequency: string | null;
        duration: string | null;
    }>;
};

function Block({ title, children }: { title: string; children: ReactNode }) {
    return (
        <section className="grid break-inside-avoid gap-2">
            <h2 className="border-b pb-1 font-semibold">{title}</h2>
            {children}
        </section>
    );
}

export default function VisitSummary({
    facility,
    visit,
    patient,
    vitals,
    entries,
    consultations,
    results,
    prescriptions,
}: Props) {
    const facts: Array<[string, string | number | null]> = [
        ['Patient', patient.name],
        ['Patient number', patient.patient_number],
        ['Sex', patient.sex],
        ['Age', patient.age_years],
        ['Telephone', patient.phone],
        ['Town', patient.town],
        ['Payer', visit.payer],
        ['Visit date', new Date(visit.started_at).toLocaleString()],
    ];

    return (
        <main className="mx-auto grid max-w-3xl gap-5 bg-white p-6 text-sm text-black">
            <Head title={`Visit summary · ${patient.name}`} />

            <div className="flex justify-between gap-2 print:hidden">
                <Button variant="secondary" asChild>
                    <Link href={ConsultationController.show(visit.id)}>
                        Back to patient
                    </Link>
                </Button>
                <Button onClick={() => window.print()}>Print</Button>
            </div>

            <header className="text-center">
                <p className="text-lg font-semibold">{facility.name}</p>
                <p>{facility.branch}</p>
                <h1 className="mt-2 text-xl font-semibold">
                    Out-patient visit summary
                </h1>
            </header>

            <dl className="grid grid-cols-2 gap-x-6 gap-y-1">
                {facts.map(([label, value]) => (
                    <div key={label} className="flex gap-2">
                        <dt className="font-medium">{label}:</dt>
                        <dd>{value ?? '—'}</dd>
                    </div>
                ))}
            </dl>

            <Block title="Vitals">
                {vitals.length === 0 && <p>None recorded.</p>}
                {vitals.map((v) => (
                    <div key={v.recorded_at}>
                        <p>
                            {[
                                v.temperature_c && `Temp ${v.temperature_c} °C`,
                                (v.systolic_bp ?? v.diastolic_bp) !== null &&
                                    `BP ${v.systolic_bp ?? '—'}/${v.diastolic_bp ?? '—'} mmHg`,
                                v.pulse_rate !== null &&
                                    `Pulse ${v.pulse_rate}/min`,
                                v.respiratory_rate !== null &&
                                    `Resp. ${v.respiratory_rate}/min`,
                                v.oxygen_saturation !== null &&
                                    `SpO₂ ${v.oxygen_saturation}%`,
                                v.weight_kg && `Weight ${v.weight_kg} kg`,
                                v.height_cm && `Height ${v.height_cm} cm`,
                                v.pain_score !== null &&
                                    `Pain ${v.pain_score}/10`,
                            ]
                                .filter(Boolean)
                                .join(' · ')}
                        </p>
                        {v.notes && (
                            <p className="whitespace-pre-wrap">
                                Nursing notes: {v.notes}
                            </p>
                        )}
                        <p className="text-xs">
                            {new Date(v.recorded_at).toLocaleString()}
                            {v.recorded_by && ` · Seen by ${v.recorded_by}`}
                        </p>
                    </div>
                ))}
            </Block>

            {sections.map(({ category, title }) => {
                const rows = entries.filter((e) => e.category === category);

                return rows.length === 0 ? null : (
                    <Block key={category} title={title}>
                        <ul className="list-disc pl-5">
                            {rows.map((row) => (
                                <li key={row.id}>{row.body}</li>
                            ))}
                        </ul>
                    </Block>
                );
            })}

            {consultations.map((c, index) => (
                <Block key={index} title="Consultation">
                    {c.examination && <p>Examination: {c.examination}</p>}
                    {c.assessment && <p>Assessment: {c.assessment}</p>}
                    {c.plan && <p>Plan: {c.plan}</p>}
                    {c.diagnoses.map((d, i) => (
                        <p key={i}>
                            Diagnosis: {d.diagnosis} ({d.type})
                        </p>
                    ))}
                    {c.clinician && <p>Clinician: {c.clinician}</p>}
                </Block>
            ))}

            {results.length > 0 && (
                <Block title="Laboratory results">
                    {results.map((r) => (
                        <p key={r.id}>
                            {r.name}: {r.value} {r.unit}
                        </p>
                    ))}
                </Block>
            )}

            {prescriptions.length > 0 && (
                <Block title="Prescriptions">
                    {prescriptions.map((p) => (
                        <p key={p.id}>
                            {[
                                p.medicine,
                                p.dose,
                                p.route,
                                p.frequency,
                                p.duration,
                            ]
                                .filter(Boolean)
                                .join(' · ')}
                        </p>
                    ))}
                </Block>
            )}
        </main>
    );
}
