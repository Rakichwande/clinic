import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { TriageQueueEntry } from '@/components/triage/types';

function PatientField({
    label,
    value,
}: {
    label: string;
    value: string | null;
}) {
    return (
        <div className="grid gap-1">
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd className="text-sm font-medium">{value ?? 'Not recorded'}</dd>
        </div>
    );
}

export function QueueBrowser({
    entries,
    selectedEntry,
    selectedEntryId,
    onSelect,
}: {
    entries: TriageQueueEntry[];
    selectedEntry: TriageQueueEntry | null;
    selectedEntryId: string | null;
    onSelect: (entryId: string) => void;
}) {
    const [search, setSearch] = useState('');
    const normalizedSearch = search.trim().toLocaleLowerCase();
    const visibleEntries = entries.filter((entry) =>
        [
            entry.patient.patient_number,
            entry.patient.name,
            entry.patient.surname,
            entry.patient.other_names,
            entry.from_room,
        ]
            .filter((value): value is string => Boolean(value))
            .some((value) =>
                value.toLocaleLowerCase().includes(normalizedSearch),
            ),
    );
    const patientFields: Array<[string, string | null]> = selectedEntry
        ? [
              ['Patient number', selectedEntry.patient.patient_number],
              ['Surname', selectedEntry.patient.surname],
              ['Other names', selectedEntry.patient.other_names],
              [
                  'Age',
                  selectedEntry.patient.age_years === null
                      ? null
                      : `${selectedEntry.patient.age_years} years${selectedEntry.patient.age_estimated ? ' (estimated)' : ''}`,
              ],
              ['Sex', selectedEntry.patient.sex],
              ['Residence', selectedEntry.patient.residence],
              ['Occupation', selectedEntry.patient.occupation],
              ['Payer', selectedEntry.visit.payer],
              ['Visit note', selectedEntry.visit.note],
          ]
        : [];

    return (
        <div className="grid items-start gap-4 xl:grid-cols-[minmax(0,1.8fr)_minmax(18rem,1fr)]">
            <Card>
                <CardHeader className="gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <CardTitle>Patients in triage</CardTitle>
                    <div className="grid gap-2 sm:w-64">
                        <Label
                            htmlFor="triage-patient-search"
                            className="sr-only"
                        >
                            Search patients
                        </Label>
                        <Input
                            id="triage-patient-search"
                            type="search"
                            placeholder="Search patients"
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                        />
                    </div>
                </CardHeader>
                <CardContent>
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm tabular-nums">
                            <thead>
                                <tr className="border-b text-muted-foreground">
                                    {[
                                        'No',
                                        'Patient no',
                                        'Name',
                                        'From',
                                        'Mins',
                                    ].map((heading) => (
                                        <th
                                            key={heading}
                                            className="px-3 py-2 font-medium"
                                        >
                                            {heading}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {visibleEntries.length > 0 ? (
                                    visibleEntries.map((entry, index) => (
                                        <tr
                                            key={entry.id}
                                            tabIndex={0}
                                            aria-selected={
                                                selectedEntryId === entry.id
                                            }
                                            onClick={() => onSelect(entry.id)}
                                            onKeyDown={(event) => {
                                                if (
                                                    event.key === 'Enter' ||
                                                    event.key === ' '
                                                ) {
                                                    event.preventDefault();
                                                    onSelect(entry.id);
                                                }
                                            }}
                                            className={`cursor-pointer border-b outline-none hover:bg-muted/50 focus-visible:ring-2 focus-visible:ring-ring ${selectedEntryId === entry.id ? 'bg-accent' : ''} ${entry.emergency ? 'shadow-[inset_4px_0_0_var(--destructive)]' : ''}`}
                                        >
                                            <td className="px-3 py-3">
                                                {index + 1}
                                            </td>
                                            <td className="px-3 py-3 font-medium">
                                                {entry.patient.patient_number}
                                            </td>
                                            <td className="px-3 py-3">
                                                {entry.patient.name}
                                                {entry.emergency && (
                                                    <Badge
                                                        variant="destructive"
                                                        className="ml-2"
                                                    >
                                                        Emergency
                                                    </Badge>
                                                )}
                                            </td>
                                            <td className="px-3 py-3">
                                                {entry.from_room ?? 'Unknown'}
                                            </td>
                                            <td className="px-3 py-3">
                                                {entry.minutes_since_arrived ??
                                                    '—'}
                                            </td>
                                        </tr>
                                    ))
                                ) : (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="px-3 py-8 text-center text-muted-foreground"
                                        >
                                            {entries.length === 0
                                                ? 'No patients are assigned to this triage room.'
                                                : 'No patients match your search.'}
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Patient details</CardTitle>
                </CardHeader>
                <CardContent>
                    {selectedEntry ? (
                        <div className="grid gap-4">
                            {selectedEntry.emergency && (
                                <Badge variant="destructive" className="w-fit">
                                    Emergency
                                </Badge>
                            )}
                            <dl className="grid gap-4 sm:grid-cols-2">
                                {patientFields.map(([label, value]) => (
                                    <PatientField
                                        key={label}
                                        label={label}
                                        value={value}
                                    />
                                ))}
                            </dl>
                        </div>
                    ) : (
                        <p className="text-sm text-muted-foreground">
                            Select a patient from the queue to view their
                            details.
                        </p>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}
