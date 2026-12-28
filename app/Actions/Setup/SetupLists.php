<?php

namespace App\Actions\Setup;

use App\Models\Branch;
use App\Models\Payer;
use App\Models\Price;
use App\Models\Product;
use App\Models\Room;
use App\Models\Service;
use App\Models\TestComponent;
use Illuminate\Validation\Rule;

/** What each Setup tab holds. Fields marked fixed cannot change once saved, because old records rely on them. */
class SetupLists
{
    public const MODELS = [
        'branches' => Branch::class, 'rooms' => Room::class, 'services' => Service::class, 'payers' => Payer::class,
        'prices' => Price::class, 'products' => Product::class, 'lab_fields' => TestComponent::class,
    ];

    /** @return array<string, array{title: string, fields: array<string, array<string, mixed>>}> */
    public function for(string $facilityId): array
    {
        $options = fn (string $model, ?string $category = null): array => $model::withoutGlobalScopes()
            ->where('facility_id', $facilityId)
            ->when($category, fn ($query) => $query->where('category', $category))
            ->orderBy('name')->pluck('name', 'id')->all();
        $same = fn (array $values): array => array_combine($values, array_map(fn ($value) => ucfirst($value), $values));
        $exists = fn (string $table) => Rule::exists($table, 'id')->where('facility_id', $facilityId);
        $text = fn (string $label, bool $required = true) => ['label' => $label, 'type' => 'text', 'rules' => [$required ? 'required' : 'nullable', 'string', 'max:255']];
        $number = fn (string $label, bool $required = false) => ['label' => $label, 'type' => 'number', 'rules' => [$required ? 'required' : 'nullable', 'numeric', 'min:0', 'max:99999999']];
        $pick = fn (string $label, array $choices, bool $fixed = false) => ['label' => $label, 'type' => 'select', 'options' => $choices, 'fixed' => $fixed, 'rules' => ['required', Rule::in(array_keys($choices))]];
        $code = ['label' => 'Code', 'type' => 'text', 'fixed' => true, 'unique' => true, 'rules' => ['required', 'string', 'max:64']];
        $active = ['label' => 'Active', 'type' => 'checkbox', 'rules' => ['required', 'boolean']];
        $link = fn (string $label, string $table, array $choices) => ['label' => $label, 'type' => 'select', 'options' => $choices, 'fixed' => true, 'rules' => ['required', $exists($table)]];

        return [
            'branches' => ['title' => 'Branches', 'fields' => ['code' => $code, 'name' => $text('Name')]],
            'rooms' => ['title' => 'Rooms', 'fields' => [
                'branch_id' => $link('Branch', 'branches', $options(Branch::class)),
                'name' => $text('Name'),
                'type' => $pick('Type', $same(['reception', 'triage', 'consultation', 'laboratory', 'billing', 'pharmacy']), true),
                'is_active' => $active,
            ]],
            'services' => ['title' => 'Services', 'fields' => [
                'code' => $code, 'name' => $text('Name'),
                'category' => $pick('Kind', $same(['consultation', 'laboratory', 'procedure', 'medicine']), true),
                'is_active' => $active,
            ]],
            'payers' => ['title' => 'Payers and insurers', 'fields' => [
                'code' => $code, 'name' => $text('Name'),
                'type' => $pick('Pays by', ['cash' => 'Cash', 'sponsor' => 'Insurer or sponsor'], true),
                'is_active' => $active,
            ]],
            'prices' => ['title' => 'Prices', 'fields' => [
                'service_id' => $link('Service or medicine', 'services', $options(Service::class)),
                'payer_id' => ['label' => 'Payer (blank is the normal price)', 'type' => 'select', 'options' => $options(Payer::class), 'rules' => ['nullable', $exists('payers')]],
                'currency' => $pick('Currency', ['SSP' => 'SSP', 'USD' => 'USD']),
                'amount' => $number('Price', true),
                'effective_from' => ['label' => 'Starts on', 'type' => 'date', 'rules' => ['required', 'date_format:Y-m-d', 'after_or_equal:today']],
            ]],
            'products' => ['title' => 'Medicines', 'fields' => [
                'code' => $code, 'name' => $text('Name'), 'strength' => $text('Strength', false),
                'dosage_form' => $text('Form', false), 'unit' => $text('Unit sold'),
                'reorder_level' => $number('Reorder at', true), 'is_active' => $active,
            ]],
            'lab_fields' => ['title' => 'Lab result fields', 'fields' => [
                'service_id' => $link('Lab test', 'services', $options(Service::class, 'laboratory')),
                'name' => $text('Result name'), 'unit' => $text('Unit', false),
                'reference_range' => $text('Normal range (text)', false),
                'lower_limit' => $number('Lowest normal'), 'upper_limit' => $number('Highest normal'),
                'sort_order' => $number('Order', true), 'is_active' => $active,
            ]],
        ];
    }
}
