import { Form } from '@inertiajs/react';
import TriageController from '@/actions/App/Http/Controllers/TriageController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type Procedure = {
    id: string;
    name: string;
    quantity: number;
    notes: string | null;
};

export function ProcedureForm({
    visitId,
    services,
    procedures,
}: {
    visitId: string;
    services: Array<{ id: string; name: string }>;
    procedures: Procedure[];
}) {
    return (
        <section className="grid gap-3 border-t px-5 py-4">
            <h3 className="text-sm font-semibold">Procedures</h3>
            {procedures.length > 0 && (
                <ul className="grid gap-1 text-sm">
                    {procedures.map((procedure) => (
                        <li key={procedure.id}>
                            {procedure.name} × {procedure.quantity}
                            {procedure.notes && (
                                <span className="text-muted-foreground">
                                    {' '}
                                    ({procedure.notes})
                                </span>
                            )}
                        </li>
                    ))}
                </ul>
            )}
            <Form
                {...TriageController.storeProcedure.form(visitId)}
                resetOnSuccess
                options={{ preserveScroll: true }}
                className="grid gap-2 sm:grid-cols-[minmax(0,1fr)_5rem_minmax(0,1fr)_auto]"
            >
                {({ errors, processing }) => (
                    <>
                        <select
                            name="service_id"
                            aria-label="Procedure"
                            required
                            defaultValue=""
                            className="h-10 rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="" disabled>
                                Choose a procedure
                            </option>
                            {services.map((service) => (
                                <option key={service.id} value={service.id}>
                                    {service.name}
                                </option>
                            ))}
                        </select>
                        <Input
                            name="quantity"
                            type="number"
                            min={1}
                            max={100}
                            defaultValue={1}
                            aria-label="Quantity"
                        />
                        <Input
                            name="notes"
                            maxLength={2000}
                            placeholder="Procedure note"
                            aria-label="Procedure note"
                        />
                        <Button variant="outline" disabled={processing}>
                            Add and bill
                        </Button>
                        <div className="sm:col-span-4">
                            <InputError
                                message={errors.service_id ?? errors.quantity}
                            />
                        </div>
                    </>
                )}
            </Form>
        </section>
    );
}
