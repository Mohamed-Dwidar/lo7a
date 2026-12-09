<?php

namespace Tests\Concerns;

use Modules\AdminModule\app\Services\AdminService;
use Modules\AdminModule\app\Services\RoleService;
use Modules\AdminModule\database\Seeders\PermissionsSeeder;
use Modules\PickupPointModule\app\Models\PickupPoint;
use Modules\PickupPointModule\app\Services\PickupPointService;
use Modules\UserModule\app\Models\User;
use Modules\StudentModule\app\Services\StudentService;
use Modules\ZoneModule\app\Models\Zone;
use Modules\ZoneModule\app\Services\ZoneService;

// accounts built through the real services (the same path as register / the admin screens)
trait CreatesAccounts
{
    protected function seedPermissions(): void
    {
        $this->seed(PermissionsSeeder::class);
    }

    protected function makeStudent(array $data = []): User
    {
        return app(StudentService::class)->register($data + [
            'name' => 'Test Student',
            'email' => 'student' . uniqid() . '@example.com',
            'phone' => '010' . str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT),   // unique per student
            'password' => 'secret-123',
        ]);
    }

    protected function makeCollege(array $data = []): PickupPoint
    {
        return app(PickupPointService::class)->create($data + [
            'name' => 'College ' . uniqid(),
            'address' => 'Shatby',
            'is_active' => true,
        ]);
    }

    protected function makeZone(array $data = [], float $deliveryFee = 0): Zone
    {
        return app(ZoneService::class)->create($data + ['name' => 'Zone ' . uniqid(), 'is_active' => true], $deliveryFee);
    }

    // the id of the zone with this name (made on first use)
    protected function zoneId(string $name): int
    {
        return (Zone::where('name', $name)->first() ?? $this->makeZone(['name' => $name]))->id;
    }

    /**
     * Bare orders rows with these ids (for tests of the order hooks that pass order ids by hand: students.first_order_id,
     * referral_rewards.order_id and coupon_usages.order_id point to orders). They belong to a placeholder student.
     */
    protected function makeOrderRows(array $ids): void
    {
        $studentId = $this->makeStudent(['name' => 'Order Placeholder'])->userable->id;
        foreach ($ids as $id) {
            \Illuminate\Support\Facades\DB::table('orders')->insert([
                'id' => $id, 'code' => 'LO-' . (1000 + $id), 'student_id' => $studentId,
                'order_status_id' => \Illuminate\Support\Facades\DB::table('order_statuses')->where('key', 'files_received')->value('id'),
                'payment_method' => 'cash', 'destination_type' => 'pickup_point', 'recipient_name' => 'Placeholder',
                'recipient_phone' => '01000000000', 'delivery_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    protected function makeAdmin(string $role = 'super-admin', array $data = []): User
    {
        $admin = app(AdminService::class)->create($data + [
            'name' => 'Test Admin',
            'email' => 'admin' . uniqid() . '@example.com',
            'password' => 'secret-123',
            'status' => 'active',
            'role' => $role,
        ]);

        return $admin->user;
    }

    protected function makeRole(string $name, array $permissions = []): void
    {
        app(RoleService::class)->create(['name' => $name, 'permissions' => $permissions]);
    }
}
