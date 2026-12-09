<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SettingModule\app\Services\SettingService;
use Modules\StudentModule\app\Models\StudentAddress;
use Modules\StudentModule\app\Services\StudentAddressService;
use Modules\UserModule\app\Models\User;
use Modules\ZoneModule\app\Models\Zone;
use Modules\ZoneModule\database\Seeders\ZonesSeeder;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class ZonesTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedPermissions();
        $this->super = $this->makeAdmin('super-admin');
    }

    public function test_crud_with_the_fee_from_the_settings_and_hidden_from_the_screens(): void
    {
        app(SettingService::class)->set(['zone_delivery_fee' => '37.5']);
        $this->actingAs($this->super);

        $this->get(route('admin.zones.index'))->assertOk()->assertSee(__('messages.zones.title'));
        $this->get(route('admin.zones.create'), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertDontSee('delivery_fee');

        // a delivery_fee in the request is ignored: a new zone gets the setting
        $this->postJson(route('admin.zones.store'), ['name' => 'Smouha', 'is_active' => 1, 'delivery_fee' => '1'])->assertOk()->assertJsonPath('reload', true);
        $zone = Zone::where('name', 'Smouha')->firstOrFail();
        $this->assertSame('37.50', $zone->delivery_fee);
        $this->assertSame(10, $zone->sort_order);

        // never on the screens nor in the JSON
        foreach ([route('admin.zones.index'), route('admin.zones.edit', $zone->id), route('admin.zones.data')] as $url) {
            $this->get($url)->assertOk()->assertDontSee('delivery_fee')->assertDontSee('37.5')->assertDontSee(__('messages.extras.attributes.delivery_fee'));
        }

        $this->putJson(route('admin.zones.update', $zone->id), ['name' => 'Smouha East', 'is_active' => 1, 'delivery_fee' => '1'])
            ->assertOk()->assertJsonPath('row.name', 'Smouha East')->assertJsonMissingPath('row.delivery_fee');
        $this->assertSame('37.50', $zone->fresh()->delivery_fee);

        $this->postJson(route('admin.zones.store'), ['name' => 'Smouha East', 'is_active' => 1])->assertStatus(422)->assertJsonValidationErrors('name');

        $this->patchJson(route('admin.zones.active', $zone->id), ['is_active' => 0])->assertOk()->assertJsonPath('message', __('messages.zones.deactivated'));
        $this->getJson(route('admin.zones.data', ['status' => 'inactive']))->assertJsonPath('recordsFiltered', 1);

        $this->deleteJson(route('admin.zones.destroy', $zone->id))->assertOk()->assertJsonPath('row', null);
        $this->assertSoftDeleted('zones', ['id' => $zone->id]);
    }

    public function test_changing_the_setting_updates_every_zone(): void
    {
        $a = $this->makeZone(['name' => 'Gleem'], 20);
        $b = $this->makeZone(['name' => 'Miami', 'is_active' => false], 20);
        $deleted = $this->makeZone(['name' => 'Old'], 20);
        $deleted->delete();

        $this->actingAs($this->super)->putJson(route('admin.settings.update'), $this->settings(['zone_delivery_fee' => '45']))->assertOk();

        $this->assertSame('45.00', $a->fresh()->delivery_fee);
        $this->assertSame('45.00', $b->fresh()->delivery_fee);
        $this->assertSame('45.00', Zone::withTrashed()->find($deleted->id)->delivery_fee);

        // saving other settings with the same fee leaves the zones alone
        Zone::whereKey($a->id)->update(['delivery_fee' => 99]);
        $this->putJson(route('admin.settings.update'), $this->settings(['zone_delivery_fee' => '45', 'whatsapp_number' => '01000000000']))->assertOk();
        $this->assertSame('99.00', $a->fresh()->delivery_fee);
    }

    public function test_a_zone_used_by_addresses_can_not_be_deleted(): void
    {
        $zone = $this->makeZone(['name' => 'Smouha']);
        $student = $this->makeStudent()->userable;
        app(StudentAddressService::class)->saveDefault($student, ['zone_id' => $zone->id, 'street' => 'Victor Emmanuel St.']);

        $this->actingAs($this->super)->deleteJson(route('admin.zones.destroy', $zone->id))
            ->assertStatus(422)->assertJsonPath('message', __('messages.zones.in_use'));
        $this->assertNotNull(Zone::find($zone->id));

        // once only deleted students have it, the zone can go; their address still shows it
        $student->delete();
        $this->deleteJson(route('admin.zones.destroy', $zone->id))->assertOk();
        $this->assertSame('Smouha', StudentAddress::where('student_id', $student->id)->first()->zone->name);
    }

    public function test_address_uses_an_active_zone(): void
    {
        $smouha = $this->makeZone(['name' => 'Smouha']);
        $hidden = $this->makeZone(['name' => 'Hidden zone', 'is_active' => false]);
        $this->actingAs($user = $this->makeStudent());

        $this->get(route('account.address.edit'))->assertOk()
            ->assertSee('<option value="' . $smouha->id . '"', false)->assertDontSee('Hidden zone')
            ->assertSee(__('messages.account.zone_placeholder'));

        $this->put(route('account.address.update'), ['zone_id' => $hidden->id, 'street' => 'X St.'])
            ->assertSessionHasErrors(['zone_id' => __('messages.account.zone_invalid')]);
        $this->put(route('account.address.update'), ['zone_id' => 999, 'street' => 'X St.'])->assertSessionHasErrors('zone_id');

        $this->put(route('account.address.update'), ['zone_id' => $smouha->id, 'street' => 'Victor Emmanuel St.'])->assertRedirect(route('account.profile.show'));
        $this->assertSame($smouha->id, $user->userable->addresses()->first()->zone_id);
        $this->get(route('account.profile.show'))->assertSee('Smouha');
        $this->get(route('account.address.edit'))->assertSee('<option value="' . $smouha->id . '" selected', false);
    }

    public function test_seeder_adds_the_alexandria_areas_with_the_setting_fee(): void
    {
        app(SettingService::class)->set(['zone_delivery_fee' => '40']);
        $this->makeZone(['name' => 'Smouha'], 99);   // already there: kept

        $this->seed(ZonesSeeder::class);
        $this->seed(ZonesSeeder::class);   // safe to run again

        $this->assertSame(count(ZonesSeeder::AREAS), Zone::count());
        $this->assertSame(count(ZonesSeeder::AREAS), count(array_unique(ZonesSeeder::AREAS)));
        $this->assertSame('40.00', Zone::where('name', 'Gleem')->value('delivery_fee'));
        $this->assertSame('99.00', Zone::where('name', 'Smouha')->value('delivery_fee'));
        $this->assertTrue(Zone::where('name', 'Abu Qir')->value('is_active'));
    }

    public function test_permission(): void
    {
        $this->makeRole('Pricing', ['pricing']);
        $this->makeRole('Zones', ['zones']);
        $zone = $this->makeZone();

        $without = $this->makeAdmin('Pricing');
        $this->actingAs($without)->get(route('admin.zones.index'))->assertForbidden();
        $this->actingAs($without)->deleteJson(route('admin.zones.destroy', $zone->id))->assertForbidden();

        $with = $this->makeAdmin('Zones');
        $this->actingAs($with)->get(route('admin.dashboard'))->assertSee(route('admin.zones.index'))->assertDontSee(route('admin.paper_prices.edit'));
        $this->actingAs($with)->get(route('admin.zones.index'))->assertOk();
        $this->actingAs($with)->getJson(route('admin.zones.data'))->assertJsonPath('recordsTotal', 1);
    }

    private function settings(array $data = []): array
    {
        return $data + ['zone_delivery_fee' => '0', 'min_lead_hours' => '3', 'max_file_size_mb' => '50', 'whatsapp_number' => '', 'instapay_number' => '', 'instapay_name' => '', 'wallet_number' => ''];
    }
}
