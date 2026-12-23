import { Form } from '@inertiajs/react';
import TriageController from '@/actions/App/Http/Controllers/TriageController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type MeasurementFieldProps = {
    id: string;
    name: string;
    label: string;
    error?: string;
    step?: string;
    min?: number;
    max?: number;
};

function MeasurementField({
    id,
    name,
    label,
    error,
    step = '1',
    min = 0,
    max,
}: MeasurementFieldProps) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>{label}</Label>
            <Input
                id={id}
                name={name}
                type="number"
                step={step}
                min={min}
                max={max}
            />
            <InputError message={error} />
        </div>
    );
}

export function VitalsForm({
    entryId,
    visitId,
}: {
    entryId: string;
    visitId: string;
}) {
    return (
        <Form
            {...TriageController.store.form(visitId)}
            resetOnSuccess
            className="grid gap-4"
        >
            {({ errors, processing }) => (
                <>
                    <InputError message={errors.visit} />
                    <InputError message={errors.vitals} />
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <MeasurementField
                            id={`temperature-${entryId}`}
                            name="temperature_c"
                            label="Temperature (°C)"
                            step="0.1"
                            max={100}
                            error={errors.temperature_c}
                        />
                        <MeasurementField
                            id={`pulse-${entryId}`}
                            name="pulse_rate"
                            label="Pulse (beats/min)"
                            max={1000}
                            error={errors.pulse_rate}
                        />
                        <MeasurementField
                            id={`respiratory-${entryId}`}
                            name="respiratory_rate"
                            label="Respiratory rate (breaths/min)"
                            max={1000}
                            error={errors.respiratory_rate}
                        />
                        <MeasurementField
                            id={`systolic-${entryId}`}
                            name="systolic_bp"
                            label="Systolic blood pressure (mmHg)"
                            max={1000}
                            error={errors.systolic_bp}
                        />
                        <MeasurementField
                            id={`diastolic-${entryId}`}
                            name="diastolic_bp"
                            label="Diastolic blood pressure (mmHg)"
                            max={1000}
                            error={errors.diastolic_bp}
                        />
                        <MeasurementField
                            id={`oxygen-${entryId}`}
                            name="oxygen_saturation"
                            label="Oxygen saturation (%)"
                            max={100}
                            error={errors.oxygen_saturation}
                        />
                        <MeasurementField
                            id={`weight-${entryId}`}
                            name="weight_kg"
                            label="Weight (kg)"
                            step="0.01"
                            max={1000}
                            error={errors.weight_kg}
                        />
                        <MeasurementField
                            id={`height-${entryId}`}
                            name="height_cm"
                            label="Height (cm)"
                            step="0.01"
                            max={300}
                            error={errors.height_cm}
                        />
                        <MeasurementField
                            id={`pain-${entryId}`}
                            name="pain_score"
                            label="Pain score (0-10)"
                            max={10}
                            error={errors.pain_score}
                        />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor={`notes-${entryId}`}>Notes</Label>
                        <textarea
                            id={`notes-${entryId}`}
                            name="notes"
                            maxLength={2000}
                            rows={3}
                            className="rounded-md border border-input bg-background px-3 py-2 text-sm"
                        />
                        <InputError message={errors.notes} />
                    </div>
                    <Button
                        disabled={processing}
                        className="justify-self-start"
                    >
                        {processing ? 'Saving…' : 'Record vitals'}
                    </Button>
                </>
            )}
        </Form>
    );
}
