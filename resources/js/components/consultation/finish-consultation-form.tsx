import { IcdPicker } from '@/components/consultation/icd-picker';
import type { IcdCode } from '@/components/consultation/icd-picker';
import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import ConsultationController from '@/actions/App/Http/Controllers/ConsultationController';
import type { ClinicalEntry } from '@/components/consultation/types';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';

const fields = [
    ['examination', 'Examination'],
    ['assessment', 'Assessment'],
    ['plan', 'Plan'],
] as const;

export function FinishConsultationForm({
    visitId,
    entries,
}: {
    visitId: string;
    entries: ClinicalEntry[];
}) {
    const form = useForm({ examination: '', assessment: '', plan: '' });
    const [coded, setCoded] = useState<IcdCode[]>([]);
    const of = (category: string) =>
        entries.filter((e) => e.category === category).map((e) => e.body);
    const complaints = of('complaint').join('; ');
    const impressions = of('impression');
    const errors: Record<string, string | undefined> = form.errors;

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.transform((data) => ({
            ...data,
            chief_complaint: complaints,
            history: of('present_illness').join('\n'),
            diagnoses: [
                ...coded.map((item) => ({
                    diagnosis: item.title,
                    icd_code: item.code,
                    type: 'provisional',
                })),
                ...impressions.map((diagnosis) => ({
                    diagnosis,
                    icd_code: '',
                    type: 'provisional',
                })),
            ],
        }));
        form.post(ConsultationController.store.url(visitId));
    }

    return (
        <form onSubmit={submit} className="grid gap-4">
            {fields.map(([name, label]) => (
                <div key={name} className="grid gap-2">
                    <Label htmlFor={name}>{label}</Label>
                    <textarea
                        id={name}
                        value={form.data[name]}
                        onChange={(e) => form.setData(name, e.target.value)}
                        maxLength={5000}
                        rows={3}
                        className="rounded-md border border-input bg-background px-3 py-2 text-sm"
                    />
                    <InputError message={errors[name]} />
                </div>
            ))}
            <div className="grid gap-2">
                <Label>ICD-11 diagnosis</Label>
                {coded.map((item) => (
                    <button
                        key={item.code}
                        type="button"
                        className="text-left text-sm"
                        onClick={() =>
                            setCoded(coded.filter((c) => c.code !== item.code))
                        }
                    >
                        <strong>{item.code}</strong> {item.title} · remove
                    </button>
                ))}
                <IcdPicker
                    onPick={(picked) =>
                        setCoded((current) => [
                            ...current.filter((c) => c.code !== picked.code),
                            picked,
                        ])
                    }
                />
            </div>
            {Object.entries(errors)
                .filter(([key]) => !fields.some(([name]) => name === key))
                .map(([key, message]) => (
                    <InputError key={key} message={message} />
                ))}
            {complaints === '' && (
                <p className="text-sm text-muted-foreground">
                    Add at least one complaint above before finishing.
                </p>
            )}
            <Button
                className="justify-self-end"
                disabled={form.processing || complaints === ''}
            >
                Finish consultation
            </Button>
        </form>
    );
}
