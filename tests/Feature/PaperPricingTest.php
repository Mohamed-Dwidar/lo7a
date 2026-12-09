<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\PaperModule\app\Models\PaperPrice;
use Modules\PaperModule\app\Models\PaperSize;
use Modules\PaperModule\app\Models\PaperType;
use Modules\PaperModule\database\Seeders\PaperModuleDatabaseSeeder;
use Modules\PaperModule\database\Seeders\PaperSeeder;
use Modules\UserModule\app\Models\User;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class PaperPricingTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedPermissions();
        $this->super = $this->makeAdmin('super-admin');
    }

    public function test_seeder(): void
    {
        $this->seed(PaperSeeder::class);
        $this->seed(PaperSeeder::class);   // safe to run again

        $this->assertSame(['Plain', 'Semi-glossy', 'Glossy'], PaperType::ordered()->pluck('name')->all());
        $this->assertSame(['A0', 'A1', 'A2', 'A3', 'A4'], PaperSize::ordered()->pluck('name')->all());
        $this->assertSame(841, PaperSize::where('name', 'A0')->value('width_mm'));
        $this->assertSame(0, PaperPrice::count());   // the prices come from PaperPricesSeeder
    }

    public function test_price_seeder_follows_size_and_type_and_keeps_admin_prices(): void
    {
        $this->seed(PaperModuleDatabaseSeeder::class);
        $this->assertSame(15, PaperPrice::count());   // 3 types x 5 sizes

        $cell = fn ($type, $size) => PaperPrice::where('paper_type_id', PaperType::where('name', $type)->value('id'))
            ->where('paper_size_id', PaperSize::where('name', $size)->value('id'))->first();
        $this->assertSame(['100.00', '125.00'], [$cell('Plain', 'A4')->price_bw, $cell('Plain', 'A4')->price_color]);
        $this->assertSame(['400.00', '500.00'], [$cell('Glossy', 'A0')->price_bw, $cell('Glossy', 'A0')->price_color]);
        foreach (PaperPrice::all() as $price) {
            foreach ([$price->price_bw, $price->price_color] as $amount) {
                $this->assertTrue($amount >= 100 && $amount <= 500, "price {$amount} out of 100 - 500");
            }
            $this->assertGreaterThan((float) $price->price_bw, (float) $price->price_color);
        }
        // bigger size / better type = higher price
        $this->assertGreaterThan((float) $cell('Plain', 'A1')->price_bw, (float) $cell('Plain', 'A0')->price_bw);
        $this->assertGreaterThan((float) $cell('Plain', 'A1')->price_bw, (float) $cell('Glossy', 'A1')->price_bw);

        // an admin's price is kept when seeding again
        $cell('Plain', 'A4')->update(['price_bw' => 90, 'price_color' => null]);
        $this->seed(PaperModuleDatabaseSeeder::class);
        $this->assertSame(15, PaperPrice::count());
        $this->assertSame(['90.00', null], [$cell('Plain', 'A4')->price_bw, $cell('Plain', 'A4')->price_color]);
    }

    public function test_types_and_sizes_crud(): void
    {
        $this->actingAs($this->super);

        $this->get(route('admin.paper_types.index'))->assertOk()->assertSee(__('messages.paper_types.title'));
        $this->postJson(route('admin.paper_types.store'), ['name' => 'Glossy', 'is_active' => 1])->assertOk()->assertJsonPath('reload', true);
        $type = PaperType::where('name', 'Glossy')->firstOrFail();
        $this->assertSame(10, $type->sort_order);
        $this->postJson(route('admin.paper_types.store'), ['name' => 'Glossy', 'is_active' => 1])->assertStatus(422)->assertJsonValidationErrors('name');
        $this->putJson(route('admin.paper_types.update', $type->id), ['name' => 'Glossy 200g', 'is_active' => 1])->assertOk()->assertJsonPath('row.name', 'Glossy 200g');
        $this->patchJson(route('admin.paper_types.active', $type->id), ['is_active' => 0])->assertOk();
        $this->assertFalse($type->fresh()->is_active);

        $this->get(route('admin.paper_sizes.index'))->assertOk();
        $this->postJson(route('admin.paper_sizes.store'), ['name' => 'A1', 'width_mm' => 594, 'height_mm' => 841, 'is_active' => 1])->assertOk();
        $this->postJson(route('admin.paper_sizes.store'), ['name' => 'Custom', 'width_mm' => '', 'height_mm' => '', 'is_active' => 1])->assertOk();
        $size = PaperSize::where('name', 'A1')->firstOrFail();
        $this->getJson(route('admin.paper_sizes.data'))->assertOk()->assertJsonPath('data.0.dimensions', '594 × 841 mm');
        $this->assertNull(PaperSize::where('name', 'Custom')->value('width_mm'));
        $this->get(route('admin.paper_sizes.edit', $size->id), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('594');

        // unused: deleted (soft)
        $this->deleteJson(route('admin.paper_types.destroy', $type->id))->assertOk()->assertJsonPath('row', null);
        $this->assertSoftDeleted('paper_types', ['id' => $type->id]);
        $this->deleteJson(route('admin.paper_sizes.destroy', $size->id))->assertOk();
        $this->assertSoftDeleted('paper_sizes', ['id' => $size->id]);
    }

    public function test_price_matrix_save_where_empty_means_not_available(): void
    {
        $plain = PaperType::create(['name' => 'Plain', 'sort_order' => 10]);
        $glossy = PaperType::create(['name' => 'Glossy', 'sort_order' => 20, 'is_active' => false]);
        $a1 = PaperSize::create(['name' => 'A1', 'sort_order' => 10]);
        $a0 = PaperSize::create(['name' => 'A0', 'sort_order' => 5]);
        $deleted = PaperSize::create(['name' => 'A9', 'sort_order' => 1]);
        $deleted->delete();

        $this->actingAs($this->super);
        $this->get(route('admin.paper_prices.edit'))->assertOk()
            ->assertSeeInOrder(['A0', 'A1'])->assertSeeInOrder(['Plain', 'Glossy'])->assertDontSee('A9')
            ->assertSee('name="prices[' . $plain->id . '][' . $a1->id . '][bw]"', false)
            ->assertSee('name="prices[' . $glossy->id . '][' . $a0->id . '][color]"', false);

        $this->putJson(route('admin.paper_prices.update'), ['prices' => [
            $plain->id => [
                $a1->id => ['bw' => '12.5', 'color' => ''],   // color not available
                $a0->id => ['bw' => '', 'color' => ''],        // nothing available: no row
                $deleted->id => ['bw' => '7'],                 // deleted size: ignored
            ],
            $glossy->id => [
                $a0->id => ['bw' => '30', 'color' => '45'],
            ],
            999 => [$a1->id => ['bw' => '1']],                  // unknown type: ignored
        ]])->assertOk()->assertJsonPath('message', __('messages.paper_prices.saved'));

        $this->assertSame(2, PaperPrice::count());
        $cell = PaperPrice::where('paper_type_id', $plain->id)->where('paper_size_id', $a1->id)->first();
        $this->assertSame('12.50', $cell->price_bw);
        $this->assertNull($cell->price_color);
        $this->assertNull(PaperPrice::where('paper_type_id', $plain->id)->where('paper_size_id', $a0->id)->first());
        $this->assertSame('45.00', PaperPrice::where('paper_type_id', $glossy->id)->where('paper_size_id', $a0->id)->value('price_color'));

        // the page shows the saved prices
        $this->get(route('admin.paper_prices.edit'))->assertSee('value="12.50"', false)->assertSee('value="45.00"', false);

        // emptying a cell removes its row; a pair missing from the submit is emptied too
        $this->putJson(route('admin.paper_prices.update'), ['prices' => [$plain->id => [$a1->id => ['bw' => '', 'color' => '']]]])->assertOk();
        $this->assertSame(0, PaperPrice::count());

        // validation: names the cell
        $this->putJson(route('admin.paper_prices.update'), ['prices' => [$plain->id => [$a1->id => ['bw' => '-1', 'color' => 'abc']]]])
            ->assertStatus(422)->assertJsonValidationErrors(["prices.{$plain->id}.{$a1->id}.bw", "prices.{$plain->id}.{$a1->id}.color"])
            ->assertJsonFragment(['message' => __('validation.min.numeric', ['attribute' => 'Plain A1 (' . __('messages.paper_prices.bw') . ')', 'min' => 0]) . ' (and 1 more error)']);
    }

    public function test_a_type_or_size_used_in_prices_can_not_be_deleted(): void
    {
        $type = PaperType::create(['name' => 'Plain']);
        $size = PaperSize::create(['name' => 'A1']);
        PaperPrice::create(['paper_type_id' => $type->id, 'paper_size_id' => $size->id, 'price_bw' => 10]);

        $this->actingAs($this->super);
        $this->deleteJson(route('admin.paper_types.destroy', $type->id))->assertStatus(422)->assertJsonPath('message', __('messages.paper_types.in_use'));
        $this->deleteJson(route('admin.paper_sizes.destroy', $size->id))->assertStatus(422)->assertJsonPath('message', __('messages.paper_sizes.in_use'));
        $this->assertNotNull(PaperType::find($type->id));
        $this->assertNotNull(PaperSize::find($size->id));
    }

    public function test_permission(): void
    {
        $this->makeRole('Supervisor', ['orders']);
        $this->makeRole('Pricing', ['pricing']);

        $without = $this->makeAdmin('Supervisor');
        foreach (['admin.paper_types.index', 'admin.paper_sizes.index', 'admin.paper_prices.edit'] as $name) {
            $this->actingAs($without)->get(route($name))->assertForbidden();
        }
        $this->actingAs($without)->putJson(route('admin.paper_prices.update'), ['prices' => []])->assertForbidden();
        $this->actingAs($without)->get(route('admin.dashboard'))->assertDontSee(route('admin.paper_prices.edit'));

        $with = $this->makeAdmin('Pricing');
        $this->actingAs($with)->get(route('admin.dashboard'))->assertOk()
            ->assertSee(__('messages.ui.menu.pricing_settings'))
            ->assertSee(route('admin.paper_types.index'))->assertSee(route('admin.paper_sizes.index'))
            ->assertSee(route('admin.paper_prices.edit'))->assertSee(route('admin.extras.index'))
            ->assertDontSee(route('admin.zones.index'))->assertDontSee(route('admin.settings.edit'))->assertDontSee(route('admin.pickup_points.index'));
        $this->actingAs($with)->get(route('admin.paper_prices.edit'))->assertOk();
        $this->actingAs($with)->putJson(route('admin.paper_prices.update'), ['prices' => []])->assertOk();
    }
}
