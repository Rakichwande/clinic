import { HandOverPanel } from '@/components/handover-panel';
import type { HandOverPatient } from '@/components/handover-panel';
import { ManageRoomsButton, RoomTabs } from '@/components/room-tabs';
import type { StationRoom } from '@/components/room-tabs';
import { Head, Link } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { index as pharmacyIndex } from '@/routes/pharmacy';

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

type Paginated<T> = {
    data: T[];
    links: PaginationLink[];
};

type ProductStock = {
    id: string;
    code: string;
    name: string;
    generic_name: string | null;
    dosage_form: string | null;
    strength: string | null;
    unit: string;
    available_quantity: string;
    reorder_level: string;
};

type ReorderAlert = {
    id: string;
    code: string;
    name: string;
    unit: string;
    available_quantity: string;
    reorder_level: string;
};

type ExpiryAlert = {
    id: string;
    batch_number: string;
    expiry_date: string;
    quantity_on_hand: string;
    product: {
        name: string;
        code: string;
        unit: string;
    };
};

type PharmacyStats = {
    active_products: number;
    reorder_alerts: number;
    expired_batches: number;
    expiring_batches: number;
};

function Pagination<T>({ page }: { page: Paginated<T> }) {
    if (page.links.length <= 3) {
        return null;
    }

    return (
        <nav aria-label="Pagination" className="flex flex-wrap gap-2">
            {page.links.map((link, index) => {
                const label = link.label
                    .replace('&laquo;', '‹')
                    .replace('&raquo;', '›');
                const className = `rounded-md border px-3 py-1.5 text-sm ${
                    link.active
                        ? 'border-primary bg-primary text-primary-foreground'
                        : 'border-input text-foreground'
                } ${link.url === null ? 'pointer-events-none opacity-50' : ''}`;

                return link.url === null ? (
                    <span key={`${label}-${index}`} className={className}>
                        {label}
                    </span>
                ) : (
                    <Link
                        key={`${label}-${index}`}
                        href={link.url}
                        className={className}
                        preserveScroll
                    >
                        {label}
                    </Link>
                );
            })}
        </nav>
    );
}

function ExpiryAlerts({
    title,
    description,
    batches,
    total,
    expired = false,
}: {
    title: string;
    description: string;
    batches: ExpiryAlert[];
    total: number;
    expired?: boolean;
}) {
    return (
        <Card>
            <CardHeader>
                <div className="flex flex-wrap items-start justify-between gap-2">
                    <div className="grid gap-1">
                        <CardTitle>{title}</CardTitle>
                        <p className="text-sm text-muted-foreground">
                            {description}
                        </p>
                    </div>
                    <Badge variant={expired ? 'destructive' : 'secondary'}>
                        {total}
                    </Badge>
                </div>
            </CardHeader>
            <CardContent className="grid gap-3">
                {batches.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No batches in this category.
                    </p>
                ) : (
                    batches.map((batch) => (
                        <div
                            key={batch.id}
                            className="flex flex-wrap items-center justify-between gap-3 border-b pb-3 last:border-b-0 last:pb-0"
                        >
                            <div className="grid gap-1">
                                <p className="font-medium">
                                    {batch.product.name}
                                </p>
                                <p className="text-sm text-muted-foreground">
                                    {batch.product.code}
                                    {' · Batch '}
                                    {batch.batch_number}
                                </p>
                            </div>
                            <div className="text-sm sm:text-right">
                                <p>
                                    {expired ? 'Expired' : 'Expires'}{' '}
                                    <span className="font-medium">
                                        {batch.expiry_date}
                                    </span>
                                </p>
                                <p className="text-muted-foreground">
                                    {batch.quantity_on_hand}{' '}
                                    {batch.product.unit} remaining
                                </p>
                            </div>
                        </div>
                    ))
                )}
                {total > batches.length && (
                    <p className="text-sm text-muted-foreground">
                        Showing {batches.length} of {total} batches.
                    </p>
                )}
            </CardContent>
        </Card>
    );
}

