import { ClinicalSection } from '@/components/consultation/clinical-section';
import { sections } from '@/components/consultation/types';
import type { ClinicalEntry } from '@/components/consultation/types';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

type Vitals = {
    temperature_c: string | null;
    systolic_bp: number | null;
    diastolic_bp: number | null;
    pulse_rate: number | null;
    respiratory_rate: number | null;
    oxygen_saturation: number | null;
    weight_kg: string | null;
    height_cm: string | null;
    abnormal_flags: string[];
    notes: string | null;
};

function VitalsStrip({ vitals }: { vitals: Vitals }) {
    const bmi =
        Number(vitals.weight_kg) > 0 && Number(vitals.height_cm) > 0
            ? (
                  Number(vitals.weight_kg) /
                  (Number(vitals.height_cm) / 100) ** 2
              ).toFixed(1)
            : null;
    const show = (value: string | number | null, unit: string) =>
        value === null ? null : `${value}${unit}`;
    const items: Array<[string, string | null, string[]]> = [
        ['Temperature', show(vitals.temperature_c, ' °C'), ['temperature_c']],
        [
            'Blood pressure',
            vitals.systolic_bp === null && vitals.diastolic_bp === null
                ? null
                : `${vitals.systolic_bp ?? '—'}/${vitals.diastolic_bp ?? '—'} mmHg`,
            ['systolic_bp', 'diastolic_bp'],
        ],
        ['Pulse', show(vitals.pulse_rate, '/min'), ['pulse_rate']],
        [
            'Respiratory rate',
            show(vitals.respiratory_rate, '/min'),
            ['respiratory_rate'],
        ],
        ['SpO₂', show(vitals.oxygen_saturation, '%'), ['oxygen_saturation']],
        ['Weight', show(vitals.weight_kg, ' kg'), []],
        ['Height', show(vitals.height_cm, ' cm'), []],
        ['BMI', bmi, []],
    ];

    return (
        <div className="grid gap-2 rounded-md bg-muted px-4 py-3">
            <dl className="flex flex-wrap gap-x-6 gap-y-1 text-sm">
                {items
                    .filter(([, value]) => value !== null)
                    .map(([label, value, keys]) => {
                        const flagged = keys.some((key) =>
                            vitals.abnormal_flags.includes(key),
                        );

                        return (
                            <div key={label} className="flex gap-1">
                                <dt className="text-muted-foreground">
                                    {label}:
                                </dt>
                                <dd
                                    className={
                                        flagged
                                            ? 'font-semibold text-destructive'
                                            : 'font-semibold'
                                    }
                                >
                                    {value}
                                    {flagged && ' (review)'}
                                </dd>
                            </div>
                        );
                    })}
            </dl>
            {vitals.notes && (
                <p className="text-sm whitespace-pre-wrap">
                    <span className="font-medium">Nursing notes:</span>{' '}
                    {vitals.notes}
                </p>
            )}
        </div>
    );
}

export function DoctorPanel({
    visitId,
    vitals,
    entries,
    canEdit,
}: {
    visitId: string;
    vitals: Vitals | undefined;
    entries: ClinicalEntry[];
    canEdit: boolean;
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Doctor's panel</CardTitle>
            </CardHeader>
            <CardContent className="grid gap-6">
                {vitals ? (
                    <VitalsStrip vitals={vitals} />
                ) : (
                    <p className="text-sm text-muted-foreground">
                        No vitals are recorded for this visit.
                    </p>
                )}
                <div className="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                    {sections.map((section) => (
                        <ClinicalSection
                            key={section.category}
                            visitId={visitId}
                            {...section}
                            entries={entries.filter(
                                (e) => e.category === section.category,
                            )}
                            canEdit={canEdit}
                        />
                    ))}
                </div>
            </CardContent>
        </Card>
    );
}
