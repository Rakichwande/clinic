import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';

type Value = string | number | boolean | null;
type Field = {
    name: string;
    label: string;
    type: string;
    options: Record<string, string>;
    fixed: boolean;
};
type Row = { id: string; [key: string]: Value };
type Batch = {
    id: string;
    product: string;
    batch_number: string;
    expiry_date: string;
    quantity: string;
};

const box = 'h-9 rounded-md border border-input bg-background px-3 text-sm';

function RecordForm({
    url,
    fields,
    row,
    defaults = {},
    onDone,
}: {
    url: string;
    fields: Field[];
    row: Row | null;
    defaults?: Record<string, string>;
    onDone: () => void;
}) {
    const errors = usePage().props.errors as Record<string, string>;
    const [busy, setBusy] = useState(false);

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const form = event.currentTarget;
        const data: Record<string, string | boolean> = {};

        for (const field of fields) {
            const input = form.elements.namedItem(field.name) as
                | HTMLInputElement
                | HTMLSelectElement
                | null;

            if (input) {
                data[field.name] =
                    field.type === 'checkbox'
                        ? (input as HTMLInputElement).checked
                        : input.value;
            }
        }

        router.post(url, data, {
            preserveScroll: true,
            preserveState: true,
            onStart: () => setBusy(true),
            onFinish: () => setBusy(false),
            onSuccess: () => {
                form.reset();
                onDone();
            },
        });
    }

    return (
        <form onSubmit={submit} className="grid gap-3 sm:grid-cols-3">
            {fields.map((field) => {
                const value = row ? row[field.name] : defaults[field.name];
                const locked = row !== null && field.fixed;

                return (
                    <label key={field.name} className="grid gap-1 text-sm">
                        {field.label}
                        {field.type === 'select' ? (
                            <select
                                name={field.name}
                                defaultValue={String(value ?? '')}
                                disabled={locked}
                                className={box}
                            >
                                <option value="">Select…</option>
                                {Object.entries(field.options).map(
                                    ([key, label]) => (
                                        <option key={key} value={key}>
                                            {label}
                                        </option>
                                    ),
                                )}
                            </select>
                        ) : field.type === 'checkbox' ? (
                            <input
                                type="checkbox"
                                name={field.name}
                                defaultChecked={
                                    row === null ? true : Boolean(value)
                                }
                                className="size-4"
                            />
                        ) : (
                            <input
                                type={field.type}
                                step="any"
                                name={field.name}
                                defaultValue={String(value ?? '')}
                                disabled={locked}
                                className={box}
                            />
                        )}
                        <InputError message={errors[field.name]} />
                    </label>
                );
            })}
            <Button className="self-end" disabled={busy}>
                {row ? 'Save changes' : 'Add'}
            </Button>
        </form>
    );
}

