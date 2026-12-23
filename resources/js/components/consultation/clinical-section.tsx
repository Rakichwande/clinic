import { Form, Link } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import ClinicalEntryController from '@/actions/App/Http/Controllers/ClinicalEntryController';
import type { ClinicalEntry } from '@/components/consultation/types';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

export function ClinicalSection({
    visitId,
    category,
    title,
    entries,
    canEdit,
}: {
    visitId: string;
    category: string;
    title: string;
    entries: ClinicalEntry[];
    canEdit: boolean;
}) {
    return (
        <section className="grid content-start gap-2">
            <h3 className="text-sm font-semibold">{title}</h3>

            {canEdit && (
                <Form
                    {...ClinicalEntryController.store.form(visitId)}
                    resetOnSuccess
                    options={{ preserveScroll: true }}
                    className="grid gap-1"
                >
                    {({ errors, processing }) => (
                        <>
                            <input
                                type="hidden"
                                name="category"
                                value={category}
                            />
                            <div className="flex gap-2">
                                <Input
                                    name="body"
                                    required
                                    maxLength={2000}
                                    aria-label={`Add to ${title}`}
                                    placeholder={`Add ${title.toLowerCase()}`}
                                />
                                <Button
                                    size="icon"
                                    disabled={processing}
                                    aria-label={`Save ${title}`}
                                >
                                    <Plus />
                                </Button>
                            </div>
                            <InputError message={errors.body} />
                        </>
                    )}
                </Form>
            )}

            {entries.length === 0 ? (
                <p className="text-sm text-muted-foreground">None recorded.</p>
            ) : (
                <ul className="divide-y rounded-md border text-sm">
                    {entries.map((entry) => (
                        <li
                            key={entry.id}
                            className="flex items-start justify-between gap-2 px-3 py-2"
                        >
                            <span className="break-words whitespace-pre-wrap">
                                {entry.body}
                            </span>
                            {canEdit && (
                                <Link
                                    as="button"
                                    href={ClinicalEntryController.destroy({
                                        visit: visitId,
                                        entry: entry.id,
                                    })}
                                    preserveScroll
                                    onBefore={() =>
                                        window.confirm(
                                            `Remove "${entry.body}"?`,
                                        )
                                    }
                                    aria-label={`Remove ${entry.body}`}
                                    className="shrink-0 text-muted-foreground hover:text-destructive"
                                >
                                    <Trash2 className="size-4" />
                                </Link>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}
