<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\PickupPointModule\app\Models\PickupPoint;
use Modules\PickupPointModule\app\Services\PickupPointService;
use Modules\PickupPointModule\database\Seeders\PickupPointsSeeder;
use Modules\StudentModule\app\Models\Student;
use Modules\UserModule\app\Models\User;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class PickupPointsTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedPermissions();
        $this->super = $this->makeAdmin('super-admin');
    }

    private function pointData(array $data = []): array
    {
        return $data + ['name' => 'Alex Engineering', 'address' => 'Shatby', 'notes' => 'Main gate, 9am to 5pm', 'delivery_fee' => '25', 'is_active' => 1];
    }

    public function test_crud(): void
    {
        $this->actingAs($this->super);
        $this->get(route('admin.pickup_points.index'))->assertOk()->assertSee(__('messages.pickup_points.title'));
        $this->get(route('admin.pickup_points.create'), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('data-modal-size', false);

        $this->postJson(route('admin.pickup_points.store'), $this->pointData())->assertOk()->assertJsonPath('reload', true);
        $point = PickupPoint::where('name', 'Alex Engineering')->firstOrFail();
        $this->assertTrue($point->is_active);
        $this->assertSame('Main gate, 9am to 5pm', $point->notes);
        $this->assertSame(10, $point->sort_order);   // not on the form: a new point goes last
        $this->assertSame('25.00', $point->delivery_fee);

        $this->get(route('admin.pickup_points.edit', $point->id))->assertOk();
        $this->putJson(route('admin.pickup_points.update', $point->id), $this->pointData(['name' => 'Alex Eng.', 'address' => 'Shatby, Alexandria', 'notes' => '', 'lat' => '31.2001', 'lng' => '29.9187']))
            ->assertOk()->assertJsonPath('row.address', 'Shatby, Alexandria')->assertJsonPath('row.delivery_fee', '25.00 EGP');
        $this->assertNull($point->fresh()->notes);
        $this->assertSame(10, $point->fresh()->sort_order);   // kept on edit
        $this->assertSame('31.2001000', $point->fresh()->lat);

        $this->patchJson(route('admin.pickup_points.active', $point->id), ['is_active' => 0])->assertOk()->assertJsonPath('message', __('messages.pickup_points.deactivated'));
        $this->assertFalse($point->fresh()->is_active);

        $this->getJson(route('admin.pickup_points.data', ['status' => 'inactive', 'search' => ['value' => 'Alexandria']]))->assertOk()->assertJsonPath('recordsFiltered', 1);
        $this->getJson(route('admin.pickup_points.data', ['status' => 'active']))->assertOk()->assertJsonPath('recordsFiltered', 0);

        $this->postJson(route('admin.pickup_points.store'), ['name' => '', 'notes' => str_repeat('x', 2001), 'lat' => 200])
            ->assertStatus(422)->assertJsonValidationErrors(['name', 'address', 'notes', 'lat', 'lng', 'delivery_fee', 'is_active']);

        $this->deleteJson(route('admin.pickup_points.destroy', $point->id))->assertOk()->assertJsonPath('row', null);
        $this->assertNull(PickupPoint::find($point->id));
        $this->assertSoftDeleted('pickup_points', ['id' => $point->id]);
    }

    public function test_permission(): void
    {
        $this->makeRole('Supervisor', ['orders']);
        $this->makeRole('Places', ['pickup_points']);
        $point = $this->makeCollege();

        $without = $this->makeAdmin('Supervisor');
        $this->actingAs($without)->get(route('admin.pickup_points.index'))->assertForbidden();
        $this->actingAs($without)->postJson(route('admin.pickup_points.store'), $this->pointData())->assertForbidden();
        $this->actingAs($without)->deleteJson(route('admin.pickup_points.destroy', $point->id))->assertForbidden();
        $this->actingAs($without)->get(route('admin.dashboard'))->assertOk()->assertDontSee(route('admin.pickup_points.index'));

        $with = $this->makeAdmin('Places');
        $this->actingAs($with)->get(route('admin.dashboard'))->assertOk()->assertSee(route('admin.pickup_points.index'));
        $this->actingAs($with)->get(route('admin.pickup_points.index'))->assertOk();
        $this->actingAs($with)->getJson(route('admin.pickup_points.data'))->assertOk()->assertJsonPath('recordsTotal', 1);

        // students never reach the admin screen
        $this->actingAs($this->makeStudent())->get(route('admin.pickup_points.index'))->assertForbidden();
    }

    public function test_a_point_used_by_students_can_not_be_deleted(): void
    {
        $point = $this->makeCollege();
        $this->makeStudent(['pickup_point_id' => $point->id]);

        $this->actingAs($this->super)->deleteJson(route('admin.pickup_points.destroy', $point->id))
            ->assertStatus(422)->assertJsonPath('message', __('messages.pickup_points.in_use'));
        $this->assertNotNull(PickupPoint::find($point->id));
    }

    public function test_a_point_of_deleted_students_only_is_soft_deleted_and_still_shown_to_them(): void
    {
        $point = $this->makeCollege(['name' => 'Old College']);
        $student = $this->makeStudent(['pickup_point_id' => $point->id])->userable;
        $student->delete();

        $this->actingAs($this->super)->deleteJson(route('admin.pickup_points.destroy', $point->id))->assertOk();
        $this->assertSoftDeleted('pickup_points', ['id' => $point->id]);

        // gone from the choices, the list and the validation; kept on the student
        $this->assertFalse(app(PickupPointService::class)->activePoints()->contains('id', $point->id));
        $this->getJson(route('admin.pickup_points.data', ['search' => ['value' => 'Old College']]))->assertJsonPath('recordsFiltered', 0);
        $this->assertSame('Old College', Student::withTrashed()->find($student->id)->pickupPoint->name);
    }

    public function test_active_points_and_seeder(): void
    {
        $this->seed(PickupPointsSeeder::class);
        $this->seed(PickupPointsSeeder::class);   // safe to run again
        $this->assertSame(4, PickupPoint::count());

        PickupPoint::where('name', 'Fine Arts')->update(['is_active' => false]);
        $this->makeCollege(['name' => 'Kiosk']);   // goes last (50)

        $names = app(PickupPointService::class)->activePoints()->pluck('name')->all();
        $this->assertSame(['Alex Engineering', 'Arab Academy', 'Pharos University', 'Kiosk'], $names);

        // the admin list has no sort order column but uses it when no column is clicked
        $rows = $this->actingAs($this->super)->getJson(route('admin.pickup_points.data'))->assertOk()->json('data');
        $this->assertSame(['Alex Engineering', 'Arab Academy', 'Fine Arts', 'Pharos University', 'Kiosk'], array_column($rows, 'name'));
        $this->assertArrayNotHasKey('sort_order', $rows[0]);

        // after the 3rd header click DataTables 2 sends a column with no direction: still the sort order
        $rows = $this->getJson(route('admin.pickup_points.data', ['columns' => [['data' => 'name', 'name' => 'name', 'orderable' => 'true']], 'order' => [['column' => 0, 'dir' => '']]]))->json('data');
        $this->assertSame('Alex Engineering', $rows[0]['name']);
        $this->assertSame('Kiosk', end($rows)['name']);
        // a real column order still works
        $rows = $this->getJson(route('admin.pickup_points.data', ['columns' => [['data' => 'name', 'name' => 'name', 'orderable' => 'true']], 'order' => [['column' => 0, 'dir' => 'desc']]]))->json('data');
        $this->assertSame('Pharos University', $rows[0]['name']);
    }

    public function test_reorder_by_drag_and_drop(): void
    {
        $this->seed(PickupPointsSeeder::class);   // Alex Engineering 10, Arab Academy 20, Fine Arts 30, Pharos University 40
        $id = fn ($name) => PickupPoint::where('name', $name)->value('id');
        $names = fn () => app(PickupPointService::class)->activePoints()->pluck('name')->all();

        $this->get(route('admin.pickup_points.index'))->assertRedirect();   // guest
        $this->actingAs($this->super)->get(route('admin.pickup_points.index'))->assertOk()
            ->assertSee('data-reorder="' . route('admin.pickup_points.reorder') . '"', false)->assertSee('Sortable.min.js');

        // the whole list: Pharos dragged to the top
        $this->patchJson(route('admin.pickup_points.reorder'), ['ids' => [$id('Pharos University'), $id('Alex Engineering'), $id('Arab Academy'), $id('Fine Arts')]])
            ->assertOk()->assertJsonPath('message', __('messages.pickup_points.reordered'));
        $this->assertSame(['Pharos University', 'Alex Engineering', 'Arab Academy', 'Fine Arts'], $names());

        // part of the list (a page / a filter): the two rows swap their places, the others stay
        $this->patchJson(route('admin.pickup_points.reorder'), ['ids' => [$id('Fine Arts'), $id('Arab Academy')]])->assertOk();
        $this->assertSame(['Pharos University', 'Alex Engineering', 'Fine Arts', 'Arab Academy'], $names());

        // equal sort orders are renumbered first
        PickupPoint::query()->update(['sort_order' => 0]);   // by name: Alex, Arab, Fine, Pharos
        $this->patchJson(route('admin.pickup_points.reorder'), ['ids' => [$id('Arab Academy'), $id('Alex Engineering')]])->assertOk();
        $this->assertSame(['Arab Academy', 'Alex Engineering', 'Fine Arts', 'Pharos University'], $names());
        $this->assertSame([10, 20, 30, 40], PickupPoint::ordered()->pluck('sort_order')->all());

        $this->patchJson(route('admin.pickup_points.reorder'), ['ids' => [$id('Fine Arts'), $id('Fine Arts'), 999]])
            ->assertStatus(422)->assertJsonValidationErrors(['ids.0', 'ids.2']);

        $this->makeRole('Supervisor', ['orders']);
        $without = $this->makeAdmin('Supervisor');
        $this->actingAs($without)->patchJson(route('admin.pickup_points.reorder'), ['ids' => [$id('Fine Arts'), $id('Arab Academy')]])->assertForbidden();
    }
}