export default function PharmacyIndex({
    products,
    stats,
    reorderAlerts,
    expiredBatches,
    expiringBatches,
    patients,
    canDispense,
    rooms,
    selectedRoomId,
    canManageRooms,
}: {
    rooms: StationRoom[];
    selectedRoomId: string | null;
    canManageRooms: boolean;
    patients: HandOverPatient[];
    canDispense: boolean;
    products: Paginated<ProductStock>;
    stats: PharmacyStats;
    reorderAlerts: ReorderAlert[];
    expiredBatches: ExpiryAlert[];
    expiringBatches: ExpiryAlert[];
}) {
    return (
        <>
            <Head title="Pharmacy inventory" />

            <div className="grid gap-6">
                <div>
                    <h1 className="text-2xl font-semibold">
                        Pharmacy inventory
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Review facility stock, reorder levels, and batch expiry.
                        Available quantities exclude expired stock.
                    </p>
                </div>

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <RoomTabs
                        label="Pharmacy rooms"
                        rooms={rooms}
                        selectedRoomId={selectedRoomId}
                        href={(room) =>
                            pharmacyIndex(
                                room ? { query: { room } } : undefined,
                            )
                        }
                    />
                    {canManageRooms && <ManageRoomsButton type="pharmacy" />}
                </div>

                <HandOverPanel
                    patients={patients}
                    place="pharmacy"
                    canDispense={canDispense}
                />

                <section
                    aria-label="Inventory summary"
                    className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"
                >
                    {[
                        ['Active products', stats.active_products],
                        ['Reorder alerts', stats.reorder_alerts],
                        ['Expired batches', stats.expired_batches],
                        ['Expiring within 30 days', stats.expiring_batches],
                    ].map(([label, count]) => (
                        <Card key={label}>
                            <CardHeader className="pb-2">
                                <CardTitle className="text-sm font-medium">
                                    {label}
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <p className="text-2xl font-semibold">
                                    {count}
                                </p>
                            </CardContent>
                        </Card>
                    ))}
                </section>

                <section aria-labelledby="reorder-alerts-title">
                    <Card>
                        <CardHeader>
                            <div className="flex flex-wrap items-start justify-between gap-2">
                                <div className="grid gap-1">
                                    <CardTitle id="reorder-alerts-title">
                                        Reorder alerts
                                    </CardTitle>
                                    <p className="text-sm text-muted-foreground">
                                        Active products with configured reorder
                                        levels at or below that threshold, using
                                        unexpired stock.
                                    </p>
                                </div>
                                <Badge
                                    variant={
                                        stats.reorder_alerts > 0
                                            ? 'destructive'
                                            : 'secondary'
                                    }
                                >
                                    {stats.reorder_alerts}
                                </Badge>
                            </div>
                        </CardHeader>
                        <CardContent className="grid gap-3">
                            {reorderAlerts.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    No products are at or below their reorder
                                    level.
                                </p>
                            ) : (
                                reorderAlerts.map((product) => (
                                    <div
                                        key={product.id}
                                        className="flex flex-wrap items-center justify-between gap-3 border-b pb-3 last:border-b-0 last:pb-0"
                                    >
                                        <div className="grid gap-1">
                                            <p className="font-medium">
                                                {product.name}
                                            </p>
                                            <p className="text-sm text-muted-foreground">
                                                {product.code}
                                            </p>
                                        </div>
                                        <p className="text-sm sm:text-right">
                                            {product.available_quantity}{' '}
                                            {product.unit}
                                            {' available · reorder at '}
                                            {product.reorder_level}
                                        </p>
                                    </div>
                                ))
                            )}
                            {stats.reorder_alerts > reorderAlerts.length && (
                                <p className="text-sm text-muted-foreground">
                                    Showing {reorderAlerts.length} of{' '}
                                    {stats.reorder_alerts} products.
                                </p>
                            )}
                        </CardContent>
                    </Card>
                </section>

                <section
                    aria-label="Expiry alerts"
                    className="grid gap-4 xl:grid-cols-2"
                >
                    <ExpiryAlerts
                        title="Expired stock"
                        description="Batches with stock remaining past their expiry date."
                        batches={expiredBatches}
                        total={stats.expired_batches}
                        expired
                    />
                    <ExpiryAlerts
                        title="Expiring soon"
                        description="Unexpired batches expiring within 30 days."
                        batches={expiringBatches}
                        total={stats.expiring_batches}
                    />
                </section>

                <Card>
                    <CardHeader>
                        <CardTitle>Active products</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4">
                        {products.data.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No active products are configured.
                            </p>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[42rem] text-left text-sm">
                                    <thead className="border-b text-muted-foreground">
                                        <tr>
                                            <th className="px-3 py-2 font-medium">
                                                Product
                                            </th>
                                            <th className="px-3 py-2 font-medium">
                                                Available
                                            </th>
                                            <th className="px-3 py-2 font-medium">
                                                Reorder level
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {products.data.map((product) => (
                                            <tr
                                                key={product.id}
                                                className="border-b last:border-b-0"
                                            >
                                                <td className="px-3 py-3">
                                                    <p className="font-medium">
                                                        {product.name}
                                                    </p>
                                                    <p className="text-muted-foreground">
                                                        {product.code}
                                                        {product.generic_name
                                                            ? ` · ${product.generic_name}`
                                                            : ''}
                                                        {product.strength
                                                            ? ` · ${product.strength}`
                                                            : ''}
                                                        {product.dosage_form
                                                            ? ` · ${product.dosage_form}`
                                                            : ''}
                                                    </p>
                                                </td>
                                                <td className="px-3 py-3">
                                                    {product.available_quantity}{' '}
                                                    {product.unit}
                                                </td>
                                                <td className="px-3 py-3">
                                                    {product.reorder_level}{' '}
                                                    {product.unit}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                        <Pagination page={products} />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

PharmacyIndex.layout = {
    breadcrumbs: [
        {
            title: 'Pharmacy',
            href: pharmacyIndex(),
        },
    ],
};
