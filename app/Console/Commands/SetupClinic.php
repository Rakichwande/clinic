<?php

namespace App\Console\Commands;

use App\Models\Branch;
use App\Models\Facility;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class SetupClinic extends Command
{
    protected $signature = 'clinic:setup {--facility=} {--facility-code=} {--branch=} {--branch-code=} {--admin=} {--username=} {--password=}';

    protected $description = 'Create a new clinic: facility, first branch, standard roles and an administrator';

    private const ROLES = [
        Role::ADMIN => [],
        'Receptionist' => ['patients.view', 'patients.create', 'visits.create', 'charges.create', 'queue.view', 'queue.send'],
        'Triage Nurse' => ['triage.view', 'triage.record', 'queue.view'],
        'Doctor' => ['consultations.view', 'consultations.record', 'orders.create', 'prescriptions.create', 'queue.view'],
        'Lab Technician' => ['laboratory.view', 'laboratory.collect', 'laboratory.results.enter', 'laboratory.results.approve', 'orders.create', 'queue.view'],
        'Cashier' => ['billing.view', 'billing.create_invoice', 'billing.take_payment', 'billing.void_item', 'billing.shift.open', 'billing.shift.close'],
        'Pharmacist' => ['pharmacy.view', 'pharmacy.dispense', 'queue.view'],
    ];

    public function handle(): int
    {
        $ask = fn (string $option, string $question): string => trim((string) ($this->option($option) ?? $this->ask($question)));
        $data = [
            'facility' => $ask('facility', 'Clinic name'),
            'facility_code' => Str::upper($ask('facility-code', 'Clinic code used at login')),
            'branch' => $ask('branch', 'First branch name'),
            'branch_code' => Str::upper($ask('branch-code', 'Branch code used at login')),
            'admin' => $ask('admin', 'Administrator full name'),
            'username' => Str::lower($ask('username', 'Administrator username')),
            'password' => (string) ($this->option('password') ?? $this->secret('Administrator password (8 or more characters)')),
        ];
        $validator = Validator::make($data, [
            'facility' => 'required|max:255', 'facility_code' => 'required|max:64|unique:facilities,code',
            'branch' => 'required|max:255', 'branch_code' => 'required|max:64',
            'admin' => 'required|max:255', 'username' => 'required|max:255|regex:/^[a-z0-9_.-]+$/', 'password' => 'required|min:8',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        DB::transaction(function () use ($data): void {
            $facility = Facility::query()->create(['name' => $data['facility'], 'code' => $data['facility_code']]);
            Branch::withoutGlobalScopes()->create(['facility_id' => $facility->id, 'code' => $data['branch_code'], 'name' => $data['branch']]);
            $roles = collect(self::ROLES)->map(fn (array $permissions, string $name) => Role::withoutGlobalScopes()->create([
                'facility_id' => $facility->id, 'name' => $name, 'permissions' => $permissions,
            ]));
            User::query()->create([
                'facility_id' => $facility->id, 'role_id' => $roles[Role::ADMIN]->id, 'name' => $data['admin'],
                'username' => $data['username'], 'password' => $data['password'], 'is_active' => true, 'all_branches' => true,
            ]);
        });

        $this->info('Clinic created. Sign in, then open Setup to add rooms, services, prices and medicines.');

        return self::SUCCESS;
    }
}
