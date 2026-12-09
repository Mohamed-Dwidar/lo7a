<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\ExtraModule\app\Models\Extra;
use Modules\ExtraModule\app\Services\ExtraService;
use Modules\ExtraModule\database\Seeders\ExtrasSeeder;
use Modules\UserModule\app\Models\User;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class ExtrasTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedPermissions();
        $this->super = $this->makeAdmin('super-admin');
    }

    private function extraData(array $data = []): array
    {
        return $data + ['name' => 'Foam board mounting', 'applies_to' => 'file', 'price' => '40', 'delivery_fee' => '15', 'is_active' => 1];
    }

    public function test_seeder(): void
    {
        $this->seed(ExtrasSeeder::class);
        $this->seed(ExtrasSeeder::class);   // safe to run again

        $extra = Extra::sole();
        $this->assertSame('Foam board mounting', $extra->name);
        $this->assertSame('file', $extra->applies_to);
    }

    public function test_super_admin_edits_every_field(): void
    {
        $this->actingAs($this->super);
        $this->get(route('admin.extras.index'))->assertOk()->assertSee(route('admin.extras.create'));
        $this->get(route('admin.extras.create'), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('name="applies_to"', false);

        $this->postJson(route('admin.extras.store'), $this->extraData())->assertOk()->assertJsonPath('reload', true);
        $extra = Extra::where('name', 'Foam board mounting')->firstOrFail();
        $this->assertSame('40.00', $extra->price);
        $this->assertSame('15.00', $extra->delivery_fee);

        $this->get(route('admin.extras.edit', $extra->id))->assertOk()
            ->assertSee('name="name"', false)->assertSee('name="applies_to"', false)->assertSee('name="delivery_fee"', false);
        $this->putJson(route('admin.extras.update', $extra->id), $this->extraData(['name' => 'Rush service', 'applies_to' => 'order', 'price' => '100', 'delivery_fee' => '0']))
            ->assertOk()->assertJsonPath('row.applies_to', __('messages.extras.applies_to.order'))->assertJsonPath('row.price', '100.00 EGP per order');
        $extra->refresh();
        $this->assertSame(['Rush service', 'order', '100.00', '0.00'], [$extra->name, $extra->applies_to, $extra->price, $extra->delivery_fee]);

        $this->postJson(route('admin.extras.store'), ['applies_to' => 'box', 'price' => -1])
            ->assertStatus(422)->assertJsonValidationErrors(['name', 'applies_to', 'price', 'delivery_fee', 'is_active']);

        $this->deleteJson(route('admin.extras.destroy', $extra->id))->assertOk()->assertJsonPath('row', null);
        $this->assertSoftDeleted('extras', ['id' => $extra->id]);
    }

    public function test_pricing_admin_edits_price_and_active_only(): void
    {
        $this->makeRole('Pricing', ['pricing']);
        $pricing = $this->makeAdmin('Pricing');
        $extra = app(ExtraService::class)->create($this->extraData());

        $this->actingAs($pricing);
        $this->get(route('admin.extras.index'))->assertOk()->assertDontSee(route('admin.extras.create'));
        $this->getJson(route('admin.extras.data'))->assertOk()->assertJsonPath('data.0.price', '40.00 EGP per file')
            ->assertDontSee(route('admin.extras.destroy', $extra->id));

        // the form shows name / applies to / delivery fee as text, not as fields
        $this->get(route('admin.extras.edit', $extra->id))->assertOk()
            ->assertSee('name="price"', false)->assertSee('name="is_active"', false)
            ->assertDontSee('name="name"', false)->assertDontSee('name="applies_to"', false)->assertDontSee('name="delivery_fee"', false)
            ->assertSee('Foam board mounting');

        // only price + active are validated and saved; the rest of the request is ignored
        $this->putJson(route('admin.extras.update', $extra->id), ['name' => 'Hacked', 'applies_to' => 'order', 'delivery_fee' => '999', 'price' => '55.5', 'is_active' => 0])
            ->assertOk();
        $extra->refresh();
        $this->assertSame(['Foam board mounting', 'file', '15.00', '55.50', false], [$extra->name, $extra->applies_to, $extra->delivery_fee, $extra->price, $extra->is_active]);
        $this->putJson(route('admin.extras.update', $extra->id), ['name' => ''])->assertStatus(422)->assertJsonValidationErrors(['price', 'is_active'])
            ->assertJsonMissingValidationErrors(['name']);

        $this->patchJson(route('admin.extras.active', $extra->id), ['is_active' => 1])->assertOk();
        $this->assertTrue($extra->fresh()->is_active);

        // create / delete: super-admin only
        $this->get(route('admin.extras.create'))->assertForbidden();
        $this->postJson(route('admin.extras.store'), $this->extraData(['name' => 'New']))->assertForbidden();
        $this->deleteJson(route('admin.extras.destroy', $extra->id))->assertForbidden();
        $this->assertNotNull(Extra::find($extra->id));

        // the service enforces it too, whatever reaches it
        app(ExtraService::class)->update($extra->id, ['name' => 'Direct', 'delivery_fee' => 1, 'price' => 60], $pricing);
        $this->assertSame(['Foam board mounting', '15.00', '60.00'], [$extra->fresh()->name, $extra->fresh()->delivery_fee, $extra->fresh()->price]);
        try {
            app(ExtraService::class)->deleteOne($extra->id, $pricing);
            $this->fail('A pricing admin deleted an extra.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    public function test_without_pricing_permission(): void
    {
        $this->makeRole('Supervisor', ['orders']);
        $without = $this->makeAdmin('Supervisor');
        $extra = app(ExtraService::class)->create($this->extraData());

        $this->actingAs($without)->get(route('admin.extras.index'))->assertForbidden();
        $this->actingAs($without)->putJson(route('admin.extras.update', $extra->id), ['price' => 1, 'is_active' => 1])->assertForbidden();
    }
}
