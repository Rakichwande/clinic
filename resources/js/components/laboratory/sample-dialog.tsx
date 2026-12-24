import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import LaboratoryController from '@/actions/App/Http/Controllers/LaboratoryController';
import InputError from '@/components/input-error';
import type { LabOrder } from '@/components/laboratory/types';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

/** Value for a datetime-local input, in the computer's own time. */
function localNow(): string {
    const now = new Date();

    return new Date(now.getTime() - now.getTimezoneOffset() * 60000)
        .toISOString()
        .slice(0, 16);
}

export function SampleDialog({ order }: { order: LabOrder }) {
    const [open, setOpen] = useState(false);
    const form = useForm({
        specimen: order.default_specimen ?? '',
        collected_at: localNow(),
        received_at: localNow(),
        turnaround_time: '',
        turnaround_unit: 'minutes',
        condition: '',
        tag: '',
    });
    const toIso = (value: string) =>
        value === '' ? null : new Date(value).toISOString();
    const field = (
        name: keyof typeof form.data,
        label: string,
        props: React.ComponentProps<typeof Input> = {},
    ) => (
        <div className="grid gap-1.5">
            <Label htmlFor={name}>{label}</Label>
            <Input
                id={name}
                value={form.data[name]}
                onChange={(event) => form.setData(name, event.target.value)}
                {...props}
            />
            <InputError message={form.errors[name]} />
        </div>
    );

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button>Collect sample</Button>
            </DialogTrigger>
            <DialogContent className="max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Sample collection</DialogTitle>
                    <DialogDescription>{order.name}</DialogDescription>
                </DialogHeader>
                <form
                    className="grid gap-4 sm:grid-cols-2"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.transform((data) => ({
                            ...data,
                            collected_at: toIso(data.collected_at),
                            received_at: toIso(data.received_at),
                            turnaround_unit: data.turnaround_time
                                ? data.turnaround_unit
                                : null,
                        }));
                        form.post(
                            LaboratoryController.collectSample.url(order.id),
                            { onSuccess: () => setOpen(false) },
                        );
                    }}
                >
                    {field('specimen', 'Specimen', { required: true })}
                    {field('tag', 'Tag')}
                    {field('collected_at', 'Collected', {
                        type: 'datetime-local',
                        required: true,
                    })}
                    {field('received_at', 'Received', {
                        type: 'datetime-local',
                    })}
                    {field('turnaround_time', 'Expected turnaround', {
                        type: 'number',
                        min: 1,
                        required: true,
                    })}
                    <div className="grid content-start gap-1.5">
                        <Label htmlFor="turnaround_unit">Turnaround in</Label>
                        <select
                            id="turnaround_unit"
                            value={form.data.turnaround_unit}
                            onChange={(event) =>
                                form.setData(
                                    'turnaround_unit',
                                    event.target.value,
                                )
                            }
                            className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="minutes">Minutes</option>
                            <option value="hours">Hours</option>
                            <option value="days">Days</option>
                        </select>
                    </div>
                    <div className="sm:col-span-2">
                        {field('condition', 'Specimen condition')}
                    </div>
                    <InputError
                        message={(form.errors as Record<string, string>).order}
                    />
                    <Button
                        className="sm:col-span-2"
                        disabled={form.processing}
                    >
                        Save sample
                    </Button>
                </form>
            </DialogContent>
        </Dialog>
    );
}
