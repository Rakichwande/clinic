<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Facility;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PhaseOneDemoSeeder extends Seeder
{
    private const TEST_PASSWORD = '1234';

    public function run(): void
    {
        DB::transaction(function (): void {
            $facility = Facility::query()->updateOrCreate(
                ['code' => 'DEMO-SS-01'],
                ['name' => 'Phase 1 Demo Clinic'],
            );

            Branch::withoutGlobalScope('facility')->updateOrCreate(
                ['facility_id' => $facility->id, 'code' => 'MAIN'],
                ['name' => 'Main Branch'],
            );

            $roles = [];

            foreach ([
                'Admin' => [
                    'users.view',
                    'users.create',
                    'users.update',
                    'users.reset_password',
                    'patients.view',
                    'patients.create',
                    'visits.create',
                    'charges.create',
                    'queue.view',
                    'queue.send',
                    'triage.view',
                    'triage.record',
                    'consultations.view',
                    'consultations.record',
                    'orders.create',
                    'laboratory.view',
                    'laboratory.collect',
                    'laboratory.results.enter',
                    'laboratory.results.approve',
                    'prescriptions.create',
                    'billing.view',
                    'billing.create_invoice',
                    'billing.take_payment',
                    'billing.void_item',
                    'billing.shift.open',
                    'billing.shift.close',
                    'pharmacy.view',
                    'pharmacy.dispense',
                ],
                'Viewer' => ['users.view'],
                'Creator' => ['users.view', 'users.create'],
                'Editor' => ['users.view', 'users.update'],
                'Password Admin' => ['users.view', 'users.update', 'users.reset_password'],
                'No Access' => [],
                'Receptionist' => ['patients.view', 'patients.create', 'visits.create', 'charges.create', 'queue.view', 'queue.send'],
                'Triage Nurse' => ['triage.view', 'triage.record', 'queue.view'],
                'Doctor' => ['consultations.view', 'consultations.record', 'orders.create', 'prescriptions.create', 'queue.view'],
                'Lab Technician' => ['laboratory.view', 'laboratory.collect', 'laboratory.results.enter', 'laboratory.results.approve', 'orders.create', 'queue.view'],
                'Pharmacist' => ['pharmacy.view', 'pharmacy.dispense', 'queue.view'],
                'Cashier' => ['billing.view', 'billing.create_invoice', 'billing.take_payment', 'billing.void_item', 'billing.shift.open', 'billing.shift.close', 'queue.view'],
            ] as $name => $permissions) {
                $roles[$name] = Role::withoutGlobalScope('facility')->updateOrCreate(
                    ['facility_id' => $facility->id, 'name' => $name],
                    ['permissions' => $permissions],
                );
            }

            foreach ([
                ['username' => 'demo.admin', 'name' => 'Demo Administrator', 'role' => 'Admin', 'active' => true],
                ['username' => 'demo.reception', 'name' => 'Demo Receptionist', 'role' => 'Receptionist', 'active' => true],
                ['username' => 'demo.nurse', 'name' => 'Demo Triage Nurse', 'role' => 'Triage Nurse', 'active' => true],
                ['username' => 'demo.doctor', 'name' => 'Demo Doctor', 'role' => 'Doctor', 'active' => true],
                ['username' => 'demo.lab', 'name' => 'Demo Lab Technician', 'role' => 'Lab Technician', 'active' => true],
                ['username' => 'demo.cashier', 'name' => 'Demo Cashier', 'role' => 'Cashier', 'active' => true],
                ['username' => 'demo.pharmacist', 'name' => 'Demo Pharmacist', 'role' => 'Pharmacist', 'active' => true],
                ['username' => 'demo.viewer', 'name' => 'Demo Viewer', 'role' => 'Viewer', 'active' => true],
                ['username' => 'demo.creator', 'name' => 'Demo Creator', 'role' => 'Creator', 'active' => true],
                ['username' => 'demo.editor', 'name' => 'Demo Editor', 'role' => 'Editor', 'active' => true],
                ['username' => 'demo.password', 'name' => 'Demo Password Admin', 'role' => 'Password Admin', 'active' => true],
                ['username' => 'demo.noview', 'name' => 'Demo No Access User', 'role' => 'No Access', 'active' => true],
                ['username' => 'demo.inactive', 'name' => 'Inactive Demo User', 'role' => 'Admin', 'active' => false],
            ] as $user) {
                $account = User::query()->updateOrCreate(
                    ['facility_id' => $facility->id, 'username' => $user['username']],
                    [
                        'role_id' => $roles[$user['role']]->id,
                        'name' => $user['name'],
                        'email' => $user['username'].'@example.test',
                        'password' => self::TEST_PASSWORD,
                        'is_active' => $user['active'],
                        'all_branches' => $user['role'] === 'Admin',
                    ],
                );

                if ($user['role'] !== 'Admin') {
                    $account->branches()->syncWithoutDetaching(
                        Branch::withoutGlobalScope('facility')->where('facility_id', $facility->id)->where('code', 'MAIN')->pluck('id')->all(),
                    );
                }
            }

            // A second branch with nobody restricted to it, to show access being refused.
            Branch::withoutGlobalScope('facility')->updateOrCreate(
                ['facility_id' => $facility->id, 'code' => 'EAST'],
                ['name' => 'East Branch'],
            );

            $otherFacility = Facility::query()->updateOrCreate(
                ['code' => 'DEMO-SS-02'],
                ['name' => 'Phase 1 Other Demo Facility'],
            );

            Branch::withoutGlobalScope('facility')->updateOrCreate(
                ['facility_id' => $otherFacility->id, 'code' => 'OTHER'],
                ['name' => 'Other Main Branch'],
            );

            $otherAdminRole = Role::withoutGlobalScope('facility')->updateOrCreate(
                ['facility_id' => $otherFacility->id, 'name' => 'Admin'],
                [
                    'permissions' => [
                        'users.view',
                        'users.create',
                        'users.update',
                        'users.reset_password',
                        'patients.view',
                        'patients.create',
                        'visits.create',
                        'charges.create',
                        'queue.view',
                        'queue.send',
                        'triage.view',
                        'triage.record',
                        'consultations.view',
                        'consultations.record',
                        'orders.create',
                        'laboratory.view',
                        'laboratory.collect',
                        'laboratory.results.enter',
                        'laboratory.results.approve',
                        'prescriptions.create',
                        'billing.view',
                        'billing.create_invoice',
                        'billing.take_payment',
                        'billing.void_item',
                        'billing.shift.open',
                        'billing.shift.close',
                        'pharmacy.view',
                        'pharmacy.dispense',
                    ],
                ],
            );

            User::query()->updateOrCreate(
                ['facility_id' => $otherFacility->id, 'username' => 'other.admin'],
                [
                    'role_id' => $otherAdminRole->id,
                    'name' => 'Other Facility Administrator',
                    'email' => 'other.admin@example.test',
                    'password' => self::TEST_PASSWORD,
                    'is_active' => true,
                    'all_branches' => true,
                ],
            );
        });

        $this->call(RoomSeeder::class);
    }
}
