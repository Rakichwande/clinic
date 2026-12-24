export function RoomNotice({ type }: { type: string }) {
    return (
        <p className="rounded-lg border border-dashed px-4 py-3 text-sm font-medium text-warning">
            Choose a {type} room with the Room button to see its patients.
        </p>
    );
}
