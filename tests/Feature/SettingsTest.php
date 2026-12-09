<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Modules\SettingModule\app\Models\Setting;
use Modules\SettingModule\app\Services\SettingService;
use Modules\SettingModule\database\Seeders\SettingModuleDatabaseSeeder;
use Modules\UserModule\app\Models\User;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    const HIDDEN = ['min_order_enabled', 'min_order_amount', 'free_delivery_enabled', 'free_delivery_threshold'];

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedPermissions();
        $this->super = $this->makeAdmin('super-admin');
    }

    private function settings(array $data = []): array
    {
        return $data + [
            'zone_delivery_fee' => '30', 'min_lead_hours' => '4', 'max_file_size_mb' => '100', 'whatsapp_number' => '01011112222',
            'instapay_number' => 'lo7a@instapay', 'instapay_name' => 'Lo7a Print', 'wallet_number' => '01033334444',
        ];
    }

    public function test_seeder_writes_the_defaults_once(): void
    {
        $this->seed(SettingModuleDatabaseSeeder::class);
        $this->assertSame(count(SettingService::DEFINITIONS), Setting::count());
        $this->assertSame(50, app(SettingService::class)->get('max_file_size_mb'));
        $this->assertFalse(app(SettingService::class)->get('min_order_enabled'));

        app(SettingService::class)->set(['max_file_size_mb' => 80]);
        $this->seed(SettingModuleDatabaseSeeder::class);   // keeps saved values
        $this->assertSame(80, app(SettingService::class)->get('max_file_size_mb'));
    }

    public function test_super_admin_saves_the_grouped_page(): void
    {
        $this->actingAs($this->super);
        $this->get(route('admin.settings.edit'))->assertOk()
            ->assertSeeInOrder([__('messages.settings.groups.delivery'), __('messages.settings.groups.uploads'), __('messages.settings.groups.contact'), __('messages.settings.groups.payment')])
            ->assertSee('name="zone_delivery_fee"', false)->assertSee('name="wallet_number"', false);

        $this->putJson(route('admin.settings.update'), $this->settings())->assertOk()->assertJsonPath('message', __('messages.settings.saved'));

        $service = app(SettingService::class);
        $this->assertSame(30, $service->get('zone_delivery_fee'));
        $this->assertSame(100, $service->get('max_file_size_mb'));
        $this->assertSame('Lo7a Print', $service->get('instapay_name'));
        $this->assertSame('number', Setting::where('key', 'zone_delivery_fee')->value('type'));
        $this->get(route('admin.settings.edit'))->assertSee('value="Lo7a Print"', false);

        // the cache is cleared on save
        $this->assertTrue(Cache::has(SettingService::CACHE_KEY));
        $this->putJson(route('admin.settings.update'), $this->settings(['instapay_name' => 'New Name']))->assertOk();
        $this->assertSame('New Name', app(SettingService::class)->get('instapay_name'));

        $this->putJson(route('admin.settings.update'), ['zone_delivery_fee' => '-1', 'max_file_size_mb' => '1.5'])
            ->assertStatus(422)->assertJsonValidationErrors(['zone_delivery_fee', 'max_file_size_mb']);
    }

    public function test_super_admin_only(): void
    {
        $this->makeRole('Everything', ['orders', 'students', 'pricing', 'coupons', 'referrals', 'ratings', 'content', 'admins', 'pickup_points', 'zones']);
        $admin = $this->makeAdmin('Everything');

        $this->actingAs($admin)->get(route('admin.settings.edit'))->assertForbidden();
        $this->actingAs($admin)->putJson(route('admin.settings.update'), $this->settings())->assertForbidden();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee(route('admin.zones.index'))->assertDontSee(route('admin.settings.edit'));
        $this->assertSame(0, Setting::count());

        $this->actingAs($this->super)->get(route('admin.dashboard'))->assertSee(route('admin.settings.edit'));
        $this->actingAs($this->makeStudent())->get(route('admin.settings.edit'))->assertForbidden();
    }

    public function test_hidden_features_are_not_rendered_saved_or_applied(): void
    {
        $this->seed(SettingModuleDatabaseSeeder::class);
        $this->actingAs($this->super);

        $page = $this->get(route('admin.settings.edit'))->assertOk()->assertDontSee(__('messages.settings.groups.order_limits'));
        foreach (self::HIDDEN as $key) {
            $page->assertDontSee($key)->assertDontSee(__('messages.settings.keys.' . $key));
        }

        // sent anyway: ignored
        $this->putJson(route('admin.settings.update'), $this->settings(['min_order_enabled' => 1, 'min_order_amount' => 500, 'free_delivery_enabled' => 1, 'free_delivery_threshold' => 300]))->assertOk();
        $service = app(SettingService::class);
        $this->assertFalse($service->get('min_order_enabled'));
        $this->assertSame(0, $service->get('min_order_amount'));

        // even when set in the DB, they are not applied while the feature is off
        $service->set(['min_order_enabled' => true, 'min_order_amount' => 500, 'free_delivery_enabled' => true, 'free_delivery_threshold' => 300]);
        $this->assertNull($service->minOrderAmount());
        $this->assertNull($service->freeDeliveryThreshold());
        $this->get(route('admin.settings.edit'))->assertDontSee('min_order_amount');

        // the switch in config('settingmodule.features.order_limits') shows and applies them
        config(['settingmodule.features.order_limits' => true]);
        $this->assertSame(500.0, $service->minOrderAmount());
        $this->assertSame(300.0, $service->freeDeliveryThreshold());
        $this->get(route('admin.settings.edit'))->assertSee(__('messages.settings.groups.order_limits'))->assertSee('name="min_order_amount"', false);
    }
}
