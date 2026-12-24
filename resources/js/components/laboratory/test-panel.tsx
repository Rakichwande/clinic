import { useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import LaboratoryController from '@/actions/App/Http/Controllers/LaboratoryController';
import InputError from '@/components/input-error';
import { SampleDialog } from '@/components/laboratory/sample-dialog';
import type { Component, LabOrder } from '@/components/laboratory/types';
import { statusLabel } from '@/components/laboratory/types';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';

const minutesPer = { minutes: 1, hours: 60, days: 1440 };

function DueTime({ sample }: { sample: NonNullable<LabOrder['sample']> }) {
    const [now, setNow] = useState(() => Date.now());

    useEffect(() => {
        const timer = setInterval(() => setNow(Date.now()), 30000);

        return () => clearInterval(timer);
    }, []);

    if (!sample.turnaround_time || !sample.turnaround_unit) {
        return null;
    }

    const due =
        new Date(sample.received_at ?? sample.collected_at).getTime() +
        sample.turnaround_time * minutesPer[sample.turnaround_unit] * 60000;
    const minutes = Math.ceil((due - now) / 60000);

    return (
        <Badge variant={minutes < 0 ? 'destructive' : 'secondary'}>
            {minutes < 0
                ? `Overdue by ${-minutes} min`
                : `Results due ${new Date(due).toLocaleString([], { dateStyle: 'short', timeStyle: 'short' })}`}
        </Badge>
    );
}

/** Suggests Low, High or Normal when the test has limits and the value is a number. */
function judge(component: Component, value: string) {
    const number = Number(value);
    const { lower_limit: low, upper_limit: high } = component;

    if (value.trim() === '' || Number.isNaN(number)) {
        return null;
    }

    if (low !== null && number < low) {
        return 'low';
    }

    if (high !== null && number > high) {
        return 'high';
    }

    return low === null && high === null ? null : 'normal';
}

export function TestPanel({
    order,
    canCollect,
    canEnter,
    canApprove,
}: {
    order: LabOrder;
    canCollect: boolean;
    canEnter: boolean;
    canApprove: boolean;
}) {
    const form = useForm({
        partial: false,
        rows: order.components.map((component) => ({
            component_id: component.id,
            value: component.value,
            interpretation: component.interpretation,
            is_anomalous: component.is_anomalous,
        })),
    });
    const editable = order.status === 'sample_collected' && canEnter;
    const errors = Object.values(form.errors as Record<string, string>);
    const update = (
        index: number,
        change: Partial<(typeof form.data.rows)[number]>,
    ) =>
        form.setData(
            'rows',
            form.data.rows.map((row, position) =>
                position === index ? { ...row, ...change } : row,
            ),
        );

    return (
        <section className="grid min-w-0 gap-4 rounded-lg border bg-card p-4">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div className="grid gap-1">
                    <h3 className="font-semibold">{order.name}</h3>
                    <p className="text-sm text-muted-foreground">
                        Requested by {order.ordered_by}
                        {order.clinical_notes && `: ${order.clinical_notes}`}
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <Badge variant="outline">{statusLabel(order)}</Badge>
                    {order.status === 'sample_collected' && order.sample && (
                        <DueTime sample={order.sample} />
                    )}
                </div>
            </div>

            {order.status === 'ordered' &&
                (order.payment_status === 'unpaid' ? (
                    <p className="rounded-md bg-muted px-3 py-2 text-sm">
                        Cash payer: the sample can be collected once the cashier
                        records payment.
                    </p>
                ) : (
                    canCollect && (
                        <div>
                            <SampleDialog order={order} />
                        </div>
                    )
                ))}

            {order.sample && (
                <dl className="flex flex-wrap gap-x-6 gap-y-1 rounded-md bg-muted px-3 py-2 text-sm">
                    {[
                        ['Specimen', order.sample.specimen],
                        [
                            'Collected',
                            new Date(
                                order.sample.collected_at,
                            ).toLocaleString(),
                        ],
                        ['By', order.sample.collected_by],
                        ['Condition', order.sample.condition],
                        ['Tag', order.sample.tag],
                    ]
                        .filter(([, value]) => value)
                        .map(([label, value]) => (
                            <div key={label} className="flex gap-1">
                                <dt className="text-muted-foreground">
                                    {label}:
                                </dt>
                                <dd className="font-medium">{value}</dd>
                            </div>
                        ))}
                </dl>
            )}

            {order.status !== 'ordered' && (
                <form
                    className="grid gap-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.post(
                            LaboratoryController.submitReport.url(order.id),
                            { preserveScroll: true },
                        );
                    }}
                >
                    {order.components.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            This test has no result fields set up yet.
                        </p>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead className="text-left text-muted-foreground">
                                    <tr className="border-b">
                                        {[
                                            'Component',
                                            'Lower',
                                            'Upper',
                                            'Units',
                                            'Value',
                                            'Result',
                                            'Anomaly',
                                            '',
                                        ].map((heading) => (
                                            <th
                                                key={heading}
                                                className="px-2 py-2 font-medium"
                                            >
                                                {heading}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody>
                                    {order.components.map(
                                        (component, index) => {
                                            const row = form.data.rows[index];

                                            return (
                                                <tr
                                                    key={component.id}
                                                    className="border-b last:border-0"
                                                >
                                                    <th className="px-2 py-1.5 text-left font-medium">
                                                        {component.name}
                                                    </th>
                                                    <td className="px-2 tabular-nums">
                                                        {component.lower_limit ??
                                                            '-'}
                                                    </td>
                                                    <td className="px-2 tabular-nums">
                                                        {component.upper_limit ??
                                                            '-'}
                                                    </td>
                                                    <td className="px-2">
                                                        {component.unit ?? '-'}
                                                    </td>
                                                    <td className="px-2 py-1.5">
                                                        <Input
                                                            aria-label={`${component.name} value`}
                                                            className="w-28"
                                                            disabled={!editable}
                                                            value={row.value}
                                                            onChange={(
                                                                event,
                                                            ) => {
                                                                const value =
                                                                    event.target
                                                                        .value;
                                                                const flag =
                                                                    judge(
                                                                        component,
                                                                        value,
                                                                    );
                                                                update(index, {
                                                                    value,
                                                                    ...(flag && {
                                                                        interpretation:
                                                                            flag,
                                                                        is_anomalous:
                                                                            flag !==
                                                                            'normal',
                                                                    }),
                                                                });
                                                            }}
                                                        />
                                                    </td>
                                                    <td className="px-2">
                                                        <select
                                                            aria-label={`${component.name} result`}
                                                            disabled={!editable}
                                                            value={
                                                                row.interpretation ??
                                                                ''
                                                            }
                                                            onChange={(event) =>
                                                                update(index, {
                                                                    interpretation:
                                                                        event
                                                                            .target
                                                                            .value ||
                                                                        null,
                                                                })
                                                            }
                                                            className="h-9 rounded-md border border-input bg-background px-2 disabled:opacity-50"
                                                        >
                                                            <option value="">
                                                                Select
                                                            </option>
                                                            <option value="negative">
                                                                Negative
                                                            </option>
                                                            <option value="positive">
                                                                Positive
                                                            </option>
                                                            <option value="normal">
                                                                Normal
                                                            </option>
                                                            <option value="low">
                                                                Low
                                                            </option>
                                                            <option value="high">
                                                                High
                                                            </option>
                                                        </select>
                                                    </td>
                                                    <td className="px-2">
                                                        <Checkbox
                                                            aria-label={`${component.name} anomaly`}
                                                            disabled={!editable}
                                                            checked={
                                                                row.is_anomalous
                                                            }
                                                            onCheckedChange={(
                                                                checked,
                                                            ) =>
                                                                update(index, {
                                                                    is_anomalous:
                                                                        checked ===
                                                                        true,
                                                                })
                                                            }
                                                        />
                                                    </td>
                                                    <td className="px-2">
                                                        {editable && (
                                                            <Button
                                                                type="button"
                                                                variant="ghost"
                                                                size="sm"
                                                                onClick={() =>
                                                                    update(
                                                                        index,
                                                                        {
                                                                            value: '',
                                                                            interpretation:
                                                                                null,
                                                                            is_anomalous: false,
                                                                        },
                                                                    )
                                                                }
                                                            >
                                                                Clear
                                                            </Button>
                                                        )}
                                                    </td>
                                                </tr>
                                            );
                                        },
                                    )}
                                </tbody>
                            </table>
                        </div>
                    )}

                    {errors.length > 0 && (
                        <InputError message={errors.join(' ')} />
                    )}

                    {editable && order.components.length > 0 && (
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <label className="flex items-center gap-2 text-sm">
                                <Checkbox
                                    checked={form.data.partial}
                                    onCheckedChange={(checked) =>
                                        form.setData(
                                            'partial',
                                            checked === true,
                                        )
                                    }
                                />
                                Partially done (save and finish later)
                            </label>
                            <Button
                                disabled={
                                    form.processing ||
                                    (!form.data.partial && !canApprove)
                                }
                            >
                                {form.data.partial
                                    ? 'Save partial results'
                                    : 'Submit lab report'}
                            </Button>
                        </div>
                    )}
                </form>
            )}
        </section>
    );
}
