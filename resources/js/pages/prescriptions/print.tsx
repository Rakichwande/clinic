import { Head } from '@inertiajs/react';
import { Button } from '@/components/ui/button';

type ExternalPrescription = {
    medicine_name: string;
    dose: string;
    route: string;
    frequency: string;
    duration: string;
    quantity: string;
    instructions: string | null;
    prescribed_at: string;
};

export default function PrescriptionPrint({
    facilityName,
    patient,
    prescriberName,
    prescription,
}: {
    facilityName: string;
    patient: {
        name: string;
        patient_number: string;
    };
    prescriberName: string;
    prescription: ExternalPrescription;
}) {
    return (
        <>
            <Head title={`External prescription · ${patient.name}`} />

            <main className="mx-auto grid max-w-2xl gap-6 p-6 print:max-w-none print:bg-white print:p-8 print:text-black">
                <div className="flex justify-end print:hidden">
                    <Button onClick={() => window.print()}>
                        Print prescription
                    </Button>
                </div>

                <article className="grid gap-6 rounded-md border p-6 print:rounded-none print:border-0 print:p-0">
                    <header className="grid gap-2 border-b pb-4">
                        <h1 className="text-2xl font-semibold">
                            {facilityName}
                        </h1>
                        <p className="text-lg font-medium">
                            External prescription
                        </p>
                        <p className="text-sm">
                            Prescribed{' '}
                            {new Date(
                                prescription.prescribed_at,
                            ).toLocaleString()}
                        </p>
                    </header>

                    <section className="grid gap-1">
                        <p>
                            <strong>Patient:</strong> {patient.name}
                        </p>
                        <p>
                            <strong>Patient number:</strong>{' '}
                            {patient.patient_number}
                        </p>
                    </section>

                    <section className="grid gap-3">
                        <h2 className="text-lg font-semibold">
                            {prescription.medicine_name}
                        </h2>
                        <p>
                            <strong>Dose:</strong> {prescription.dose}
                        </p>
                        <p>
                            <strong>Route:</strong> {prescription.route}
                        </p>
                        <p>
                            <strong>Frequency:</strong> {prescription.frequency}
                        </p>
                        <p>
                            <strong>Duration:</strong> {prescription.duration}
                        </p>
                        <p>
                            <strong>Quantity:</strong> {prescription.quantity}
                        </p>
                        {prescription.instructions && (
                            <p className="whitespace-pre-wrap">
                                <strong>Instructions:</strong>{' '}
                                {prescription.instructions}
                            </p>
                        )}
                    </section>

                    <footer className="grid gap-1 border-t pt-4">
                        <p>
                            <strong>Prescriber:</strong> {prescriberName}
                        </p>
                        <p className="pt-8">Signature: ____________________</p>
                    </footer>
                </article>
            </main>
        </>
    );
}
