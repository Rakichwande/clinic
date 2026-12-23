import { Form } from '@inertiajs/react';
import TriageController from '@/actions/App/Http/Controllers/TriageController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';

type RoomOption = {
    id: string;
    name: string;
};

export function MoveToRoomForm({
    visitId,
    rooms,
}: {
    visitId: string;
    rooms: RoomOption[];
}) {
    if (rooms.length === 0) {
        return (
            <p className="border-t pt-4 text-sm text-muted-foreground">
                No active consultation rooms are configured for this branch.
            </p>
        );
    }

    return (
        <Form
            {...TriageController.move.form(visitId)}
            className="grid gap-3 border-t pt-4"
        >
            {({ errors, processing }) => (
                <>
                    <div className="grid gap-2 sm:grid-cols-[auto_1fr_auto] sm:items-center">
                        <Label htmlFor={`destination-room-${visitId}`}>
                            Send to
                        </Label>
                        <select
                            id={`destination-room-${visitId}`}
                            name="room_id"
                            required
                            defaultValue=""
                            className="h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs ring-offset-background outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                        >
                            <option value="" disabled>
                                Choose a consultation room
                            </option>
                            {rooms.map((room) => (
                                <option key={room.id} value={room.id}>
                                    {room.name}
                                </option>
                            ))}
                        </select>
                        <Button type="submit" disabled={processing}>
                            {processing ? 'Sending…' : 'Send'}
                        </Button>
                    </div>
                    <InputError message={errors.room_id ?? errors.visit} />
                </>
            )}
        </Form>
    );
}
