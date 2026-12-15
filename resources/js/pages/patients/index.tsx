import { Form, Head, Link } from '@inertiajs/react';
import PatientController from '@/actions/App/Http/Controllers/PatientController';
import VisitController from '@/actions/App/Http/Controllers/VisitController';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as patientsIndex } from '@/routes/patients';
import { index as queueIndex } from '@/routes/queue';

type Patient = {
    id: string;
    patient_number: string;
    name: string;
    sex: string | null;
    national_id: string | null;
    date_of_birth: string | null;
    age_years: number | null;
    age_estimated: boolean;
    phone: string | null;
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

export default function PatientsIndex({
    patients,
    search,
    payers,
    cashPayerId,
    consultationServices,
}: {
    patients: Patient[];
    search: string;
    payers: Payer[];
    cashPayerId: string | null;
    consultationServices: Service[];
}) {
    return (
        <>
            <Head title="Reception" />

            <div className="grid gap-6 xl:grid-cols-[minmax(0,1.3fr)_minmax(340px,0.7fr)]">
                <div className="grid content-start gap-6">
                    <Card>
                        <CardHeader>
                            <CardTitle>Find a patient</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-4">
                            <Form
                                action={patientsIndex()}
                                method="get"
                                className="flex flex-col gap-3 sm:flex-row"
                            >
                                <Input
                                    name="search"
                                    aria-label="Search patients"
                                    placeholder="Name, patient number, national ID, or phone"
                                    defaultValue={search}
                                />
                                <Button type="submit">Search</Button>
                            </Form>

                            {search !== '' && patients.length === 0 && (
                                <p className="text-sm text-muted-foreground">
                                    No matching patients found.
                                </p>
                            )}

                            {patients.length > 0 && (
                                <div className="grid gap-3">
                                    <p className="text-sm text-amber-700 dark:text-amber-300">
                                        Possible matches found. Check these
                                        records before registering a new
                                        patient.
                                    </p>
                                    {patients.map((patient) => (
                                        <div
                                            key={patient.id}
                                            className="grid gap-4 rounded-lg border p-4"
                                        >
                                            <div className="flex flex-wrap items-start justify-between gap-3">
                                                <div className="grid gap-1">
                                                    <div className="flex flex-wrap items-center gap-2">
                                                        <span className="font-medium">
                                                            {patient.name}
                                                        </span>
                                                        <Badge variant="secondary">
                                                            {
                                                                patient.patient_number
                                                            }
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
                                                    {patient.age_years !==
                                                        null && (
                                                        <p className="text-sm text-muted-foreground">
                                                            Age{' '}
                                                            {patient.age_years}
                                                            {patient.age_estimated
                                                                ? ' (estimated)'
                                                                : ''}
                                                        </p>
                                                    )}
                                                </div>
                                            </div>

                                            <Form
                                                {...VisitController.store.form(
                                                    patient,
                                                )}
                                                className="grid gap-3 border-t pt-4 sm:grid-cols-2"
                                            >
                                                {({ processing, errors }) => (
                                                    <>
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
                                                                    cashPayerId ??
                                                                    ''
                                                                }
                                                                className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                                                            >
                                                                <option value="">
                                                                    No payer
                                                                    selected
                                                                </option>
                                                                {payers.map(
                                                                    (payer) => (
                                                                        <option
                                                                            key={
                                                                                payer.id
                                                                            }
                                                                            value={
                                                                                payer.id
                                                                            }
                                                                        >
                                                                            {
                                                                                payer.name
                                                                            }
                                                                        </option>
                                                                    ),
                                                                )}
                                                            </select>
                                                            <InputError
                                                                message={
                                                                    errors.payer_id
                                                                }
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
                                                                className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                                                            >
                                                                <option value="">
                                                                    Add later
                                                                </option>
                                                                {consultationServices.map(
                                                                    (
                                                                        service,
                                                                    ) => (
                                                                        <option
                                                                            key={
                                                                                service.id
                                                                            }
                                                                            value={
                                                                                service.id
                                                                            }
                                                                        >
                                                                            {
                                                                                service.name
                                                                            }
                                                                        </option>
                                                                    ),
                                                                )}
                                                            </select>
                                                            <InputError
                                                                message={
                                                                    errors.service_id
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
                                                            Emergency — place at
                                                            top of queue
                                                        </label>

                                                        <div className="sm:col-span-2">
                                                            <Button
                                                                disabled={
                                                                    processing
                                                                }
                                                            >
                                                                Start visit and
                                                                send to queue
                                                            </Button>
                                                        </div>
                                                    </>
                                                )}
                                            </Form>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Register patient</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <Form
                                {...PatientController.store.form()}
                                resetOnSuccess
                                className="grid gap-4 sm:grid-cols-2"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <div className="grid gap-2 sm:col-span-2">
                                            <Label htmlFor="name">
                                                Full name
                                            </Label>
                                            <Input
                                                id="name"
                                                name="name"
                                                required
                                                maxLength={255}
                                            />
                                            <InputError message={errors.name} />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="sex">Sex</Label>
                                            <select
                                                id="sex"
                                                name="sex"
                                                defaultValue=""
                                                className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                                            >
                                                <option value="">
                                                    Not recorded
                                                </option>
                                                <option value="female">
                                                    Female
                                                </option>
                                                <option value="male">
                                                    Male
                                                </option>
                                                <option value="other">
                                                    Other
                                                </option>
                                            </select>
                                            <InputError message={errors.sex} />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="national_id">
                                                National ID (optional)
                                            </Label>
                                            <Input
                                                id="national_id"
                                                name="national_id"
                                                maxLength={255}
                                            />
                                            <InputError
                                                message={errors.national_id}
                                            />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="date_of_birth">
                                                Date of birth (optional)
                                            </Label>
                                            <Input
                                                id="date_of_birth"
                                                name="date_of_birth"
                                                type="date"
                                            />
                                            <InputError
                                                message={errors.date_of_birth}
                                            />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="age_years">
                                                Age if date of birth is unknown
                                            </Label>
                                            <Input
                                                id="age_years"
                                                name="age_years"
                                                type="number"
                                                min={0}
                                                max={130}
                                            />
                                            <InputError
                                                message={errors.age_years}
                                            />
                                        </div>

                                        <label className="flex items-center gap-2 text-sm sm:col-span-2">
                                            <input
                                                type="hidden"
                                                name="age_estimated"
                                                value="0"
                                            />
                                            <input
                                                type="checkbox"
                                                name="age_estimated"
                                                value="1"
                                            />
                                            Age is estimated
                                        </label>

                                        <div className="grid gap-2">
                                            <Label htmlFor="phone">
                                                Phone (optional)
                                            </Label>
                                            <Input
                                                id="phone"
                                                name="phone"
                                                maxLength={50}
                                            />
                                            <InputError
                                                message={errors.phone}
                                            />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="address">
                                                Address (optional)
                                            </Label>
                                            <Input
                                                id="address"
                                                name="address"
                                                maxLength={1000}
                                            />
                                            <InputError
                                                message={errors.address}
                                            />
                                        </div>

                                        <div className="sm:col-span-2">
                                            <Button disabled={processing}>
                                                Register patient
                                            </Button>
                                        </div>
                                    </>
                                )}
                            </Form>
                        </CardContent>
                    </Card>
                </div>

                <Card className="h-fit">
                    <CardHeader>
                        <CardTitle>Reception</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-3">
                        <p className="text-sm text-muted-foreground">
                            Search existing records before registration to help
                            avoid duplicates. National ID is optional; estimated
                            age can be recorded when date of birth is unknown.
                        </p>
                        <Button variant="outline" asChild>
                            <Link href={queueIndex()}>
                                Open the waiting queue
                            </Link>
                        </Button>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

PatientsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Reception',
            href: patientsIndex(),
        },
    ],
};
