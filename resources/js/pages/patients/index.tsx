import { Form, Head, Link, usePage } from '@inertiajs/react';
import { Search, UserPlus } from 'lucide-react';
import { useState } from 'react';
import { PageHeader } from '@/components/page-header';
import PatientResults from '@/components/patients/patient-results';
import type { Patient } from '@/components/patients/patient-results';
import RegisterPatientForm from '@/components/patients/register-patient-form';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index as patientsIndex } from '@/routes/patients';
import { index as queueIndex } from '@/routes/queue';

type Option = { id: string; name: string };

export default function PatientsIndex({
    patients,
    search,
    payers,
    cashPayerId,
    consultationServices,
    triageRooms,
}: {
    patients: Patient[];
    search: string;
    payers: Array<Option & { type: string }>;
    cashPayerId: string | null;
    consultationServices: Option[];
    triageRooms: Option[];
}) {
    const { auth } = usePage().props;
    const [registering, setRegistering] = useState(false);

    return (
        <>
            <Head title="Reception" />

            <PageHeader
                title="Reception"
                description="Search first. Register only if the patient is not found."
                actions={
                    <>
                        <Button variant="outline" asChild>
                            <Link href={queueIndex()}>Waiting queue</Link>
                        </Button>
                        {auth.canRegisterPatients && (
                            <Button
                                variant="outline"
                                aria-expanded={registering}
                                onClick={() => setRegistering(!registering)}
                            >
                                <UserPlus />
                                {registering
                                    ? 'Close registration'
                                    : 'New patient'}
                            </Button>
                        )}
                    </>
                }
            />

            <Form
                action={patientsIndex()}
                method="get"
                onSuccess={() => setRegistering(false)}
                className="flex max-w-3xl gap-2"
            >
                <div className="relative flex-1">
                    <Search
                        className="pointer-events-none absolute top-4 left-4 size-4 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <Input
                        key={search}
                        name="search"
                        autoFocus
                        aria-label="Search patients"
                        placeholder="Name, patient number, ID number or phone"
                        defaultValue={search}
                        className="h-12 bg-card pl-11"
                    />
                </div>
                <Button type="submit" className="h-12 px-6">
                    Search
                </Button>
            </Form>

            <PatientResults
                patients={patients}
                search={search}
                payers={payers}
                cashPayerId={cashPayerId}
                consultationServices={consultationServices}
                triageRooms={triageRooms}
            />

            {auth.canRegisterPatients && registering && (
                <RegisterPatientForm
                    insurers={payers.filter((payer) => payer.type === 'sponsor')}
                    onDone={() => setRegistering(false)}
                />
            )}
        </>
    );
}

PatientsIndex.layout = {
    breadcrumbs: [{ title: 'Reception', href: patientsIndex() }],
};
