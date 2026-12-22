import { Form, Head, Link } from '@inertiajs/react';
import { index as patientsIndex } from '@/routes/patients';
import { index as queueIndex } from '@/routes/queue';
import PatientResults from '@/components/patients/patient-results';
import RegisterPatientForm from '@/components/patients/register-patient-form';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';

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

            <div className="grid gap-6">
                <Card>
                    <CardHeader>
                        <CardTitle>Find a patient</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="flex flex-col gap-3 sm:flex-row">
                            <Form
                                action={patientsIndex()}
                                method="get"
                                className="flex min-w-0 flex-1 flex-col gap-3 sm:flex-row"
                            >
                                <Input
                                    name="search"
                                    aria-label="Search patients"
                                    placeholder="Name, patient number, national ID, or phone"
                                    defaultValue={search}
                                />
                                <Button type="submit">Search</Button>
                            </Form>
                            <Button variant="outline" asChild>
                                <Link href={queueIndex()}>
                                    Open the waiting queue
                                </Link>
                            </Button>
                        </div>
                    </CardContent>
                </Card>

                <PatientResults
                    patients={patients}
                    search={search}
                    payers={payers}
                    cashPayerId={cashPayerId}
                    consultationServices={consultationServices}
                />

                <RegisterPatientForm />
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
