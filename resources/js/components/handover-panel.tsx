import { router, useForm } from '@inertiajs/react';
import HandOverController from '@/actions/App/Http/Controllers/HandOverController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

export type HandOverPatient = {
    visit_id: string;
    name: string;
    patient_number: string;
    emergency: boolean;
    room: string | null;
    note: string | null;
    outside: { medicine: string; url: string }[];
    lines: {
        id: string;
        medicine: string;
        quantity: string;
        directions: string;
        dispensed: boolean;
        billed: boolean;
    }[];
};

function Patient({
    patient,
    place,
    canDispense,
}: {
    patient: HandOverPatient;
    place: 'billing' | 'pharmacy';
    canDispense: boolean;
}) {
    const form = useForm({
        note: '',
        to: place === 'billing' ? 'consultation' : 'billing',
    });
    const errors = form.errors as Record<string, string>;
    const post = (url: string) =>
        router.post(url, {}, { onError: (e) => form.setError(e as never) });
    const visit = patient.visit_id;

    return (
        <div className="grid gap-3 rounded-md border p-4 text-sm">
            <p className="font-medium">
                {patient.name} · {patient.patient_number}
                {patient.room && ` · ${patient.room}`}
                {patient.emergency && (
                    <span className="text-destructive"> · Emergency</span>
                )}
            </p>
            {patient.note && <p className="text-warning">{patient.note}</p>}
            {patient.lines.map((line) => (
                <div
                    key={line.id}
                    className="flex flex-wrap items-center justify-between gap-2"
                >
                    <span>
                        {line.medicine} · {line.quantity} · {line.directions}
                    </span>
                    {line.dispensed ? (
                        <span>Dispensed</span>
                    ) : !line.billed ? (
                        <span className="text-warning">Not billed</span>
                    ) : place === 'pharmacy' && canDispense ? (
                        <Button
                            size="sm"
                            onClick={() =>
                                post(
                                    HandOverController.dispense.url({
                                        visit,
                                        prescription: line.id,
                                    }),
                                )
                            }
                        >
                            Dispense
                        </Button>
                    ) : (
                        <span>Billed</span>
                    )}
                </div>
            ))}
            {patient.outside.map((line) => (
                <a
                    key={line.url}
                    href={line.url}
                    className="underline underline-offset-4"
                >
                    Buy outside: {line.medicine} (print)
                </a>
            ))}
            {(place === 'billing' || canDispense) && (
                <>
                    <div className="flex flex-wrap gap-2">
                        {place === 'billing' ? (
                            <>
                                <Button
                                    onClick={() =>
                                        post(
                                            HandOverController.toPharmacy.url(
                                                visit,
                                            ),
                                        )
                                    }
                                >
                                    Send to pharmacy
                                </Button>
                                <Button
                                    variant="outline"
                                    onClick={() =>
                                        post(
                                            HandOverController.close.url(visit),
                                        )
                                    }
                                >
                                    Close visit
                                </Button>
                            </>
                        ) : (
                            <Button
                                onClick={() =>
                                    post(HandOverController.finalize.url(visit))
                                }
                            >
                                Finalize
                            </Button>
                        )}
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Input
                            aria-label="Reason for sending back"
                            placeholder="Reason for sending back"
                            className="max-w-xs"
                            value={form.data.note}
                            onChange={(event) =>
                                form.setData('note', event.target.value)
                            }
                        />
                        <Button
                            variant="outline"
                            disabled={!form.data.note.trim()}
                            onClick={() =>
                                form.post(
                                    HandOverController.sendBack.url(visit),
                                )
                            }
                        >
                            Send to{' '}
                            {form.data.to === 'billing' ? 'billing' : 'doctor'}
                        </Button>
                        {place === 'pharmacy' && (
                            <Button
                                variant="ghost"
                                onClick={() =>
                                    form.setData(
                                        'to',
                                        form.data.to === 'billing'
                                            ? 'consultation'
                                            : 'billing',
                                    )
                                }
                            >
                                Switch to{' '}
                                {form.data.to === 'billing'
                                    ? 'doctor'
                                    : 'billing'}
                            </Button>
                        )}
                    </div>
                </>
            )}
            <InputError message={errors.visit ?? errors.prescription} />
        </div>
    );
}

export function HandOverPanel({
    patients,
    place,
    canDispense = false,
}: {
    patients: HandOverPatient[];
    place: 'billing' | 'pharmacy';
    canDispense?: boolean;
}) {
    return (
        <section className="grid gap-3">
            <h2 className="text-lg font-semibold">Patients waiting here</h2>
            {patients.length === 0 && (
                <p className="text-sm text-muted-foreground">Nobody waiting.</p>
            )}
            {patients.map((patient) => (
                <Patient
                    key={patient.visit_id}
                    patient={patient}
                    place={place}
                    canDispense={canDispense}
                />
            ))}
        </section>
    );
}
