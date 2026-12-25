import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type Access = { all_branches: boolean; branch_ids: string[] };
type Row = Access & {
    id: string;
    name: string;
    username: string;
    role: string;
    is_active: boolean;
};

export default function BranchAccess({
    branches,
    users,
    history,
}: {
    branches: { id: string; name: string; code: string }[];
    users: Row[];
    history: {
        id: string;
        by: string | null;
        for: string | null;
        at: string | null;
    }[];
}) {
    const errors = usePage().props.errors as Record<string, string>;
    const [edits, setEdits] = useState<Record<string, Access>>({});
    const [search, setSearch] = useState('');
    const [role, setRole] = useState('');
    const [saving, setSaving] = useState(false);

    const access = (user: Row): Access => edits[user.id] ?? user;
    const change = (user: Row, next: Partial<Access>) =>
        setEdits((current) => ({
            ...current,
            [user.id]: {
                all_branches: access(user).all_branches,
                branch_ids: access(user).branch_ids,
                ...next,
            },
        }));
    const toggle = (user: Row, branchId: string) => {
        const ids = access(user).branch_ids;
        change(user, {
            branch_ids: ids.includes(branchId)
                ? ids.filter((id) => id !== branchId)
                : [...ids, branchId],
        });
    };

    const shown = users.filter(
        (user) =>
            (role === '' || user.role === role) &&
            `${user.name} ${user.username}`
                .toLowerCase()
                .includes(search.toLowerCase()),
    );
    const changed = Object.keys(edits).length;

    function save() {
        router.put(
            '/branch-access',
            {
                users: Object.entries(edits).map(([id, value]) => ({
                    id,
                    ...value,
                })),
            },
            {
                preserveScroll: true,
                onStart: () => setSaving(true),
                onFinish: () => setSaving(false),
                onSuccess: () => setEdits({}),
            },
        );
    }

    return (
        <div className="grid gap-4 p-4">
            <Head title="Branch access" />
            <div>
                <h1 className="text-xl font-semibold">Branch access</h1>
                <p className="text-sm text-muted-foreground">
                    Choose where each person can sign in. Nothing changes until
                    you save.
                </p>
            </div>
            <div className="flex flex-wrap items-center gap-2">
                <Input
                    aria-label="Search users"
                    placeholder="Search name or username"
                    className="max-w-xs"
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                />
                <select
                    aria-label="Filter by role"
                    className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                    value={role}
                    onChange={(event) => setRole(event.target.value)}
                >
                    <option value="">All roles</option>
                    {[...new Set(users.map((user) => user.role))].map(
                        (name) => (
                            <option key={name}>{name}</option>
                        ),
                    )}
                </select>
                <Button disabled={changed === 0 || saving} onClick={save}>
                    Save changes{changed > 0 ? ` (${changed})` : ''}
                </Button>
                {changed > 0 && (
                    <Button variant="ghost" onClick={() => setEdits({})}>
                        Discard
                    </Button>
                )}
            </div>
            <InputError message={errors.users} />
            <div className="overflow-x-auto rounded-md border">
                <table className="w-full text-sm">
                    <thead>
                        <tr className="border-b text-left">
                            <th className="p-2">User</th>
                            <th className="p-2">All branches</th>
                            {branches.map((branch) => (
                                <th key={branch.id} className="p-2">
                                    {branch.name}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {shown.map((user) => (
                            <tr
                                key={user.id}
                                className={
                                    edits[user.id]
                                        ? 'border-b bg-muted'
                                        : 'border-b'
                                }
                            >
                                <td className="p-2">
                                    <strong>{user.name}</strong>{' '}
                                    <Badge variant="secondary">
                                        {user.role}
                                    </Badge>
                                    <span className="block text-muted-foreground">
                                        {user.username}
                                        {!user.is_active && ' · inactive'}
                                    </span>
                                </td>
                                <td className="p-2">
                                    <input
                                        type="checkbox"
                                        aria-label={`All branches for ${user.name}`}
                                        checked={access(user).all_branches}
                                        onChange={(event) =>
                                            change(user, {
                                                all_branches:
                                                    event.target.checked,
                                            })
                                        }
                                    />
                                </td>
                                {branches.map((branch) => (
                                    <td key={branch.id} className="p-2">
                                        <input
                                            type="checkbox"
                                            aria-label={`${branch.name} for ${user.name}`}
                                            disabled={access(user).all_branches}
                                            checked={
                                                access(user).all_branches ||
                                                access(user).branch_ids.includes(
                                                    branch.id,
                                                )
                                            }
                                            onChange={() =>
                                                toggle(user, branch.id)
                                            }
                                        />
                                    </td>
                                ))}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            {history.length > 0 && (
                <section className="grid gap-1 text-sm">
                    <h2 className="font-semibold">Recent changes</h2>
                    {history.map((entry) => (
                        <p key={entry.id}>
                            {entry.by} changed access for {entry.for}
                            {entry.at &&
                                ` · ${new Date(entry.at).toLocaleString()}`}
                        </p>
                    ))}
                </section>
            )}
        </div>
    );
}
