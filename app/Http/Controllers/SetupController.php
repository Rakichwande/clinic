<?php

namespace App\Http\Controllers;

use App\Actions\Pharmacy\AdjustStock;
use App\Actions\Pharmacy\ReceiveStock;
use App\Actions\Setup\DeleteRoom;
use App\Actions\Setup\SaveSetupRecord;
use App\Actions\Setup\SetupLists;
use App\Models\Batch;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SetupController extends Controller
{
    public function index(Request $request, SetupLists $lists): Response
    {
        $facilityId = $this->admin($request)->facility_id;
        $definitions = $lists->for($facilityId);
        $tab = (string) $request->query('tab', 'branches');
        $tab = $tab === 'stock' || isset($definitions[$tab]) ? $tab : 'branches';
        $fields = $definitions[$tab]['fields'] ?? [];

        return Inertia::render('setup/index', [
            'tab' => $tab,
            'defaults' => (object) ($tab === 'rooms' ? array_filter([
                'branch_id' => $request->session()->get('branch_id'),
                'type' => $request->query('type'),
            ]) : []),
            'tabs' => [...array_map(fn ($list) => $list['title'], $definitions), 'stock' => 'Stock'],
            'fields' => collect($fields)->map(fn (array $field, string $name) => [
                'name' => $name, 'label' => $field['label'], 'type' => $field['type'],
                'options' => (object) ($field['options'] ?? []), 'fixed' => $field['fixed'] ?? false,
            ])->values(),
            'rows' => $tab === 'stock' ? [] : SetupLists::MODELS[$tab]::withoutGlobalScopes()
                ->where('facility_id', $facilityId)
                ->orderByDesc('created_at')->limit(500)->get()
                ->map(fn (Model $row): array => ['id' => $row->getKey(), ...collect($fields)->keys()->mapWithKeys(fn (string $name) => [
                    $name => $name === 'effective_from' ? substr((string) $row->getAttribute($name), 0, 10) : $row->getAttribute($name),
                ])->all()]),
            'products' => $tab === 'stock' ? SetupLists::MODELS['products']::withoutGlobalScopes()
                ->where('facility_id', $facilityId)->where('is_active', true)->orderBy('name')->pluck('name', 'id') : (object) [],
            'batches' => $tab === 'stock' ? Batch::withoutGlobalScopes()->where('facility_id', $facilityId)
                ->with('product:id,facility_id,name')->orderBy('expiry_date')->get()
                ->map(fn (Batch $batch): array => [
                    'id' => $batch->id, 'product' => $batch->product->name, 'batch_number' => $batch->batch_number,
                    'expiry_date' => $batch->expiry_date->toDateString(), 'quantity' => (string) $batch->quantity_on_hand,
                ]) : [],
        ]);
    }

    public function save(Request $request, SetupLists $lists, SaveSetupRecord $action, string $list, ?string $id = null): RedirectResponse
    {
        $actor = $this->admin($request);
        $definitions = $lists->for($actor->facility_id);
        abort_unless(isset($definitions[$list]) && ($id === null || $list !== 'prices'), 404);
        $model = SetupLists::MODELS[$list];
        $record = $id === null ? new $model : $model::withoutGlobalScopes()->where('facility_id', $actor->facility_id)->findOrFail($id);
        $rules = [];

        foreach ($definitions[$list]['fields'] as $name => $field) {
            if ($id !== null && ($field['fixed'] ?? false)) {
                continue;
            }

            $rules[$name] = ($field['unique'] ?? false)
                ? [...$field['rules'], Rule::unique($record->getTable(), $name)->where('facility_id', $actor->facility_id)]
                : $field['rules'];
        }

        // Room names repeat across branches, but not inside one.
        if ($list === 'rooms') {
            $rules['name'][] = Rule::unique('rooms', 'name')
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $id === null ? $request->input('branch_id') : $record->getAttribute('branch_id'))
                ->ignore($id);
        }

        $action->handle($actor, $list, $record, $request->validate($rules), $request);

        return $this->back($list, 'Saved.');
    }

    public function destroyRoom(Request $request, DeleteRoom $action, string $id): RedirectResponse
    {
        $actor = $this->admin($request);
        $action->handle($actor, Room::withoutGlobalScopes()->where('facility_id', $actor->facility_id)->findOrFail($id), $request);

        return $this->back('rooms', 'Room deleted.');
    }

    public function receive(Request $request, ReceiveStock $action): RedirectResponse
    {
        $action->handle($this->admin($request), array_map(
            fn ($value) => is_numeric($value) ? (string) $value : $value,
            $request->only(['product_id', 'batch_number', 'expiry_date', 'quantity', 'unit_cost', 'reason']),
        ), $request);

        return $this->back('stock', 'Stock received.');
    }

    public function count(Request $request, string $batch, AdjustStock $action): RedirectResponse
    {
        $actor = $this->admin($request);
        $action->handle($actor, Batch::withoutGlobalScopes()->where('facility_id', $actor->facility_id)->findOrFail($batch), [
            'quantity_on_hand' => (string) $request->input('quantity_on_hand'),
            'reason' => $request->input('reason'),
        ], $request);

        return $this->back('stock', 'Stock count recorded.');
    }

    private function admin(Request $request): User
    {
        abort_unless($request->user()->hasPermissionTo('setup.manage'), 403);

        return $request->user();
    }

    private function back(string $tab, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('setup.index', ['tab' => $tab]);
    }
}