export default function Setup({
    tab,
    tabs,
    defaults,
    fields,
    rows,
    products,
    batches,
}: {
    tab: string;
    tabs: Record<string, string>;
    defaults: Record<string, string>;
    fields: Field[];
    rows: Row[];
    products: Record<string, string>;
    batches: Batch[];
}) {
    const [editing, setEditing] = useState<Row | null>(null);
    const [search, setSearch] = useState('');
    const show = (field: Field, value: Value) =>
        field.type === 'checkbox'
            ? value
                ? 'Yes'
                : 'No'
            : (field.options[String(value)] ?? value ?? '—');
    function remove(row: Row) {
        if (window.confirm(`Delete ${row.name}?`)) {
            router.delete(`/setup/rooms/${row.id}`, {
                preserveScroll: true,
                onSuccess: () => setEditing(null),
            });
        }
    }

    const roomError = (usePage().props.errors as Record<string, string>).room;
    const shown = rows.filter((row) =>
        fields
            .map((field) => show(field, row[field.name]))
            .join(' ')
            .toLowerCase()
            .includes(search.toLowerCase()),
    );
    const receive: Field[] = [
        ['product_id', 'Medicine', 'select'],
        ['batch_number', 'Batch number', 'text'],
        ['expiry_date', 'Expiry date', 'date'],
        ['quantity', 'Quantity received', 'number'],
        ['unit_cost', 'Cost per unit', 'number'],
        ['reason', 'Note', 'text'],
    ].map(([name, label, type]) => ({
        name,
        label,
        type,
        options: products,
        fixed: false,
    }));

    return (
        <div className="grid gap-4 p-4">
            <Head title="Setup" />
            <h1 className="text-xl font-semibold">Setup</h1>
            <nav className="flex flex-wrap gap-2">
                {Object.entries(tabs).map(([key, title]) => (
                    <Button
                        key={key}
                        asChild
                        size="sm"
                        variant={key === tab ? 'default' : 'outline'}
                    >
                        <Link
                            href={`/setup?tab=${key}`}
                            onClick={() => setEditing(null)}
                        >
                            {title}
                        </Link>
                    </Button>
                ))}
            </nav>

            {tab === 'stock' ? (
                <>
                    <h2 className="font-semibold">Receive stock</h2>
                    <RecordForm
                        url="/setup/stock/receive"
                        fields={receive}
                        row={null}
                        onDone={() => {}}
                    />
                    <h2 className="font-semibold">Correct a stock count</h2>
                    {batches.map((batch) => (
                        <details key={batch.id} className="text-sm">
                            <summary>
                                {batch.product} · {batch.batch_number} · expires{' '}
                                {batch.expiry_date} · {batch.quantity} in stock
                            </summary>
                            <RecordForm
                                url={`/setup/stock/${batch.id}/count`}
                                fields={[
                                    {
                                        name: 'quantity_on_hand',
                                        label: 'Counted quantity',
                                        type: 'number',
                                        options: {},
                                        fixed: false,
                                    },
                                    {
                                        name: 'reason',
                                        label: 'Reason',
                                        type: 'text',
                                        options: {},
                                        fixed: false,
                                    },
                                ]}
                                row={null}
                                onDone={() => {}}
                            />
                        </details>
                    ))}
                </>
            ) : (
                <>
                    {tab === 'prices' && (
                        <p className="text-sm text-muted-foreground">
                            To change a price, add a new one with its start
                            date. Old bills stay as they were.
                        </p>
                    )}
                    <RecordForm
                        key={`${tab}-${editing?.id ?? 'new'}`}
                        url={`/setup/${tab}${editing ? `/${editing.id}` : ''}`}
                        fields={fields}
                        row={editing}
                        defaults={defaults}
                        onDone={() => setEditing(null)}
                    />
                    {editing && (
                        <Button
                            variant="ghost"
                            className="justify-self-start"
                            onClick={() => setEditing(null)}
                        >
                            Cancel editing
                        </Button>
                    )}
                    <InputError message={roomError} />
                    <input
                        aria-label="Search this list"
                        placeholder="Search this list"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        className={`${box} max-w-xs`}
                    />
                    <div className="overflow-x-auto rounded-md border">
                        <table className="w-full text-left text-sm">
                            <thead>
                                <tr className="border-b">
                                    {fields.map((field) => (
                                        <th key={field.name} className="p-2">
                                            {field.label}
                                        </th>
                                    ))}
                                    <th />
                                </tr>
                            </thead>
                            <tbody>
                                {shown.map((row) => (
                                    <tr key={row.id} className="border-b">
                                        {fields.map((field) => (
                                            <td
                                                key={field.name}
                                                className="p-2"
                                            >
                                                {show(field, row[field.name])}
                                            </td>
                                        ))}
                                        <td className="p-2">
                                            {tab !== 'prices' && (
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    onClick={() =>
                                                        setEditing(row)
                                                    }
                                                >
                                                    Edit
                                                </Button>
                                            )}
                                            {tab === 'rooms' && (
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    className="text-destructive"
                                                    onClick={() => remove(row)}
                                                >
                                                    Delete
                                                </Button>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </>
            )}
        </div>
    );
}
