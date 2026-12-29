import { Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowLeft, Trash2 } from 'lucide-react';
import { useState } from 'react';
import LaboratoryController from '@/actions/App/Http/Controllers/LaboratoryController';
import { ManageRoomsButton, RoomTabs } from '@/components/room-tabs';
import type { StationRoom } from '@/components/room-tabs';
import { AddTests } from '@/components/laboratory/add-tests';
import { TestPanel } from '@/components/laboratory/test-panel';
import type { LabVisit, QueuedPatient } from '@/components/laboratory/types';
import { statusLabel } from '@/components/laboratory/types';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { index as laboratoryIndex } from '@/routes/laboratory';

type Props = {
    patients: QueuedPatient[];
    current: LabVisit | null;
    canAddTests: boolean;
    canCollectSamples: boolean;
    canEnterResults: boolean;
    canApproveResults: boolean;
    rooms: StationRoom[];
    selectedRoomId: string | null;
    allCount: number;
    canManageRooms: boolean;
};

export default function LaboratoryIndex({
    patients,
    current,
    canAddTests,
    canCollectSamples,
    canEnterResults,
    canApproveResults,
    rooms,
    selectedRoomId,
    allCount,
    canManageRooms,
}: Props) {
    const { errors } = usePage().props;
    const [picked, setPicked] = useState<string | null>(null);
    const orders = current?.orders ?? [];
    const order =
        orders.find((item) => item.id === picked) ??
        orders.find((item) => item.status !== 'completed') ??
        orders[0];
    const roomQuery = selectedRoomId ? { room: selectedRoomId } : {};
    const allDone = orders.every((item) => item.status === 'completed');

    return (
        <>
            <Head title="Laboratory" />
            <PageHeader
                title="Laboratory"
                description="Request tests, collect samples and send results back to the doctor."
                actions={
                    <div className="flex flex-wrap gap-2">
                        {canManageRooms && (
                            <ManageRoomsButton type="laboratory" />
                        )}
                        <Button variant="outline" asChild>
                            <Link
                                href={laboratoryIndex({
                                    query: {
                                        ...roomQuery,
                                        ...(current
                                            ? { visit: current.visit_id }
                                            : {}),
                                    },
                                })}
                            >
                                Refresh
                            </Link>
                        </Button>
                    </div>
                }
            />

            <div className="my-4">
                <RoomTabs
                    label="Laboratory rooms"
                    rooms={rooms}
                    allCount={allCount}
                    selectedRoomId={selectedRoomId}
                    href={(room) =>
                        laboratoryIndex(room ? { query: { room } } : undefined)
                    }
                />
            </div>

            {current === null ? (
                <p className="rounded-lg border border-dashed py-12 text-center text-sm text-muted-foreground">
                    No patients are waiting for the laboratory.
                </p>
            ) : (
                <div className="grid items-start gap-6 lg:grid-cols-[16rem_1fr]">
                    <nav aria-label="Laboratory queue" className="grid gap-1">
                        {patients.map((patient) => (
                            <Link
                                key={patient.visit_id}
                                href={laboratoryIndex({
                                    query: {
                                        ...roomQuery,
                                        visit: patient.visit_id,
                                    },
                                })}
                                preserveScroll
                                className={cn(
                                    'grid gap-1 rounded-md border px-3 py-2 text-sm hover:bg-muted',
                                    patient.visit_id === current.visit_id &&
                                        'border-primary bg-muted',
                                )}
                            >
                                <span className="font-medium">
                                    {patient.name}
                                </span>
                                <span className="flex flex-wrap items-center gap-2 text-muted-foreground">
                                    {patient.patient_number}
                                    {patient.not_sent && (
                                        <Badge variant="outline">
                                            Not sent to lab yet
                                        </Badge>
                                    )}
                                    {patient.emergency && (
                                        <Badge variant="destructive">
                                            Emergency
                                        </Badge>
                                    )}
                                </span>
                            </Link>
                        ))}
                    </nav>

                    <div className="grid min-w-0 gap-5">
                        <div className="flex flex-wrap items-start justify-between gap-3 rounded-lg border bg-card p-4">
                            <div className="grid gap-1">
                                <h2 className="text-lg font-semibold">
                                    {current.name}
                                </h2>
                                <p className="text-sm text-muted-foreground">
                                    {[
                                        current.patient_number,
                                        current.sex,
                                        current.age_years === null
                                            ? null
                                            : `${current.age_years} years`,
                                        current.payer.type === 'sponsor'
                                            ? `Insured: ${current.payer.name}`
                                            : 'Cash payer',
                                        current.location
                                            ? `Queued at ${current.location}`
                                            : null,
                                    ]
                                        .filter(Boolean)
                                        .join(', ')}
                                </p>
                            </div>
                            {current.sent_by_doctor && canEnterResults && (
                                <Button
                                    disabled={!allDone}
                                    onClick={() =>
                                        router.post(
                                            LaboratoryController.returnToDoctor.url(
                                                current.visit_id,
                                            ),
                                        )
                                    }
                                >
                                    <ArrowLeft /> Send back to doctor
                                </Button>
                            )}
                        </div>

                        {Object.values(errors).length > 0 && (
                            <p
                                role="alert"
                                className="text-sm text-destructive"
                            >
                                {Object.values(errors).join(' ')}
                            </p>
                        )}

                        <div className="grid items-start gap-5 2xl:grid-cols-[18rem_1fr]">
                            <div className="grid gap-4">
                                <ul className="grid gap-1">
                                    {orders.map((item) => (
                                        <li
                                            key={item.id}
                                            className={cn(
                                                'flex items-center gap-1 rounded-md border pr-1',
                                                item.id === order?.id &&
                                                    'border-primary bg-muted',
                                            )}
                                        >
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    setPicked(item.id)
                                                }
                                                className="grid flex-1 gap-0.5 px-3 py-2 text-left text-sm"
                                            >
                                                <span className="font-medium">
                                                    {item.name}
                                                </span>
                                                <span className="text-muted-foreground">
                                                    {statusLabel(item)}
                                                </span>
                                            </button>
                                            {canAddTests && item.can_remove && (
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label={`Remove ${item.name}`}
                                                    onClick={() =>
                                                        confirm(
                                                            `Remove ${item.name}? Its charge is voided.`,
                                                        ) &&
                                                        router.delete(
                                                            LaboratoryController.cancelTest.url(
                                                                item.id,
                                                            ),
                                                        )
                                                    }
                                                >
                                                    <Trash2 />
                                                </Button>
                                            )}
                                        </li>
                                    ))}
                                </ul>
                                {canAddTests && (
                                    <AddTests
                                        key={current.visit_id}
                                        visit={current}
                                    />
                                )}
                            </div>

                            {order ? (
                                <TestPanel
                                    // Remount when the saved data changes, so the form shows it.
                                    key={`${order.id}-${order.status}`}
                                    order={order}
                                    canCollect={canCollectSamples}
                                    canEnter={canEnterResults}
                                    canApprove={canApproveResults}
                                />
                            ) : (
                                <p className="rounded-lg border border-dashed py-12 text-center text-sm text-muted-foreground">
                                    No tests requested yet. Choose them from the
                                    list.
                                </p>
                            )}
                        </div>
                    </div>
                </div>
            )}
        </>
    );
}
