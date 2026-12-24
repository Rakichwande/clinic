import { Form } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

export function VoidButton({
    form,
}: {
    form: { action: string; method: 'post' };
}) {
    const [open, setOpen] = useState(false);

    if (!open) {
        return (
            <Button
                type="button"
                variant="ghost"
                size="sm"
                onClick={() => setOpen(true)}
            >
                Void
            </Button>
        );
    }

    return (
        <Form {...form} className="flex flex-wrap items-center gap-2">
            {({ processing, errors }) => (
                <>
                    <Input
                        name="reason"
                        aria-label="Reason for voiding"
                        placeholder="Reason"
                        maxLength={1000}
                        required
                    />
                    <Button size="sm" disabled={processing}>
                        Confirm void
                    </Button>
                    <InputError message={errors.reason ?? errors.item} />
                </>
            )}
        </Form>
    );
}
