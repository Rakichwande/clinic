import { useEffect, useState } from 'react';
import DiagnosisController from '@/actions/App/Http/Controllers/DiagnosisController';
import { Input } from '@/components/ui/input';

export type IcdCode = { code: string; title: string };

export function IcdPicker({ onPick }: { onPick: (code: IcdCode) => void }) {
    const [term, setTerm] = useState('');
    const [results, setResults] = useState<IcdCode[]>([]);

    useEffect(() => {
        if (term.trim().length < 2) {
            return;
        }

        const controller = new AbortController();
        const timer = setTimeout(() => {
            fetch(DiagnosisController.search.url({ query: { q: term } }), {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            })
                .then((response) => (response.ok ? response.json() : []))
                .then(setResults)
                .catch(() => {});
        }, 300);

        return () => {
            clearTimeout(timer);
            controller.abort();
        };
    }, [term]);

    return (
        <div className="grid gap-1">
            <Input
                aria-label="Search ICD-11"
                placeholder="Search ICD-11 by name or code"
                value={term}
                onChange={(event) => setTerm(event.target.value)}
            />
            {term.trim().length >= 2 && (
                <div className="grid max-h-48 overflow-y-auto rounded-md border">
                    {results.length === 0 && (
                        <p className="px-3 py-2 text-sm text-muted-foreground">
                            No matches yet.
                        </p>
                    )}
                    {results.map((result) => (
                        <button
                            key={result.code}
                            type="button"
                            className="px-3 py-1 text-left text-sm hover:bg-muted"
                            onClick={() => {
                                onPick(result);
                                setTerm('');
                            }}
                        >
                            <strong>{result.code}</strong> {result.title}
                        </button>
                    ))}
                </div>
            )}
            <p className="text-xs text-muted-foreground">
                ICD-11 © World Health Organization. CC BY-ND 3.0 IGO.
            </p>
        </div>
    );
}
