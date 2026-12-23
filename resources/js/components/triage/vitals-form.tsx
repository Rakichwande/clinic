import { Form } from '@inertiajs/react';
import { useState } from 'react';
import type { ComponentProps, ReactNode } from 'react';
import TriageController from '@/actions/App/Http/Controllers/TriageController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

function Field({
    label,
    unit,
    error,
    ...input
}: ComponentProps<'input'> & {
    label: string;
    unit: string;
    error?: string;
}) {
    return (
        <div className="grid content-start gap-1.5">
            <Label htmlFor={input.id}>{label}</Label>
            <div className="relative">
                <Input
                    type="number"
                    inputMode="decimal"
                    min={0}
                    className="pr-20 text-lg font-semibold tabular-nums md:text-lg"
                    aria-invalid={error ? true : undefined}
                    {...input}
                />
                <span className="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs text-muted-foreground">
                    {unit}
                </span>
            </div>
            <InputError message={error} />
        </div>
    );
}

function Group({ title, children }: { title: string; children: ReactNode }) {
    return (
        <fieldset className="grid gap-3 border-b px-5 py-4 md:grid-cols-[8rem_1fr]">
            <legend className="sr-only">{title}</legend>
            <p aria-hidden="true" className="pt-1 text-sm font-semibold">
                {title}
            </p>
            <div className="grid gap-3 sm:grid-cols-3">{children}</div>
        </fieldset>
    );
}

export function VitalsForm({ visitId }: { visitId: string }) {
    const [weight, setWeight] = useState('');
    const [height, setHeight] = useState('');
    const bmi =
        Number(weight) > 0 && Number(height) > 0
            ? (Number(weight) / (Number(height) / 100) ** 2).toFixed(1)
            : null;

    return (
        <Form
            {...TriageController.store.form(visitId)}
            resetOnSuccess
            onSuccess={() => {
                setWeight('');
                setHeight('');
            }}
        >
            {({ errors, processing }) => (
                <>
                    <Group title="Circulation">
                        <div className="grid content-start gap-1.5">
                            <Label htmlFor="systolic_bp">
                                Blood pressure (mmHg)
                            </Label>
                            <div className="flex items-center gap-1">
                                {(['systolic_bp', 'diastolic_bp'] as const).map(
                                    (name) => (
                                        <Input
                                            key={name}
                                            id={name}
                                            name={name}
                                            type="number"
                                            inputMode="numeric"
                                            min={0}
                                            max={1000}
                                            aria-label={
                                                name === 'systolic_bp'
                                                    ? 'Systolic'
                                                    : 'Diastolic'
                                            }
                                            placeholder={
                                                name === 'systolic_bp'
                                                    ? 'Sys'
                                                    : 'Dia'
                                            }
                                            className="text-lg font-semibold tabular-nums md:text-lg"
                                        />
                                    ),
                                )}
                            </div>
                            <InputError
                                message={
                                    errors.systolic_bp ?? errors.diastolic_bp
                                }
                            />
                        </div>
                        <Field
                            id="pulse_rate"
                            name="pulse_rate"
                            label="Pulse"
                            unit="beats/min"
                            max={1000}
                            error={errors.pulse_rate}
                        />
                        <Field
                            id="oxygen_saturation"
                            name="oxygen_saturation"
                            label="Oxygen saturation"
                            unit="%"
                            max={100}
                            error={errors.oxygen_saturation}
                        />
                    </Group>
                    <Group title="General">
                        <Field
                            id="temperature_c"
                            name="temperature_c"
                            label="Temperature"
                            unit="°C"
                            step="0.1"
                            max={100}
                            error={errors.temperature_c}
                        />
                        <Field
                            id="respiratory_rate"
                            name="respiratory_rate"
                            label="Respiratory rate"
                            unit="breaths/min"
                            max={1000}
                            error={errors.respiratory_rate}
                        />
                        <Field
                            id="pain_score"
                            name="pain_score"
                            label="Pain score"
                            unit="of 10"
                            max={10}
                            error={errors.pain_score}
                        />
                    </Group>
                    <Group title="Body">
                        <Field
                            id="weight_kg"
                            name="weight_kg"
                            label="Weight"
                            unit="kg"
                            step="0.01"
                            max={1000}
                            value={weight}
                            onChange={(e) => setWeight(e.target.value)}
                            error={errors.weight_kg}
                        />
                        <Field
                            id="height_cm"
                            name="height_cm"
                            label="Height"
                            unit="cm"
                            step="0.01"
                            max={300}
                            value={height}
                            onChange={(e) => setHeight(e.target.value)}
                            error={errors.height_cm}
                        />
                        <div className="grid content-start gap-1.5">
                            <span className="text-sm font-medium">BMI</span>
                            <output className="flex h-10 items-center rounded-md bg-muted px-3 text-lg font-semibold tabular-nums">
                                {bmi ?? '—'}
                            </output>
                        </div>
                    </Group>
                    <div className="grid gap-3 px-5 py-4">
                        <Label htmlFor="notes">Nursing notes</Label>
                        <textarea
                            id="notes"
                            name="notes"
                            maxLength={2000}
                            rows={2}
                            className="rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        />
                        <InputError
                            message={
                                errors.notes ?? errors.vitals ?? errors.visit
                            }
                        />
                        <Button
                            size="lg"
                            disabled={processing}
                            className="justify-self-end"
                        >
                            {processing ? 'Saving…' : 'Record vitals'}
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}
