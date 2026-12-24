import type { LatestVitals } from '@/components/triage/types';

const flagKeys: Record<string, string[]> = {
    Temperature: ['temperature_c'],
    Pulse: ['pulse_rate'],
    'Respiratory rate': ['respiratory_rate'],
    'Blood pressure': ['systolic_bp', 'diastolic_bp'],
    'Oxygen saturation': ['oxygen_saturation'],
};

export function LatestVitalsPanel({ vitals }: { vitals: LatestVitals | null }) {
    if (!vitals) {
        return (
            <p className="text-sm text-muted-foreground">
                No vitals have been recorded for this patient.
            </p>
        );
    }

    const allMeasurements: Array<[string, string | null]> = [
        [
            'Temperature',
            vitals.temperature_c !== null ? `${vitals.temperature_c} °C` : null,
        ],
        [
            'Pulse',
            vitals.pulse_rate !== null
                ? `${vitals.pulse_rate} beats/min`
                : null,
        ],
        [
            'Respiratory rate',
            vitals.respiratory_rate !== null
                ? `${vitals.respiratory_rate} breaths/min`
                : null,
        ],
        [
            'Blood pressure',
            vitals.systolic_bp !== null || vitals.diastolic_bp !== null
                ? `${vitals.systolic_bp ?? '—'}/${vitals.diastolic_bp ?? '—'} mmHg`
                : null,
        ],
        [
            'Oxygen saturation',
            vitals.oxygen_saturation !== null
                ? `${vitals.oxygen_saturation}%`
                : null,
        ],
        ['Height', vitals.height_cm !== null ? `${vitals.height_cm} cm` : null],
        ['Weight', vitals.weight_kg !== null ? `${vitals.weight_kg} kg` : null],
        ['BMI', vitals.bmi !== null ? `${vitals.bmi.toFixed(1)} kg/m²` : null],
        [
            'Pain score',
            vitals.pain_score !== null ? String(vitals.pain_score) : null,
        ],
    ];
    const measurements = allMeasurements.filter(([, value]) => value !== null);

    return (
        <div className="grid gap-3">
            <p className="text-xs text-muted-foreground">
                Latest record: {new Date(vitals.recorded_at).toLocaleString()}
            </p>
            <dl className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                {measurements.map(([label, value]) => {
                    const flagged = (flagKeys[label] ?? []).some((key) =>
                        vitals.abnormal_flags.includes(key),
                    );

                    return (
                        <div key={label} className="grid gap-1">
                            <dt className="text-xs text-muted-foreground">
                                {label}
                            </dt>
                            <dd
                                className={
                                    flagged
                                        ? 'text-sm font-semibold text-destructive'
                                        : 'text-sm font-medium'
                                }
                            >
                                {value}
                                {flagged && ' (abnormal)'}
                            </dd>
                        </div>
                    );
                })}
            </dl>
            {vitals.notes && (
                <p className="text-sm">
                    <span className="font-medium">Notes:</span> {vitals.notes}
                </p>
            )}
        </div>
    );
}
