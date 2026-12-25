import { Input } from '@/components/ui/input';
import { Form, usePage } from '@inertiajs/react';
import VisitController from '@/actions/App/Http/Controllers/VisitController';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';

export type Patient = {
    id: string;
    patient_number: string;
    name: string;
    sex: string | null;
    national_id: string | null;
    date_of_birth: string | null;
    age_years: number | null;
    age_estimated: boolean;
    phone: string | null;
    in_queue: boolean;
};

type Payer = {
    id: string;
    name: string;
    type: string;
};

type Service = {
    id: string;
    name: string;
};

export default function PatientResults({
    patients,
    search,
    payers,
    cashPayerId,
    consultationServices,
    triageRooms,
}: {
    patients: Patient[];
    search: string;
    payers: Payer[];
    cashPayerId: string | null;
    consultationServices: Service[];
    triageRooms: Service[];
}) {
    const { auth } = usePage().props;

    return (
        <>
            {search !== '' && patients.length === 0 && (
                <p className="text-sm text-muted-foreground">
                    No patient matches that search. Use New patient to register
                    them.
                </p>
            )}

            {patients.length > 0 && (
                <div className="grid max-w-3xl gap-3">
                    <p className="text-sm text-muted-foreground">
                        {patients.length} found. Check the details before
                        starting a visit.
                    </p>
                    {patients.map((patient) => (
                        <div
                            key={patient.id}
                            className="grid gap-4 rounded-xl border bg-card p-4"
                        >
                            <div className="flex flex-wrap items-start justify-between gap-3">
                                <div className="grid gap-1">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className="font-medium">
                                            {patient.name}
                                        </span>
                                        <Badge variant="secondary">
                                            {patient.patient_number}
                                        </Badge>
                                    </div>
                                    <p className="text-sm text-muted-foreground">
                                        {[
                                            patient.sex,
                                            patient.phone,
                                            patient.national_id,
                                        ]
                                            .filter(Boolean)
                                            .join(' · ') ||
                                            'No additional details'}
                                    </p>
                                    {patient.age_years !== null && (
                                        <p className="text-sm text-muted-foreground">
                                            Age {patient.age_years}
                                            {patient.age_estimated
                                                ? ' (estimated)'
                                                : ''}
                                        </p>
                                    )}
                                </div>
                            </div>

                            {patient.in_queue ? (
                                <p className="border-t pt-3 text-sm font-medium text-success">
                                    Already in the queue
                                </p>
                            ) : auth.canStartVisits ? (
                                <Form
                                    {...VisitController.store.form(patient)}
                                    className="grid gap-3 border-t pt-4 sm:grid-cols-2"
                                >
                                    {({ processing, errors }) => (
                                        <>
                                            <InputError
                                                message={errors.visit}
                                                className="sm:col-span-2"
                                            />
                                            <div className="grid gap-2">
                                                <Label
                                                    htmlFor={`member-${patient.id}`}
                                                >
                                                    Member number (insured)
                                                </Label>
                                                <Input
                                                    id={`member-${patient.id}`}
                                                    name="member_number"
                                                    maxLength={100}
                                                    placeholder="Blank uses the one on file"
                                                />
                                                <InputError
                                                    message={
                                                        errors.member_number
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label
                                                    htmlFor={`payer-${patient.id}`}
                                                >
                                                    Payer
                                                </Label>
                                                <select
                                                    id={`payer-${patient.id}`}
                                                    name="payer_id"
                                                    defaultValue={
                                                        cashPayerId ?? ''
                                                    }
                                                    className="h-10 rounded-md border border-input bg-background px-3 text-sm"
                                                >
                                                    <option value="">
                                                        No payer selected
                                                    </option>
                                                    {payers.map((payer) => (
                                                        <option
                                                            key={payer.id}
                                                            value={payer.id}
                                                        >
                                                            {payer.name}
                                                        </option>
                                                    ))}
                                                </select>
                                                <InputError
                                                    message={errors.payer_id}
                                                />
                                            </div>

                                            <div className="grid gap-2">
                                                <Label
                                                    htmlFor={`service-${patient.id}`}
                                                >
                                                    Consultation fee
                                                </Label>
                                                <select
                                                    id={`service-${patient.id}`}
                                                    name="service_id"
                                                    defaultValue=""
                                                    className="h-10 rounded-md border border-input bg-background px-3 text-sm"
                                                >
                                                    <option value="">
                                                        Select fee
                                                    </option>
                                                    {consultationServices.map(
                                                        (service) => (
                                                            <option
                                                                key={service.id}
                                                                value={
                                                                    service.id
                                                                }
                                                            >
                                                                {service.name}
                                                            </option>
                                                        ),
                                                    )}
                                                </select>
                                                <InputError
                                                    message={errors.service_id}
                                                />
                                            </div>

                                            <div className="hidden gap-2 [form:has(input[name=emergency]:checked)_&]:grid">
                                                <Label
                                                    htmlFor={`triage-${patient.id}`}
                                                >
                                                    Send to
                                                </Label>
                                                <select
                                                    id={`triage-${patient.id}`}
                                                    name="triage_room_id"
                                                    className="h-10 rounded-md border border-input bg-background px-3 text-sm"
                                                >
                                                    <option value="">
                                                        Select triage room
                                                    </option>
                                                    {triageRooms.map((room) => (
                                                        <option
                                                            key={room.id}
                                                            value={room.id}
                                                        >
                                                            {room.name}
                                                        </option>
                                                    ))}
                                                </select>
                                                <InputError
                                                    message={
                                                        errors.triage_room_id
                                                    }
                                                />
                                            </div>

                                            <label className="flex items-center gap-2 text-sm sm:col-span-2">
                                                <input
                                                    type="hidden"
                                                    name="emergency"
                                                    value="0"
                                                />
                                                <input
                                                    type="checkbox"
                                                    name="emergency"
                                                    value="1"
                                                />
                                                Emergency — place at top of
                                                queue
                                            </label>

                                            <div className="sm:col-span-2">
                                                <Button disabled={processing}>
                                                    Start visit
                                                </Button>
                                            </div>
                                        </>
                                    )}
                                </Form>
                            ) : null}
                        </div>
                    ))}
                </div>
            )}
        </>
    );
}
