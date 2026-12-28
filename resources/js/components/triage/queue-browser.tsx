import { Search } from 'lucide-react';
import { useState } from 'react';
import type { TriageQueueEntry } from '@/components/triage/types';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

export function QueueBrowser({
    entries,
    total,
    showRoom,
    selectedEntryId,
    onSelect,
}: {
    entries: TriageQueueEntry[];
    total: number;
    showRoom: boolean;
    selectedEntryId: string | null;
    onSelect: (entryId: string) => void;
}) {
    const [search, setSearch] = useState('');
    const term = search.trim().toLocaleLowerCase();
    const visible = entries.filter((entry) =>
        `${entry.patient.name} ${entry.patient.patient_number}`
            .toLocaleLowerCase()
            .includes(term),
    );

    return (
        <section
            aria-label="Patients in triage"
            className="overflow-hidden rounded-xl border bg-card"
        >
            <div className="grid gap-3 border-b p-4">
                <h2 className="flex items-baseline justify-between font-semibold">
                    Waiting here
                    <span className="text-2xl tabular-nums">{total}</span>
                </h2>
                <div className="relative">
                    <Label htmlFor="triage-search" className="sr-only">
                        Search patients
                    </Label>
                    <Search
                        className="pointer-events-none absolute top-3 left-3 size-4 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <Input
                        id="triage-search"
                        type="search"
                        className="pl-9"
                        placeholder="Name or patient number"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                    />
                </div>
            </div>

            {visible.length === 0 ? (
                <p className="p-6 text-center text-sm text-muted-foreground">
                    {entries.length === 0
                        ? 'No patients are here yet.'
                        : 'No patients match your search.'}
                </p>
            ) : (
                <ul className="max-h-[32rem] divide-y overflow-y-auto">
                    {visible.map((entry) => (
                        <li key={entry.id}>
                            <button
                                type="button"
                                aria-pressed={selectedEntryId === entry.id}
                                onClick={() => onSelect(entry.id)}
                                className={cn(
                                    'flex w-full items-center gap-3 border-l-4 border-transparent px-4 py-3 text-left outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset',
                                    entry.emergency && 'border-l-destructive',
                                    selectedEntryId === entry.id &&
                                        'bg-accent hover:bg-accent',
                                )}
                            >
                                <span className="grid min-w-0 flex-1">
                                    <span className="truncate font-semibold">
                                        {entry.patient.name}
                                    </span>
                                    <span className="text-xs text-muted-foreground tabular-nums">
                                        {entry.patient.patient_number}
                                    </span>
                                    {showRoom && entry.room && (
                                        <span className="text-xs font-medium">
                                            {entry.room}
                                        </span>
                                    )}
                                    {entry.from_room && (
                                        <span className="text-xs text-muted-foreground">
                                            From {entry.from_room}
                                        </span>
                                    )}
                                    {entry.emergency && (
                                        <span className="text-xs font-semibold text-destructive">
                                            Emergency
                                        </span>
                                    )}
                                </span>
                                <span className="grid justify-items-end tabular-nums">
                                    <span className="font-semibold">
                                        {entry.minutes_since_arrived ?? '—'} min
                                    </span>
                                    <span className="text-xs text-muted-foreground">
                                        {entry.status === 'triaged'
                                            ? 'Vitals taken'
                                            : 'Needs vitals'}
                                    </span>
                                </span>
                            </button>
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}
