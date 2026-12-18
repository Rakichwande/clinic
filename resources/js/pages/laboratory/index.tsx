import { Form, Head, Link } from '@inertiajs/react';
import LaboratoryController from '@/actions/App/Http/Controllers/LaboratoryController';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { index as laboratoryIndex } from '@/routes/laboratory';

type LabResult = {
    value: string;
    notes: string | null;
    entered_by: string;
    entered_at: string;
    approved_by: string | null;
    approved_at: string | null;
};

type TestComponent = {
    id: string;
    name: string;
    unit: string | null;
    reference_range: string | null;
    is_active: boolean;
    result: LabResult | null;
};

type LaboratoryOrder = {
    id: string;
    status: 'ordered' | 'sample_collected';
    payment_status: 'paid' | 'unpaid' | 'exempt' | 'emergency';
    ordered_at: string;
    ordered_by: string;
    sample_collected_at: string | null;
    sample_collector: string | null;
    patient: {
        name: string;
        patient_number: string;
    };
    service: {
        name: string;
    };
    components: TestComponent[];
};

type PaginatedOrders = {
    data: LaboratoryOrder[];
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
};

export default function LaboratoryIndex({
    orders,
    canCollectSamples,
    canEnterResults,
    canApproveResults,
}: {
    orders: PaginatedOrders;
    canCollectSamples: boolean;
    canEnterResults: boolean;
    canApproveResults: boolean;
}) {
    return (
        <>
            <Head title="Laboratory requests" />

            <div className="grid gap-6">
                <div>
                    <h1 className="text-2xl font-semibold">
                        Laboratory requests
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Review tests ordered for this branch and record sample
                        collection.
                    </p>
                </div>

                {orders.data.length === 0 ? (
                    <Card>
                        <CardContent className="py-10 text-center">
                            <p className="font-medium">
                                No laboratory requests are waiting.
                            </p>
                        </CardContent>
                    </Card>
                ) : (
                    <div className="grid gap-4">
                        {orders.data.map((order) => (
                            <Card key={order.id}>
                                <CardHeader>
                                    <div className="flex flex-wrap items-start justify-between gap-3">
                                        <div className="grid gap-1">
                                            <CardTitle>
                                                {order.patient.name}
                                            </CardTitle>
                                            <p className="text-sm text-muted-foreground">
                                                {order.patient.patient_number}
                                                {' · '}
                                                {order.service.name}
                                            </p>
                                        </div>
                                        <div className="flex flex-wrap justify-end gap-2">
                                            <Badge
                                                variant={
                                                    order.status === 'ordered'
                                                        ? 'secondary'
                                                        : 'default'
                                                }
                                            >
                                                {order.status === 'ordered'
                                                    ? 'Awaiting sample'
                                                    : 'Sample collected'}
                                            </Badge>
                                            {order.status === 'ordered' &&
                                                order.payment_status ===
                                                    'unpaid' && (
                                                    <Badge variant="destructive">
                                                        Payment required
                                                    </Badge>
                                                )}
                                            {order.status === 'ordered' &&
                                                order.payment_status ===
                                                    'paid' && (
                                                    <Badge variant="default">
                                                        Paid
                                                    </Badge>
                                                )}
                                            {order.status === 'ordered' &&
                                                order.payment_status ===
                                                    'emergency' && (
                                                    <Badge variant="outline">
                                                        Emergency exemption
                                                    </Badge>
                                                )}
                                            {order.status === 'ordered' &&
                                                order.payment_status ===
                                                    'exempt' && (
                                                    <Badge variant="outline">
                                                        Sponsor
                                                    </Badge>
                                                )}
                                        </div>
                                    </div>
                                </CardHeader>
                                <CardContent className="grid gap-3">
                                    <p className="text-sm text-muted-foreground">
                                        Ordered by {order.ordered_by}
                                        {' · '}
                                        {new Date(
                                            order.ordered_at,
                                        ).toLocaleString()}
                                    </p>

                                    {order.sample_collected_at !== null && (
                                        <p className="text-sm text-muted-foreground">
                                            Collected by{' '}
                                            {order.sample_collector}
                                            {' · '}
                                            {new Date(
                                                order.sample_collected_at,
                                            ).toLocaleString()}
                                        </p>
                                    )}

                                    {order.status === 'ordered' &&
                                        (canCollectSamples ? (
                                            order.payment_status ===
                                            'unpaid' ? (
                                                <p className="rounded-md border border-destructive/40 bg-destructive/5 p-3 text-sm text-destructive">
                                                    Sample collection is held
                                                    until this cash test payment
                                                    is recorded.
                                                </p>
                                            ) : (
                                                <Form
                                                    {...LaboratoryController.collectSample.form(
                                                        order.id,
                                                    )}
                                                    className="grid justify-items-start gap-2"
                                                >
                                                    {({
                                                        errors,
                                                        processing,
                                                    }) => (
                                                        <>
                                                            <InputError
                                                                message={
                                                                    errors.order
                                                                }
                                                            />
                                                            <Button
                                                                disabled={
                                                                    processing
                                                                }
                                                            >
                                                                {processing
                                                                    ? 'Recording…'
                                                                    : 'Record sample collected'}
                                                            </Button>
                                                        </>
                                                    )}
                                                </Form>
                                            )
                                        ) : (
                                            <p className="text-sm text-muted-foreground">
                                                You can view requests but do not
                                                have permission to record sample
                                                collection.
                                            </p>
                                        ))}

                                    {order.status === 'sample_collected' && (
                                        <div className="grid gap-4 border-t pt-4">
                                            <h3 className="font-medium">
                                                Test results
                                            </h3>

                                            {order.components.length === 0 ? (
                                                <p className="text-sm text-muted-foreground">
                                                    No result components are
                                                    configured for this test.
                                                </p>
                                            ) : (
                                                order.components.map(
                                                    (component) => (
                                                        <div
                                                            key={component.id}
                                                            className="grid gap-3 rounded-md border p-4"
                                                        >
                                                            <div>
                                                                <h4 className="font-medium">
                                                                    {
                                                                        component.name
                                                                    }
                                                                    {component.unit
                                                                        ? ` (${component.unit})`
                                                                        : ''}
                                                                </h4>
                                                                {component.reference_range && (
                                                                    <p className="text-sm text-muted-foreground">
                                                                        Reference
                                                                        range:{' '}
                                                                        {
                                                                            component.reference_range
                                                                        }
                                                                    </p>
                                                                )}
                                                            </div>

                                                            {component.result && (
                                                                <div className="grid gap-1 text-sm">
                                                                    <p>
                                                                        Result:{' '}
                                                                        <span className="font-medium">
                                                                            {
                                                                                component
                                                                                    .result
                                                                                    .value
                                                                            }
                                                                        </span>
                                                                    </p>
                                                                    {component
                                                                        .result
                                                                        .notes && (
                                                                        <p className="text-muted-foreground">
                                                                            Notes:{' '}
                                                                            {
                                                                                component
                                                                                    .result
                                                                                    .notes
                                                                            }
                                                                        </p>
                                                                    )}
                                                                    <p className="text-muted-foreground">
                                                                        Entered
                                                                        by{' '}
                                                                        {
                                                                            component
                                                                                .result
                                                                                .entered_by
                                                                        }
                                                                        {' · '}
                                                                        {new Date(
                                                                            component
                                                                                .result
                                                                                .entered_at,
                                                                        ).toLocaleString()}
                                                                    </p>
                                                                </div>
                                                            )}

                                                            {component.result !==
                                                                null &&
                                                            component.result
                                                                .approved_at !==
                                                                null ? (
                                                                <Badge>
                                                                    Approved and
                                                                    locked
                                                                </Badge>
                                                            ) : component.is_active &&
                                                              canEnterResults ? (
                                                                <Form
                                                                    {...LaboratoryController.storeResult.form(
                                                                        order.id,
                                                                    )}
                                                                    className="grid gap-3"
                                                                >
                                                                    {({
                                                                        errors,
                                                                        processing,
                                                                    }) => (
                                                                        <>
                                                                            <input
                                                                                type="hidden"
                                                                                name="component_id"
                                                                                value={
                                                                                    component.id
                                                                                }
                                                                            />
                                                                            <div className="grid gap-2">
                                                                                <Label
                                                                                    htmlFor={`result-${order.id}-${component.id}`}
                                                                                >
                                                                                    Result
                                                                                </Label>
                                                                                <textarea
                                                                                    id={`result-${order.id}-${component.id}`}
                                                                                    name="result_value"
                                                                                    required
                                                                                    maxLength={
                                                                                        5000
                                                                                    }
                                                                                    rows={
                                                                                        3
                                                                                    }
                                                                                    defaultValue={
                                                                                        component
                                                                                            .result
                                                                                            ?.value ??
                                                                                        ''
                                                                                    }
                                                                                    className="rounded-md border border-input bg-background px-3 py-2 text-sm"
                                                                                />
                                                                                <InputError
                                                                                    message={
                                                                                        errors.result_value
                                                                                    }
                                                                                />
                                                                            </div>
                                                                            <div className="grid gap-2">
                                                                                <Label
                                                                                    htmlFor={`result-notes-${order.id}-${component.id}`}
                                                                                >
                                                                                    Notes
                                                                                </Label>
                                                                                <textarea
                                                                                    id={`result-notes-${order.id}-${component.id}`}
                                                                                    name="notes"
                                                                                    maxLength={
                                                                                        5000
                                                                                    }
                                                                                    rows={
                                                                                        2
                                                                                    }
                                                                                    defaultValue={
                                                                                        component
                                                                                            .result
                                                                                            ?.notes ??
                                                                                        ''
                                                                                    }
                                                                                    className="rounded-md border border-input bg-background px-3 py-2 text-sm"
                                                                                />
                                                                                <InputError
                                                                                    message={
                                                                                        errors.notes
                                                                                    }
                                                                                />
                                                                            </div>
                                                                            <InputError
                                                                                message={
                                                                                    errors.component_id
                                                                                }
                                                                            />
                                                                            <InputError
                                                                                message={
                                                                                    errors.order
                                                                                }
                                                                            />
                                                                            <Button
                                                                                disabled={
                                                                                    processing
                                                                                }
                                                                                className="justify-self-start"
                                                                            >
                                                                                {processing
                                                                                    ? 'Saving…'
                                                                                    : component.result
                                                                                      ? 'Update result'
                                                                                      : 'Save result'}
                                                                            </Button>
                                                                        </>
                                                                    )}
                                                                </Form>
                                                            ) : (
                                                                <p className="text-sm text-muted-foreground">
                                                                    {component.is_active
                                                                        ? 'You do not have permission to enter results.'
                                                                        : 'This component is inactive.'}
                                                                </p>
                                                            )}
                                                        </div>
                                                    ),
                                                )
                                            )}

                                            {canApproveResults && (
                                                <Form
                                                    {...LaboratoryController.approveResults.form(
                                                        order.id,
                                                    )}
                                                    className="grid justify-items-start gap-2"
                                                >
                                                    {({
                                                        errors,
                                                        processing,
                                                    }) => {
                                                        const activeComponents =
                                                            order.components.filter(
                                                                (component) =>
                                                                    component.is_active,
                                                            );
                                                        const allResultsEntered =
                                                            activeComponents.length >
                                                                0 &&
                                                            activeComponents.every(
                                                                (component) =>
                                                                    component.result !==
                                                                        null &&
                                                                    component.result.value.trim() !==
                                                                        '',
                                                            );

                                                        return (
                                                            <>
                                                                <InputError
                                                                    message={
                                                                        errors.order
                                                                    }
                                                                />
                                                                <Button
                                                                    disabled={
                                                                        processing ||
                                                                        !allResultsEntered
                                                                    }
                                                                >
                                                                    {processing
                                                                        ? 'Approving…'
                                                                        : 'Approve results and send to doctor'}
                                                                </Button>
                                                            </>
                                                        );
                                                    }}
                                                </Form>
                                            )}
                                        </div>
                                    )}
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                )}

                {orders.links.length > 3 && (
                    <nav
                        className="flex flex-wrap gap-2"
                        aria-label="Laboratory request pages"
                    >
                        {orders.links.map((link, index) => (
                            <Button
                                key={`${link.label}-${index}`}
                                variant={link.active ? 'default' : 'outline'}
                                size="sm"
                                disabled={link.url === null}
                                asChild={link.url !== null}
                            >
                                {link.url ? (
                                    <Link href={link.url}>
                                        {link.label
                                            .replace(/<[^>]*>/g, '')
                                            .replace(/&laquo;/g, '<')
                                            .replace(/&raquo;/g, '>')}
                                    </Link>
                                ) : (
                                    <span>
                                        {link.label
                                            .replace(/<[^>]*>/g, '')
                                            .replace(/&laquo;/g, '<')
                                            .replace(/&raquo;/g, '>')}
                                    </span>
                                )}
                            </Button>
                        ))}
                    </nav>
                )}
            </div>
        </>
    );
}

LaboratoryIndex.layout = {
    breadcrumbs: [
        {
            title: 'Laboratory',
            href: laboratoryIndex(),
        },
    ],
};
