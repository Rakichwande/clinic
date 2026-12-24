import { useForm } from '@inertiajs/react';
import LaboratoryController from '@/actions/App/Http/Controllers/LaboratoryController';
import type { LabVisit } from '@/components/laboratory/types';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';

/** The service list: tick tests, then bill them in one go. */
export function AddTests({ visit }: { visit: LabVisit }) {
    const form = useForm<{ service_ids: string[] }>({ service_ids: [] });
    const requested = new Set(
        visit.orders
            .filter((order) => order.status !== 'completed')
            .map((order) => order.name),
    );
    const available = visit.services.filter(
        (service) => !requested.has(service.name),
    );
    const count = form.data.service_ids.length;

    return (
        <form
            className="grid gap-3 rounded-lg border bg-card p-3"
            onSubmit={(event) => {
                event.preventDefault();
                form.post(LaboratoryController.addTests.url(visit.visit_id), {
                    onSuccess: () => form.reset(),
                });
            }}
        >
            <h3 className="text-sm font-semibold">Add tests</h3>
            {available.length === 0 && (
                <p className="text-sm text-muted-foreground">
                    Every available test is already requested.
                </p>
            )}
            <ul className="grid max-h-64 gap-2 overflow-y-auto">
                {available.map((service) => (
                    <li key={service.id}>
                        <label className="flex items-start gap-2 text-sm">
                            <Checkbox
                                disabled={service.price === null}
                                checked={form.data.service_ids.includes(
                                    service.id,
                                )}
                                onCheckedChange={(checked) =>
                                    form.setData(
                                        'service_ids',
                                        checked === true
                                            ? [
                                                  ...form.data.service_ids,
                                                  service.id,
                                              ]
                                            : form.data.service_ids.filter(
                                                  (id) => id !== service.id,
                                              ),
                                    )
                                }
                            />
                            <span className="flex-1">{service.name}</span>
                            <span className="text-muted-foreground tabular-nums">
                                {service.price ?? 'No price'}
                            </span>
                        </label>
                    </li>
                ))}
            </ul>
            <Button disabled={count === 0 || form.processing}>
                {count === 0 ? 'Bill selected tests' : `Bill ${count} test(s)`}
            </Button>
        </form>
    );
}
