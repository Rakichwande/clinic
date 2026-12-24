import { useForm } from '@inertiajs/react';
import DiagnosisController from '@/actions/App/Http/Controllers/DiagnosisController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';

export function OrderAndSend({
    visitId,
    services,
}: {
    visitId: string;
    services: { id: string; name: string }[];
}) {
    const form = useForm<{ service_ids: string[] }>({ service_ids: [] });
    const errors = form.errors as Record<string, string>;

    return (
        <section className="grid gap-2 rounded-md border p-4 text-sm">
            <h2 className="font-semibold">Order tests and send to lab</h2>
            <div className="grid gap-1 sm:grid-cols-2">
                {services.map((service) => (
                    <label key={service.id} className="flex gap-2">
                        <input
                            type="checkbox"
                            checked={form.data.service_ids.includes(service.id)}
                            onChange={(event) =>
                                form.setData(
                                    'service_ids',
                                    event.target.checked
                                        ? [...form.data.service_ids, service.id]
                                        : form.data.service_ids.filter(
                                              (id) => id !== service.id,
                                          ),
                                )
                            }
                        />
                        {service.name}
                    </label>
                ))}
            </div>
            {Object.values(errors).map((message) => (
                <InputError key={message} message={message} />
            ))}
            <Button
                type="button"
                className="justify-self-end"
                disabled={form.processing || form.data.service_ids.length === 0}
                onClick={() =>
                    form.post(DiagnosisController.orderAndSend.url(visitId))
                }
            >
                Order and send
            </Button>
        </section>
    );
}
