import { useForm } from '@inertiajs/react';
import DiagnosisController from '@/actions/App/Http/Controllers/DiagnosisController';
import { IcdPicker } from '@/components/consultation/icd-picker';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

export type DiagnosisRow = {
    id: string;
    diagnosis: string;
    icd_code: string | null;
    type: string;
    by: string | null;
    at: string;
};

export function DiagnosesPanel({
    visitId,
    rows,
    canAdd,
}: {
    visitId: string;
    rows: DiagnosisRow[];
    canAdd: boolean;
}) {
    const form = useForm({ diagnosis: '', icd_code: '', type: 'confirmed' });

    if (rows.length === 0 && !canAdd) {
        return null;
    }

    return (
        <section className="grid gap-3 rounded-md border p-4 text-sm">
            <h2 className="font-semibold">Diagnoses</h2>
            {rows.map((row) => (
                <p key={row.id}>
                    {row.icd_code && <strong>{row.icd_code} </strong>}
                    {row.diagnosis} · {row.type}
                    <span className="text-muted-foreground">
                        {row.by ? ` · ${row.by}` : ''} ·{' '}
                        {new Date(row.at).toLocaleString()}
                    </span>
                </p>
            ))}
            {canAdd && (
                <form
                    className="grid gap-2"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.post(DiagnosisController.store.url(visitId), {
                            onSuccess: () => form.reset(),
                        });
                    }}
                >
                    <IcdPicker
                        onPick={(picked) =>
                            form.setData((data) => ({
                                ...data,
                                diagnosis: picked.title,
                                icd_code: picked.code,
                            }))
                        }
                    />
                    <Input
                        aria-label="Diagnosis"
                        placeholder="Diagnosis (typing here records it as uncoded)"
                        value={form.data.diagnosis}
                        onChange={(event) =>
                            form.setData((data) => ({
                                ...data,
                                diagnosis: event.target.value,
                                icd_code: '',
                            }))
                        }
                        required
                    />
                    <p>
                        {form.data.icd_code
                            ? `Code ${form.data.icd_code}`
                            : 'Uncoded'}
                    </p>
                    <select
                        aria-label="Certainty"
                        value={form.data.type}
                        onChange={(event) =>
                            form.setData('type', event.target.value)
                        }
                        className="h-9 rounded-md border border-input bg-background px-3"
                    >
                        <option value="confirmed">Confirmed</option>
                        <option value="provisional">Provisional</option>
                    </select>
                    <InputError
                        message={form.errors.diagnosis ?? form.errors.icd_code}
                    />
                    <Button
                        className="justify-self-end"
                        disabled={form.processing}
                    >
                        Add diagnosis
                    </Button>
                </form>
            )}
        </section>
    );
}
