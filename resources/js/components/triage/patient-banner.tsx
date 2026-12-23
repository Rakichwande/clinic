import type { TriageQueueEntry } from '@/components/triage/types';
import { Badge } from '@/components/ui/badge';

export function PatientBanner({ entry }: { entry: TriageQueueEntry }) {
    const { patient, visit } = entry;
    const age =
        patient.age_years === null
            ? null
            : `${patient.age_years} years${patient.age_estimated ? ' (estimated)' : ''}`;
    const facts: Array<[string, string | null]> = [
        ['Age', age],
        ['Sex', patient.sex],
        ['Payer', visit.payer],
        ['Residence', patient.residence],
        ['Occupation', patient.occupation],
    ];

    return (
        <div className="grid gap-3 bg-sidebar px-5 py-4 text-sidebar-foreground">
            <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
                <h2 className="text-xl font-semibold">{patient.name}</h2>
                <span className="text-sm tabular-nums opacity-80">
                    {patient.patient_number}
                </span>
                {entry.emergency && (
                    <Badge variant="destructive">Emergency</Badge>
                )}
            </div>
            <dl className="flex flex-wrap gap-x-8 gap-y-2 text-sm">
                {facts.map(([label, value]) => (
                    <div key={label}>
                        <dt className="text-xs opacity-70">{label}</dt>
                        <dd className="font-medium first-letter:uppercase">
                            {value ?? 'Not recorded'}
                        </dd>
                    </div>
                ))}
            </dl>
        </div>
    );
}
