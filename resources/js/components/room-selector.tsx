import { Form, usePage } from '@inertiajs/react';
import { useState } from 'react';
import RoomController from '@/actions/App/Http/Controllers/RoomController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';

export function RoomSelector() {
    const { currentRoom, rooms } = usePage().props;
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="outline" size="sm">
                    Room: {currentRoom?.name ?? 'Choose'}
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Sign in to a room</DialogTitle>
                    <DialogDescription>
                        Choose an active room in your current branch.
                    </DialogDescription>
                </DialogHeader>
                {rooms.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        There are no active rooms in this branch.
                    </p>
                ) : (
                    <Form
                        {...RoomController.store.form()}
                        onSuccess={() => setOpen(false)}
                        setDefaultsOnSuccess
                        className="grid gap-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="room_id">Room</Label>
                                    <select
                                        id="room_id"
                                        name="room_id"
                                        required
                                        defaultValue={currentRoom?.id ?? ''}
                                        className="h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs ring-offset-background outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                                    >
                                        <option value="" disabled>
                                            Choose a room
                                        </option>
                                        {rooms.map((room) => (
                                            <option
                                                key={room.id}
                                                value={room.id}
                                            >
                                                {room.name}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError message={errors.room_id} />
                                </div>
                                <Button
                                    type="submit"
                                    disabled={processing}
                                    className="justify-self-start"
                                >
                                    {processing
                                        ? 'Signing in…'
                                        : 'Sign in to room'}
                                </Button>
                            </>
                        )}
                    </Form>
                )}
            </DialogContent>
        </Dialog>
    );
}
