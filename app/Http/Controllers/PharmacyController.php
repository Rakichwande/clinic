<?php

namespace App\Http\Controllers;

use App\Actions\Queue\PatientsInRoom;
use App\Actions\Queue\StationRooms;
use App\Models\Batch;
use App\Models\Product;
use App\Models\QueueEntry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PharmacyController extends Controller
{
    public function index(Request $request, StationRooms $stations, PatientsInRoom $patientsInRoom): Response
    {
        $this->authorize('pharmacy.view');

        $facilityId = $request->user()->facility_id;
        $today = today()->toDateString();
        $expiringThrough = today()->addDays(30)->toDateString();

        $eligibleStock = Batch::query()
            ->where('facility_id', $facilityId)
            ->whereDate('expiry_date', '>=', $today)
            ->where('quantity_on_hand', '>', 0)
            ->select(['facility_id', 'product_id'])
            ->selectRaw('SUM(quantity_on_hand) AS available_quantity')
            ->groupBy('facility_id', 'product_id');

        $lowStockQuery = Product::query()
            ->where('products.facility_id', $facilityId)
            ->where('products.is_active', true)
            ->where('products.reorder_level', '>', 0)
            ->leftJoinSub($eligibleStock, 'eligible_stock', function (JoinClause $join): void {
                $join->on('eligible_stock.facility_id', '=', 'products.facility_id')
                    ->on('eligible_stock.product_id', '=', 'products.id');
            })
            ->whereRaw('COALESCE(eligible_stock.available_quantity, 0) <= products.reorder_level');

        $reorderAlertCount = (clone $lowStockQuery)->count('products.id');
        $reorderAlerts = (clone $lowStockQuery)
            ->select([
                'products.id',
                'products.code',
                'products.name',
                'products.unit',
                'products.reorder_level',
            ])
            ->selectRaw('COALESCE(eligible_stock.available_quantity, 0) AS available_quantity')
            ->orderBy('products.name')
            ->orderBy('products.id')
            ->limit(10)
            ->get()
            ->map(static fn (Product $product): array => [
                'id' => $product->id,
                'code' => $product->code,
                'name' => $product->name,
                'unit' => $product->unit,
                'available_quantity' => (string) $product->available_quantity,
                'reorder_level' => (string) $product->reorder_level,
            ]);

        $expiredBatchQuery = static fn (): Builder => Batch::query()
            ->where('facility_id', $facilityId)
            ->where('quantity_on_hand', '>', 0)
            ->whereDate('expiry_date', '<', $today);

        $expiringBatchQuery = static fn (): Builder => Batch::query()
            ->where('facility_id', $facilityId)
            ->where('quantity_on_hand', '>', 0)
            ->whereDate('expiry_date', '>=', $today)
            ->whereDate('expiry_date', '<=', $expiringThrough);

        $expiredBatchCount = $expiredBatchQuery()->count();
        $expiringBatchCount = $expiringBatchQuery()->count();

        $formatBatch = static fn (Batch $batch): array => [
            'id' => $batch->id,
            'batch_number' => $batch->batch_number,
            'expiry_date' => $batch->expiry_date->toDateString(),
            'quantity_on_hand' => (string) $batch->quantity_on_hand,
            'product' => [
                'name' => $batch->product->name,
                'code' => $batch->product->code,
                'unit' => $batch->product->unit,
            ],
        ];

        $expiredBatches = $expiredBatchQuery()
            ->with('product:id,facility_id,code,name,unit')
            ->orderBy('expiry_date')
            ->orderBy('id')
            ->limit(10)
            ->get()
            ->map($formatBatch);

        $expiringBatches = $expiringBatchQuery()
            ->with('product:id,facility_id,code,name,unit')
            ->orderBy('expiry_date')
            ->orderBy('id')
            ->limit(10)
            ->get()
            ->map($formatBatch);

        $eligibleBatches = static fn (Builder $query): Builder => $query
            ->where('facility_id', $facilityId)
            ->whereDate('expiry_date', '>=', $today)
            ->where('quantity_on_hand', '>', 0);

        $products = Product::query()
            ->where('facility_id', $facilityId)
            ->where('is_active', true)
            ->withSum(['batches as available_quantity' => $eligibleBatches], 'quantity_on_hand')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(50)
            ->withQueryString()
            ->through(static fn (Product $product): array => [
                'id' => $product->id,
                'code' => $product->code,
                'name' => $product->name,
                'generic_name' => $product->generic_name,
                'dosage_form' => $product->dosage_form,
                'strength' => $product->strength,
                'unit' => $product->unit,
                'available_quantity' => (string) ($product->available_quantity ?? '0.000'),
                'reorder_level' => (string) $product->reorder_level,
            ]);

        $rooms = $stations->tabs($request, 'pharmacy', QueueEntry::query()
            ->where('status', 'consulted')
            ->whereNull('return_room_id'));
        $selectedRoomId = $stations->selected($request, $rooms);

        return Inertia::render('pharmacy/index', [
            'patients' => $patientsInRoom->handle($stations->shown($request, 'pharmacy', $selectedRoomId)),
            'rooms' => $rooms,
            'selectedRoomId' => $selectedRoomId,
            'canManageRooms' => $request->user()->hasPermissionTo('setup.manage'),
            'canDispense' => $request->user()->hasPermissionTo('pharmacy.dispense'),
            'products' => $products,
            'stats' => [
                'active_products' => $products->total(),
                'reorder_alerts' => $reorderAlertCount,
                'expired_batches' => $expiredBatchCount,
                'expiring_batches' => $expiringBatchCount,
            ],
            'reorderAlerts' => $reorderAlerts,
            'expiredBatches' => $expiredBatches,
            'expiringBatches' => $expiringBatches,
        ]);
    }
}
