<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\CouponModule\app\Models\CouponUsage;
use Modules\CouponModule\app\Services\CouponService;
use Modules\ExtraModule\app\Models\Extra;
use Modules\ExtraModule\app\Services\ExtraService;
use Modules\OrderModule\app\Models\Order;
use Modules\OrderModule\app\Models\OrderStatus;
use Modules\OrderModule\app\Models\OrderUpload;
use Modules\OrderModule\app\Services\PdfPageCounter;
use Modules\PaperModule\app\Models\PaperSize;
use Modules\PaperModule\app\Models\PaperType;
use Modules\PaperModule\app\Services\PaperPriceService;
use Modules\PaperModule\app\Services\PaperSizeService;
use Modules\PaperModule\app\Services\PaperTypeService;
use Modules\PickupPointModule\app\Models\PickupPoint;
use Modules\ReferralModule\app\Models\ReferralReward;
use Modules\SettingModule\app\Services\SettingService;
use Modules\StudentModule\app\Models\Student;
use Modules\UserModule\app\Models\User;
use Modules\ZoneModule\app\Models\Zone;
use Tests\Concerns\CreatesAccounts;
use Tests\Concerns\MakesPdfs;
use Tests\TestCase;

class OrdersTest extends TestCase
{
    use CreatesAccounts, MakesPdfs, RefreshDatabase;

    private PaperType $plain;

    private PaperSize $a1;

    private PickupPoint $college;

    private Zone $zone;

    private Extra $mounting;   // file extra: 5 / board, delivery fee 7

    private Extra $folder;     // order extra: 12 once, delivery fee 3

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->plain = app(PaperTypeService::class)->create(['name' => 'Plain', 'is_active' => true]);
        $this->a1 = app(PaperSizeService::class)->create(['name' => 'A1', 'width_mm' => 594, 'height_mm' => 841, 'is_active' => true]);
        $this->setPrices(10, 15);
        $this->mounting = app(ExtraService::class)->create(['name' => 'Foam board', 'applies_to' => 'file', 'price' => 5, 'delivery_fee' => 7]);
        $this->folder = app(ExtraService::class)->create(['name' => 'Folder', 'applies_to' => 'order', 'price' => 12, 'delivery_fee' => 3]);
        $this->college = $this->makeCollege(['name' => 'Alex Engineering', 'delivery_fee' => 20]);
        $this->zone = $this->makeZone(['name' => 'Smouha'], 30);
        $this->user = $this->makeStudent(['pickup_point_id' => $this->college->id]);
    }

    /* ---------------- helpers ---------------- */

    private function setPrices(?float $bw, ?float $color): void
    {
        app(PaperPriceService::class)->saveMatrix([$this->plain->id => [$this->a1->id => ['bw' => $bw, 'color' => $color]]]);
    }

    private function student(?User $user = null): Student
    {
        return ($user ?? $this->user)->userable->fresh();
    }

    // uploads a generated PDF through the route; returns the JSON
    private function uploadPdf(int $pages, ?User $user = null, ?int $browserPages = null): array
    {
        $file = UploadedFile::fake()->createWithContent('plan.pdf', $this->pdfContent($pages));

        return $this->actingAs($user ?? $this->user)
            ->postJson(route('account.orders.uploads.store'), array_filter(['file' => $file, 'pages' => $browserPages]))
            ->assertOk()->json();
    }

    // the New order form data for these uploads (B&W, 1 copy, pickup at the college, tomorrow 12:00, cash)
    private function orderData(array $uuids, array $data = [], array $file = []): array
    {
        $files = [];
        foreach (array_values($uuids) as $i => $uuid) {
            $files[(string) ($i + 1)] = $file + ['uuid' => $uuid, 'paper_type_id' => $this->plain->id, 'paper_size_id' => $this->a1->id,
                'color_mode' => 'bw', 'copies' => 1];
        }

        return $data + [
            'files' => $files,
            'destination_type' => 'pickup_point',
            'pickup_point_id' => $this->college->id,
            'delivery_date' => now()->addDay()->format('Y-m-d'),
            'delivery_time' => '12:00',
            'recipient_name' => 'Sara Adel',
            'recipient_phone' => '010 1234 5678',
            'payment_method' => 'cash',
        ];
    }

    private function place(array $data, ?User $user = null)
    {
        return $this->actingAs($user ?? $this->user)->postJson(route('account.orders.store'), $data);
    }

    private function placeOk(array $data, ?User $user = null): Order
    {
        $this->place($data, $user)->assertOk()->assertJsonStructure(['message', 'redirect']);

        return Order::latest('id')->firstOrFail();
    }

    private function enableReferrals(): void
    {
        app(SettingService::class)->set(['referrals_enabled' => true, 'referee_discount_type' => 'percent', 'referee_discount_value' => 10,
            'referee_discount_max' => null, 'referrer_reward_type' => 'percent', 'referrer_reward_value' => 5, 'referrer_min_order_amount' => null]);
    }

    // a student signed up with another student's code
    private function referee(): User
    {
        $referrer = $this->makeStudent(['name' => 'Omar Hassan'])->userable;

        return $this->makeStudent(['name' => 'Sara Adel', 'referral_code' => $referrer->referral_code, 'pickup_point_id' => $this->college->id]);
    }

    /* ---------------- uploads ---------------- */

    public function test_upload_counts_pdf_pages_and_images_count_one(): void
    {
        $pdf = $this->uploadPdf(4);
        $this->assertSame(4, $pdf['pages']);
        $this->assertTrue($pdf['pages_verified']);

        $image = $this->actingAs($this->user)->postJson(route('account.orders.uploads.store'), ['file' => UploadedFile::fake()->image('board.png', 40, 40)])
            ->assertOk()->json();
        $this->assertSame(1, $image['pages']);
        $this->assertTrue($image['pages_verified']);

        $upload = OrderUpload::where('uuid', $pdf['uuid'])->firstOrFail();
        $this->assertSame($this->student()->id, $upload->student_id);
        $this->assertStringStartsWith('order_uploads/' . $upload->student_id . '/', $upload->path);
        Storage::disk('local')->assertExists($upload->path);
    }

    public function test_upload_refuses_other_types_and_files_over_the_size_setting(): void
    {
        $this->actingAs($this->user)->postJson(route('account.orders.uploads.store'), ['file' => UploadedFile::fake()->createWithContent('notes.txt', 'hello')])
            ->assertStatus(422)->assertJsonValidationErrors('file');

        app(SettingService::class)->set(['max_file_size_mb' => 1]);
        $big = UploadedFile::fake()->createWithContent('big.pdf', $this->pdfContent(1))->size(2048);
        $this->actingAs($this->user)->postJson(route('account.orders.uploads.store'), ['file' => $big])
            ->assertStatus(422)->assertJsonValidationErrors(['file' => __('messages.orders.upload.size', ['max' => 1])]);
        $this->assertSame(0, OrderUpload::count());
    }

    public function test_only_own_uploads_can_be_removed_or_ordered(): void
    {
        $mine = $this->uploadPdf(2);
        $other = $this->makeStudent();

        $this->actingAs($other)->deleteJson(route('account.orders.uploads.destroy', $mine['uuid']))->assertNotFound();
        $this->place($this->orderData([$mine['uuid']]), $other)->assertStatus(422)->assertJsonValidationErrors('files.1.uuid');
        $this->assertSame(0, Order::count());

        $this->actingAs($this->user)->deleteJson(route('account.orders.uploads.destroy', $mine['uuid']))->assertOk();
        $this->assertSame(0, OrderUpload::count());
    }

    public function test_password_pdfs_and_broken_pdfs_are_refused_owner_only_pdfs_are_accepted(): void
    {
        $locked = UploadedFile::fake()->createWithContent('locked.pdf', $this->pdfContent(3, encrypted: 'user'));
        $this->actingAs($this->user)->postJson(route('account.orders.uploads.store'), ['file' => $locked, 'pages' => 3])
            ->assertStatus(422)->assertJsonValidationErrors(['file' => __('messages.orders.upload.encrypted')]);

        // an owner (permissions) password only: opens without a password, counted on the server
        $ownerOnly = UploadedFile::fake()->createWithContent('protected.pdf', $this->pdfContent(4, encrypted: 'owner'));
        $this->actingAs($this->user)->postJson(route('account.orders.uploads.store'), ['file' => $ownerOnly, 'pages' => 99])
            ->assertOk()->assertJson(['pages' => 4, 'pages_verified' => true]);
        OrderUpload::query()->delete();

        $broken = $this->pdfFile('not a pdf at all');
        $result = app(PdfPageCounter::class)->count($broken);
        $this->assertSame('broken', $result->error);
        $this->assertSame(0, OrderUpload::count());
    }

    /* ---------------- page counters ---------------- */

    public function test_pdfinfo_is_used_when_it_can_run(): void
    {
        $script = sys_get_temp_dir() . '/lo7a-fake-pdfinfo-' . uniqid();
        file_put_contents($script, "#!/bin/sh\necho 'Producer:       test'\necho 'Pages:          9'\n");
        chmod($script, 0755);
        config(['ordermodule.pdf.pdfinfo_path' => $script]);

        $result = app(PdfPageCounter::class)->count($this->pdfFile($this->pdfContent(2)));
        @unlink($script);

        $this->assertSame(9, $result->pages);   // the fake binary's answer, so pdfinfo ran first
        $this->assertSame('pdfinfo', $result->method);
        $this->assertTrue($result->verified);
    }

    public function test_light_parser_reads_xref_tables_and_xref_streams(): void
    {
        config(['ordermodule.pdf.counters' => ['parser']]);
        $counter = app(PdfPageCounter::class);

        $classic = $counter->count($this->pdfFile($this->pdfContent(5)));
        $this->assertSame([5, 'parser'], [$classic->pages, $classic->method]);

        $stream = $counter->count($this->pdfFile($this->pdfContent(7, xrefStream: true)));
        $this->assertSame([7, 'parser'], [$stream->pages, $stream->method]);

        $this->assertSame('encrypted', $counter->count($this->pdfFile($this->pdfContent(2, encrypted: 'user')))->error);
        $this->assertSame('encrypted', $counter->count($this->pdfFile($this->pdfContent(2, xrefStream: true, encrypted: 'user-aes256')))->error);

        // owner password only: counted, also when the page tree is inside an encrypted object stream (RC4 / AES-128 / AES-256)
        $this->assertSame(4, $counter->count($this->pdfFile($this->pdfContent(4, encrypted: 'owner')))->pages);
        $this->assertSame(5, $counter->count($this->pdfFile($this->pdfContent(5, xrefStream: true, encrypted: 'owner')))->pages);
        $this->assertSame(6, $counter->count($this->pdfFile($this->pdfContent(6, xrefStream: true, encrypted: 'owner-aes128')))->pages);
        $this->assertSame(3, $counter->count($this->pdfFile($this->pdfContent(3, xrefStream: true, encrypted: 'owner-aes256')))->pages);
        $this->assertSame(2, $counter->count($this->pdfFile($this->pdfContent(2, encrypted: 'owner-aes256')))->pages);
    }

    public function test_pdfinfo_refuses_only_files_that_need_a_password(): void
    {
        $script = sys_get_temp_dir() . '/lo7a-fake-pdfinfo-' . uniqid();
        config(['ordermodule.pdf.pdfinfo_path' => $script]);
        $counter = app(PdfPageCounter::class);

        file_put_contents($script, "#!/bin/sh\necho 'Encrypted:      yes (print:yes copy:no change:no addNotes:no algorithm:AES-256)'\necho 'Pages:          8'\n");
        chmod($script, 0755);
        $result = $counter->count($this->pdfFile($this->pdfContent(2)));
        $this->assertSame([8, 'pdfinfo'], [$result->pages, $result->method]);

        file_put_contents($script, "#!/bin/sh\necho 'Command Line Error: Incorrect password' >&2\nexit 1\n");
        $this->assertSame('encrypted', $counter->count($this->pdfFile($this->pdfContent(2)))->error);
        @unlink($script);
    }

    public function test_library_counts_when_it_is_the_only_counter(): void
    {
        config(['ordermodule.pdf.counters' => ['library']]);
        $counter = app(PdfPageCounter::class);

        $this->assertSame([6, 'library'], [$counter->count($this->pdfFile($this->pdfContent(6)))->pages, $counter->count($this->pdfFile($this->pdfContent(6)))->method]);
        $this->assertSame(3, $counter->count($this->pdfFile($this->pdfContent(3, xrefStream: true)))->pages);
        $this->assertSame('encrypted', $counter->count($this->pdfFile($this->pdfContent(2, encrypted: 'user')))->error);
        $this->assertSame(4, $counter->count($this->pdfFile($this->pdfContent(4, encrypted: 'owner')))->pages);

        config(['ordermodule.pdf.library_max_mb' => 0]);   // over the size limit: skipped
        $this->assertNull($counter->count($this->pdfFile($this->pdfContent(6)))->pages);
    }

    public function test_unreadable_pdf_uses_the_browser_count_and_needs_page_review(): void
    {
        // a PDF header but no readable structure: every counter fails
        $content = "%PDF-1.4\n" . str_repeat('garbage ', 50);
        $file = fn () => UploadedFile::fake()->createWithContent('scan.pdf', $content);

        $this->actingAs($this->user)->postJson(route('account.orders.uploads.store'), ['file' => $file()])
            ->assertStatus(422)->assertJsonValidationErrors(['file' => __('messages.orders.upload.pages_unknown')]);

        $upload = $this->actingAs($this->user)->postJson(route('account.orders.uploads.store'), ['file' => $file(), 'pages' => 3])->assertOk()->json();
        $this->assertSame(3, $upload['pages']);
        $this->assertFalse($upload['pages_verified']);

        $verified = $this->uploadPdf(2);
        $order = $this->placeOk($this->orderData([$upload['uuid'], $verified['uuid']]));
        $this->assertTrue($order->needs_page_review);
        $this->assertSame([false, true], $order->files->pluck('pages_verified')->all());
        $this->assertSame(50.0, (float) $order->print_subtotal);   // (3 + 2) pages x 10
    }

    /* ---------------- cleanup ---------------- */

    public function test_cleanup_deletes_only_old_unused_uploads(): void
    {
        $old = $this->uploadPdf(1);
        $used = $this->uploadPdf(1);
        $this->placeOk($this->orderData([$used['uuid']]));
        $oldPath = OrderUpload::where('uuid', $old['uuid'])->value('path');

        $this->travel(25)->hours();
        $recent = $this->uploadPdf(1);

        $this->artisan('orders:clean-uploads')->assertSuccessful();

        $this->assertNull(OrderUpload::where('uuid', $old['uuid'])->first());
        Storage::disk('local')->assertMissing($oldPath);
        $this->assertNotNull(OrderUpload::where('uuid', $used['uuid'])->first());
        $this->assertNotNull(OrderUpload::where('uuid', $recent['uuid'])->first());
    }

    /* ---------------- pricing ---------------- */

    public function test_pricing_by_pages_and_copies_and_quote_equals_the_stored_order(): void
    {
        $upload = $this->uploadPdf(3);
        $data = $this->orderData([$upload['uuid']], ['order_extras' => [$this->folder->id]], ['copies' => 2, 'extras' => [$this->mounting->id]]);

        $quote = $this->actingAs($this->user)->postJson(route('account.orders.quote'), $data)->assertOk()->json();
        // print 10 x 3 pages x 2 copies = 60; file extra 5 x 6 boards = 30; order extra 12; delivery 20 + 7 + 3
        $this->assertEquals(6, $quote['boards']);
        $this->assertEquals(60, $quote['print_subtotal']);
        $this->assertEquals(42, $quote['extras_subtotal']);
        $this->assertEquals(102, $quote['base_amount']);
        $this->assertEquals(20, $quote['destination_fee']);
        $this->assertEquals(10, $quote['extras_delivery_fee']);
        $this->assertEquals(132, $quote['total']);
        $this->assertArrayNotHasKey('upload', $quote['lines']['1']);

        $order = $this->placeOk($data);
        foreach (['print_subtotal', 'extras_subtotal', 'base_amount', 'discount_amount', 'destination_fee', 'extras_delivery_fee', 'delivery_total', 'total'] as $key) {
            $this->assertEquals($quote[$key], (float) $order->$key, $key);
        }
        $this->assertSame('LO-' . (1000 + $order->id), $order->code);
        $file = $order->files->first();
        $this->assertSame([3, 2, 'Plain', 'A1', 'bw'], [$file->pages, $file->copies, $file->paper_type_name, $file->paper_size_name, $file->color_mode]);
        $this->assertEquals([10, 60, 30, 90], [(float) $file->unit_price, (float) $file->print_total, (float) $file->extras_total, (float) $file->line_total]);
        $this->assertSame(6, $file->extras->first()->quantity);
        $this->assertSame(1, $order->orderExtras->first()->quantity);
        $this->assertSame([null, 'files_received'], [$order->statusLogs->first()->fromStatus?->key, $order->statusLogs->first()->toStatus->key]);
        $this->assertSame('01012345678', $order->recipient_phone);
        $this->assertSame('Alex Engineering', $order->pickup_point_name);

        // the file moved to the order's private folder
        Storage::disk('local')->assertExists($file->path);
        $this->assertStringStartsWith('orders/' . $order->id . '/', $file->path);
        $this->assertSame($order->id, OrderUpload::where('uuid', $upload['uuid'])->value('order_id'));
    }

    public function test_unavailable_options_are_refused(): void
    {
        $this->setPrices(10, null);   // no color for Plain A1
        $upload = $this->uploadPdf(1);
        $this->place($this->orderData([$upload['uuid']], [], ['color_mode' => 'color']))
            ->assertStatus(422)->assertJsonValidationErrors('files.1.paper_size_id');

        $this->plain->update(['is_active' => false]);
        $this->place($this->orderData([$upload['uuid']]))->assertStatus(422)->assertJsonValidationErrors('files.1.paper_size_id');

        $this->plain->update(['is_active' => true]);
        $this->mounting->update(['is_active' => false]);
        $this->place($this->orderData([$upload['uuid']], [], ['extras' => [$this->mounting->id]]))
            ->assertStatus(422)->assertJsonValidationErrors('files.1.extras');

        $this->place($this->orderData([$upload['uuid']], ['order_extras' => [$this->mounting->id]]))   // a file extra as order extra
            ->assertStatus(422)->assertJsonValidationErrors('order_extras');
        $this->assertSame(0, Order::count());
        $this->assertNull(OrderUpload::where('uuid', $upload['uuid'])->value('order_id'));
    }

    public function test_delivery_time_respects_the_lead_hours(): void
    {
        app(SettingService::class)->set(['min_lead_hours' => 3]);
        $this->travelTo(now()->setTime(9, 0));
        $upload = $this->uploadPdf(1);

        $this->place($this->orderData([$upload['uuid']], ['delivery_date' => now()->format('Y-m-d'), 'delivery_time' => '11:00']))
            ->assertStatus(422)->assertJsonValidationErrors('delivery_date');
        $this->place($this->orderData([$upload['uuid']], ['delivery_date' => now()->subDay()->format('Y-m-d')]))
            ->assertStatus(422)->assertJsonValidationErrors('delivery_date');

        $order = $this->placeOk($this->orderData([$upload['uuid']], ['delivery_date' => now()->format('Y-m-d'), 'delivery_time' => '12:30']));
        $this->assertSame(now()->format('Y-m-d') . ' 12:30', $order->delivery_at->format('Y-m-d H:i'));
    }

    public function test_delivery_fee_is_the_destination_plus_each_extra_once(): void
    {
        $first = $this->uploadPdf(1);
        $second = $this->uploadPdf(2);
        $data = $this->orderData([$first['uuid'], $second['uuid']], [
            'destination_type' => 'address',
            'address' => ['zone_id' => $this->zone->id, 'street' => '12 Fawzy Moaz', 'building' => '4', 'floor' => '2', 'apartment' => '7', 'label' => 'Home'],
        ], ['extras' => [$this->mounting->id]]);

        $order = $this->placeOk($data);
        $this->assertEquals(30, (float) $order->destination_fee);       // the zone
        $this->assertEquals(7, (float) $order->extras_delivery_fee);    // the same extra on two files: once
        $this->assertEquals(37, (float) $order->delivery_total);
        $this->assertSame(['address', 'Smouha', '12 Fawzy Moaz', 'Home', null], [$order->destination_type, $order->zone_name, $order->street, $order->label, $order->pickup_point_id]);
        $this->assertEquals(30 + 15 + 37, (float) $order->total);       // print 30 + extras 5 x 3 boards + delivery
    }

    /* ---------------- discounts ---------------- */

    public function test_coupon_replaces_the_referral_discount_and_is_redeemed(): void
    {
        $this->enableReferrals();
        $user = $this->referee();
        $coupon = app(CouponService::class)->create(['code' => 'SAVE20', 'type' => 'percent', 'value' => 20, 'is_active' => true]);
        $upload = $this->uploadPdf(10, $user);   // print 100

        $data = $this->orderData([$upload['uuid']]);
        $withoutCoupon = $this->actingAs($user)->postJson(route('account.orders.quote'), $data)->json();
        $this->assertSame('referral', $withoutCoupon['discount_source']);
        $this->assertEquals(10, $withoutCoupon['discount_amount']);

        $data['coupon_code'] = 'save20';
        $withCoupon = $this->actingAs($user)->postJson(route('account.orders.quote'), $data)->json();
        $this->assertSame('coupon', $withCoupon['discount_source']);
        $this->assertEquals(20, $withCoupon['discount_amount']);
        $this->assertTrue($withCoupon['coupon']['applied']);
        $this->assertContains(__('messages.coupons.referral_removed'), $withCoupon['messages']);

        $order = $this->placeOk($data, $user);
        $this->assertSame(['coupon', 'SAVE20', $coupon->id], [$order->discount_source, $order->coupon_code, $order->coupon_id]);
        $this->assertEquals(100 - 20 + 20, (float) $order->total);
        $usage = CouponUsage::where('order_id', $order->id)->firstOrFail();
        $this->assertEquals([100, 20], [(float) $usage->base_amount, (float) $usage->discount]);

        // an invalid coupon is reported, not applied, and refused when placing
        $next = $this->uploadPdf(1, $user);
        $bad = $this->orderData([$next['uuid']], ['coupon_code' => 'NOPE']);
        $quote = $this->actingAs($user)->postJson(route('account.orders.quote'), $bad)->json();
        $this->assertSame(__('messages.coupons.errors.not_found'), $quote['coupon']['error']);
        $this->place($bad, $user)->assertStatus(422)->assertJsonValidationErrors('coupon_code');
    }

    public function test_referral_discount_on_the_first_order_registers_it(): void
    {
        $this->enableReferrals();
        $user = $this->referee();
        $upload = $this->uploadPdf(10, $user);

        $order = $this->placeOk($this->orderData([$upload['uuid']]), $user);
        $this->assertSame('referral', $order->discount_source);
        $this->assertEquals(10, (float) $order->discount_amount);
        $this->assertSame($order->id, $this->student($user)->first_order_id);
        $reward = ReferralReward::where('order_id', $order->id)->firstOrFail();
        $this->assertSame([ReferralReward::STATUS_PENDING, 5.0], [$reward->status, (float) $reward->amount]);

        // the second order: no referral discount any more
        $next = $this->uploadPdf(10, $user);
        $second = $this->placeOk($this->orderData([$next['uuid']]), $user);
        $this->assertNull($second->discount_source);
        $this->assertSame($order->id, $this->student($user)->first_order_id);

        // a student without a referrer: his first order is registered too
        $plain = $this->placeOk($this->orderData([$this->uploadPdf(1)['uuid']]));
        $this->assertSame($plain->id, $this->student()->first_order_id);
    }

    /* ---------------- cancel ---------------- */

    public function test_student_cancel_frees_the_coupon_and_resets_the_first_order(): void
    {
        $this->enableReferrals();
        $user = $this->referee();
        app(CouponService::class)->create(['code' => 'ONCE', 'type' => 'fixed', 'value' => 15, 'is_active' => true, 'per_student_limit' => 1]);
        $order = $this->placeOk($this->orderData([$this->uploadPdf(5, $user)['uuid']], ['coupon_code' => 'ONCE']), $user);
        $this->assertSame($order->id, $this->student($user)->first_order_id);

        $this->actingAs($user)->post(route('account.orders.cancel', $order->id))->assertRedirect(route('account.orders.show', $order->id));

        $order->refresh();
        $this->assertSame(OrderStatus::CANCELLED, $order->status);
        $this->assertSame($user->id, $order->cancelled_by);
        $this->assertSame(['files_received', 'cancelled'], $order->statusLogs->map(fn ($log) => $log->toStatus->key)->all());
        $this->assertSame('files_received', $order->statusLogs->last()->fromStatus->key);
        $this->assertSame(0, CouponUsage::count());
        $this->assertNull($this->student($user)->first_order_id);

        // the coupon can be used again (the use was freed)
        $again = $this->placeOk($this->orderData([$this->uploadPdf(5, $user)['uuid']], ['coupon_code' => 'ONCE']), $user);
        $this->assertSame('coupon', $again->discount_source);
    }

    public function test_cancel_only_while_files_received(): void
    {
        $order = $this->placeOk($this->orderData([$this->uploadPdf(1)['uuid']]));
        $order->update(['order_status_id' => OrderStatus::where('key', OrderStatus::PRINTING)->value('id')]);

        $this->actingAs($this->user)->post(route('account.orders.cancel', $order->id))->assertSessionHasErrors('order');
        $this->assertSame(OrderStatus::PRINTING, $order->fresh()->status);
        $this->actingAs($this->user)->get(route('account.orders.show', $order->id))->assertOk()->assertDontSee(__('messages.orders.cancel_confirm'));
    }

    public function test_another_student_cannot_see_or_cancel_an_order(): void
    {
        $order = $this->placeOk($this->orderData([$this->uploadPdf(1)['uuid']]));
        $other = $this->makeStudent();

        $this->actingAs($other)->get(route('account.orders.show', $order->id))->assertNotFound();
        $this->actingAs($other)->post(route('account.orders.cancel', $order->id))->assertNotFound();
        $this->actingAs($other)->get(route('account.orders.index'))->assertOk()->assertDontSee($order->code);
        $this->assertSame(OrderStatus::FILES_RECEIVED, $order->fresh()->status);
    }

    /* ---------------- statuses ---------------- */

    public function test_statuses_are_seeded_with_colors_steps_and_final_flags(): void
    {
        $statuses = OrderStatus::orderBy('sort_order')->get()->keyBy('key');
        $this->assertSame(OrderStatus::KEYS, $statuses->keys()->all());
        $this->assertSame([1, 2, 3, 4, null, null], $statuses->pluck('student_step')->values()->all());
        $this->assertSame(['delivered', 'not_collected', 'cancelled'], $statuses->where('is_final', true)->keys()->values()->all());
        $this->assertSame('#c2410c', $statuses['printing']->color);
        $this->assertSame(6, $statuses->pluck('color')->unique()->count());

        // seeding again adds nothing and keeps a changed color
        $statuses['printing']->update(['color' => '#000000']);
        (new \Modules\OrderModule\database\Seeders\OrderStatusesSeeder)->run();
        $this->assertSame(6, OrderStatus::count());
        $this->assertSame('#000000', $statuses['printing']->fresh()->color);

        $order = $this->placeOk($this->orderData([$this->uploadPdf(1)['uuid']]));
        $this->assertSame(1, Order::withStatus(OrderStatus::FILES_RECEIVED)->count());
        $this->assertSame(0, Order::withStatus(OrderStatus::PRINTING, OrderStatus::DELIVERED)->count());
        $this->assertSame($statuses['files_received']->id, $order->order_status_id);
    }

    public function test_tracker_and_badges_use_the_status_color(): void
    {
        $order = $this->placeOk($this->orderData([$this->uploadPdf(1)['uuid']]));
        $setStatus = fn (string $key) => $order->update(['order_status_id' => OrderStatus::where('key', $key)->value('id')]);

        $setStatus(OrderStatus::OUT_FOR_DELIVERY);
        $this->actingAs($this->user)->get(route('account.orders.show', $order->id))->assertOk()
            ->assertSee('--status-color: #7c3aed', false)->assertSee('order-tracker', false)
            ->assertSee(__('messages.order_statuses.out_for_delivery'))->assertSee('aria-current="step"', false);
        $this->actingAs($this->user)->get(route('account.orders.index'))->assertOk()->assertSee('--status-color: #7c3aed', false);

        $setStatus(OrderStatus::NOT_COLLECTED);
        $this->actingAs($this->user)->get(route('account.orders.show', $order->id))->assertOk()
            ->assertSee('--status-color: #d97706', false)->assertSee(__('messages.orders.status_messages.not_collected'))
            ->assertDontSee('class="order-tracker"', false);

        // a broken color in the table never reaches the style attribute
        OrderStatus::where('key', OrderStatus::NOT_COLLECTED)->update(['color' => 'red;x']);
        $this->actingAs($this->user)->get(route('account.orders.show', $order->id))->assertOk()
            ->assertDontSee('red;x', false)->assertSee('--status-color: #6b7280', false);
    }

    /* ---------------- file downloads ---------------- */

    public function test_student_downloads_only_own_order_files(): void
    {
        $order = $this->placeOk($this->orderData([$this->uploadPdf(2)['uuid']]));
        $file = $order->files()->first();
        $url = route('account.orders.files.download', [$order->id, $file->id]);

        \Illuminate\Support\Facades\Auth::logout();
        $this->get($url)->assertRedirect(route('login'));
        $response = $this->actingAs($this->user)->get($url)->assertOk()->assertDownload('plan.pdf');
        $this->assertSame(Storage::disk('local')->get($file->path), $response->streamedContent());
        $this->actingAs($this->user)->get(route('account.orders.show', $order->id))->assertSee($url, false);

        // another student, a file of another order, a missing file on disk: 404
        $this->actingAs($this->makeStudent())->get($url)->assertNotFound();
        $otherOrder = $this->placeOk($this->orderData([$this->uploadPdf(1)['uuid']]));
        $this->actingAs($this->user)->get(route('account.orders.files.download', [$otherOrder->id, $file->id]))->assertNotFound();
        Storage::disk('local')->delete($file->path);
        $this->actingAs($this->user)->get($url)->assertNotFound();
    }

    /* ---------------- snapshots + pages ---------------- */

    public function test_snapshots_are_not_changed_by_later_price_changes(): void
    {
        $order = $this->placeOk($this->orderData([$this->uploadPdf(2)['uuid']], ['order_extras' => [$this->folder->id]], ['extras' => [$this->mounting->id]]));
        $total = (float) $order->total;

        $this->setPrices(99, 99);
        $this->mounting->update(['price' => 50, 'delivery_fee' => 50]);
        $this->folder->update(['name' => 'Renamed', 'price' => 80]);
        $this->plain->update(['name' => 'Glossy']);
        $this->college->update(['delivery_fee' => 200, 'name' => 'Moved college']);

        $order = $order->fresh(['files.extras', 'orderExtras']);
        $this->assertEquals($total, (float) $order->total);
        $this->assertEquals(10, (float) $order->files->first()->unit_price);
        $this->assertSame('Plain', $order->files->first()->paper_type_name);
        $this->assertEquals(5, (float) $order->files->first()->extras->first()->price);
        $this->assertSame('Folder', $order->orderExtras->first()->name);
        $this->assertSame('Alex Engineering', $order->pickup_point_name);

        $this->actingAs($this->user)->get(route('account.orders.show', $order->id))->assertOk()
            ->assertSee('Plain')->assertSee('Folder')->assertSee(\Illuminate\Support\Str::money($total))->assertDontSee('Renamed');
    }

    public function test_student_pages_render(): void
    {
        $this->get(route('account.orders.create'))->assertRedirect(route('login'));

        $this->actingAs($this->user)->get(route('account.orders.index'))->assertOk()->assertSee(__('messages.orders.empty'));
        $this->actingAs($this->user)->get(route('account.orders.create'))->assertOk()
            ->assertSee('order-config', false)->assertSee('Alex Engineering')->assertSee(str_replace('/', '\\/', route('account.orders.quote')), false);

        $order = $this->placeOk($this->orderData([$this->uploadPdf(2)['uuid']], ['payment_method' => 'instapay', 'notes' => 'Ring twice']));
        $this->actingAs($this->user)->get(route('account.orders.index'))->assertOk()->assertSee($order->code)->assertDontSee('plan.pdf');   // no file names on the cards
        $this->actingAs($this->user)->get(route('account.orders.show', $order->id))->assertOk()
            ->assertSee($order->code)->assertSee(__('messages.order_statuses.files_received'))->assertSee('Ring twice')
            ->assertSee(__('messages.orders.cancel'));
        $this->actingAs($this->user)->get(route('account.orders.create'))->assertOk()->assertDontSee($order->code);   // no recent orders panel
    }

    /* ---------------- page polish (2026-12-15) ---------------- */

    public function test_slots_cover_the_whole_day_and_the_first_slot_is_the_nearest_allowed_half_hour(): void
    {
        app(SettingService::class)->set(['min_lead_hours' => 3]);
        $service = app(\Modules\OrderModule\app\Services\OrderService::class);
        $slots = $service->timeSlots();
        $this->assertCount(48, $slots);   // 24/7: every half hour
        $this->assertSame(['00:00', '23:30'], [$slots[0], end($slots)]);

        $this->travelTo(now()->setTime(10, 10));
        $this->assertSame(now()->format('Y-m-d') . ' 13:30', $service->firstSlot()->format('Y-m-d H:i'));   // 13:10 rounded up
        $this->travelTo(now()->setTime(1, 5));
        $this->assertSame(now()->format('Y-m-d') . ' 04:30', $service->firstSlot()->format('Y-m-d H:i'));   // at night too (was 9:00)
        $this->travelTo(now()->setTime(20, 45));
        $this->assertSame(now()->format('Y-m-d') . ' 23:45', now()->addHours(3)->format('Y-m-d H:i'));
        $this->assertSame(now()->addDay()->format('Y-m-d') . ' 00:00', $service->firstSlot()->format('Y-m-d H:i'));   // 23:45: next day 00:00

        // the New order page preselects it (time label "12:00 AM") and the date's hint is human
        $this->actingAs($this->user)->get(route('account.orders.create'))->assertOk()
            ->assertSee('value="' . now()->addDay()->format('Y-m-d') . '"', false)
            ->assertSee('<option value="00:00" selected', false)->assertSee('12:00 AM')
            ->assertSee(now()->addDay()->format('D, j M'));
    }

    public function test_quote_lists_the_extras_in_the_delivery_and_points_show_their_fee(): void
    {
        $upload = $this->uploadPdf(1);
        $quote = $this->actingAs($this->user)->postJson(route('account.orders.quote'),
            $this->orderData([$upload['uuid']], ['order_extras' => [$this->folder->id]], ['extras' => [$this->mounting->id]]))->assertOk()->json();
        $this->assertEquals(30, $quote['delivery_total']);
        $this->assertEquals([['name' => 'Foam board', 'fee' => 7], ['name' => 'Folder', 'fee' => 3]], $quote['delivery_extras']);

        $this->makeCollege(['name' => 'Fine Arts', 'delivery_fee' => 0]);
        $this->actingAs($this->user)->get(route('account.orders.create'))->assertOk()
            ->assertSee(\Illuminate\Support\Str::money(20))->assertSee(__('messages.orders.delivery.free'));
    }

    public function test_order_page_has_plurals_human_dates_one_delivery_line_and_payment_badge(): void
    {
        $order = $this->placeOk($this->orderData([$this->uploadPdf(1)['uuid']], [], ['extras' => [$this->mounting->id]]));
        $file = __('messages.orders.line_boards', ['pages' => '1 page', 'copies' => '1 copy', 'boards' => '1 board']);
        app(SettingService::class)->set(['whatsapp_number' => '01001234567']);

        $this->actingAs($this->user)->get(route('account.orders.show', $order->id))->assertOk()
            ->assertSee($file)->assertSee(__('messages.orders.specs.per_board', ['price' => \Illuminate\Support\Str::money(10)]))
            ->assertSee(\Illuminate\Support\Str::dateTime($order->delivery_at))
            ->assertSee(__('messages.orders.summary.delivery_includes', ['name' => 'Foam board', 'amount' => \Illuminate\Support\Str::money(7)]))
            ->assertSee(\Illuminate\Support\Str::money(27))   // 20 + 7 on one line
            ->assertSee('order-pay-status--pay_on_delivery', false)->assertSee(__('messages.orders.payment_statuses.pay_on_delivery'))
            ->assertDontSee('order-pay-status--unpaid', false)   // cash: "Pay on delivery", never "Unpaid"
            ->assertSee(__('messages.orders.show.pickup_point'))
            ->assertSee(rawurlencode(__('messages.orders.whatsapp_text', ['code' => $order->code])), false);
        $this->assertSame("Thu, 10 Dec 2026\u{00A0}· 1:30 PM", \Illuminate\Support\Str::dateTime('2026-12-10 13:30'));
    }

    public function test_my_orders_buttons_follow_the_status_and_the_navbar_marks_the_page(): void
    {
        $active = $this->placeOk($this->orderData([$this->uploadPdf(1)['uuid']]));
        $closed = $this->placeOk($this->orderData([$this->uploadPdf(1)['uuid']]));
        $closed->update(['order_status_id' => app(\Modules\OrderModule\app\Services\OrderStatusService::class)->idFor(\Modules\OrderModule\app\Models\OrderStatus::NOT_COLLECTED)]);
        app(SettingService::class)->set(['whatsapp_number' => '01001234567']);

        $html = $this->actingAs($this->user)->get(route('account.orders.index'))->assertOk()
            ->assertSee(__('messages.orders.contact_us'))->assertSee('order-card__state', false)->assertDontSee(__('messages.orders.start_first'))->getContent();
        $this->assertSame(1, substr_count($html, 'class="btn btn-primary">' . __('messages.orders.track')));
        $this->assertSame(1, substr_count($html, 'class="btn btn-outline-dark">' . __('messages.orders.view')));
        $this->assertMatchesRegularExpression('/nav-link active"[^>]*>.*' . preg_quote(__('messages.student_ui.my_orders'), '/') . '/', $html);

        $create = $this->actingAs($this->user)->get(route('account.orders.create'))->getContent();
        $this->assertStringContainsString('st-nav__new active', $create);
        $this->assertDoesNotMatchRegularExpression('/nav-link active/', $create);
    }

    public function test_discount_line_shows_its_source_on_the_quote_and_the_order_page(): void
    {
        app(CouponService::class)->create(['code' => 'SAVE20', 'type' => 'percent', 'value' => 20, 'is_active' => true]);
        $data = $this->orderData([$this->uploadPdf(10)['uuid']], ['coupon_code' => 'SAVE20', 'payment_method' => 'instapay']);
        app(SettingService::class)->set(['whatsapp_number' => '01001234567', 'instapay_number' => '01111111111']);

        $quote = $this->actingAs($this->user)->postJson(route('account.orders.quote'), $data)->json();
        $this->assertSame(['coupon', 'SAVE20'], [$quote['discount_source'], $quote['coupon']['code']]);   // what orders.js labels "Discount" + "Coupon SAVE20"
        $this->assertEquals(20, $quote['discount_amount']);
        $order = $this->placeOk($data);

        $this->actingAs($this->user)->get(route('account.orders.show', $order->id))->assertOk()
            ->assertSeeInOrder([__('messages.orders.summary.discount'), __('messages.orders.summary.discount_coupon', ['code' => 'SAVE20']), '− ' . \Illuminate\Support\Str::money(20)])
            ->assertSee('order-pay-status--unpaid', false)   // InstaPay: "Unpaid" amber
            ->assertSee(rawurlencode(__('messages.orders.show.pay_whatsapp_text', ['code' => $order->code, 'total' => \Illuminate\Support\Str::money($order->total)])), false);
        $order->update(['payment_status' => 'paid']);
        $this->actingAs($this->user)->get(route('account.orders.show', $order->id))->assertOk()
            ->assertSee('order-pay-status--paid', false)->assertDontSee('order-pay-status--unpaid', false);   // Paid green, any method

        // the referral discount is labelled "Friend's code"
        $this->enableReferrals();
        $user = $this->referee();
        $referral = $this->placeOk($this->orderData([$this->uploadPdf(10, $user)['uuid']]), $user);
        $this->assertSame('referral', $referral->discount_source);
        $this->actingAs($user)->get(route('account.orders.show', $referral->id))->assertOk()
            ->assertSeeInOrder([__('messages.orders.summary.discount'), e(__('messages.orders.summary.discount_referral'))], false);
    }

    public function test_payment_instructions_and_pay_now_only_while_the_order_can_be_paid(): void
    {
        app(SettingService::class)->set(['whatsapp_number' => '01001234567', 'instapay_number' => '01111111111', 'wallet_number' => '01222222222']);
        $statuses = app(\Modules\OrderModule\app\Services\OrderStatusService::class);
        $page = fn (Order $order) => $this->actingAs($this->user)->get(route('account.orders.show', $order->id))->assertOk();

        foreach (['instapay' => '01111111111', 'wallet' => '01222222222'] as $method => $number) {
            $order = $this->placeOk($this->orderData([$this->uploadPdf(1)['uuid']], ['payment_method' => $method]));
            // active and unpaid: amount, number, Copy, Send screenshot + "Pay now" in the summary card (to #payment)
            $page($order)->assertSee('data-pay-box', false)->assertSee('id="payment"', false)->assertSee($number)->assertSee(__('messages.orders.show.pay_whatsapp'))
                ->assertSee('data-pay-now', false)->assertSee(__('messages.orders.show.pay_now'));
            foreach ([\Modules\OrderModule\app\Models\OrderStatus::PRINTING, \Modules\OrderModule\app\Models\OrderStatus::OUT_FOR_DELIVERY] as $key) {
                $order->update(['order_status_id' => $statuses->idFor($key)]);
                $page($order->fresh())->assertSee('data-pay-box', false)->assertSee('data-pay-now', false);
            }

            // paid: neither
            $order->update(['payment_status' => 'paid']);
            $page($order->fresh())->assertDontSee('data-pay-box', false)->assertDontSee('data-pay-now', false);
            $order->update(['payment_status' => 'unpaid']);

            foreach ([\Modules\OrderModule\app\Models\OrderStatus::NOT_COLLECTED, \Modules\OrderModule\app\Models\OrderStatus::CANCELLED] as $key) {
                $order->update(['order_status_id' => $statuses->idFor($key)]);
                // closed: method + payment status only, the status message with its WhatsApp button
                $page($order->fresh())->assertDontSee('data-pay-box', false)->assertDontSee('data-pay-now', false)->assertDontSee($number)->assertDontSee(__('messages.orders.show.pay_whatsapp'))
                    ->assertSee(__('messages.orders.payment_methods.' . $method))->assertSee('order-pay-status--unpaid', false)
                    ->assertSee(__('messages.orders.status_messages.' . $key))
                    ->assertSee(rawurlencode(__('messages.orders.whatsapp_status_text.' . $key, ['code' => $order->code])), false);
            }
        }

        // a delivered order not paid yet keeps the instructions, without "Pay now" (final)
        $order->update(['order_status_id' => $statuses->idFor(\Modules\OrderModule\app\Models\OrderStatus::DELIVERED)]);
        $page($order->fresh())->assertSee('data-pay-box', false)->assertDontSee('data-pay-now', false);

        // cash: neither (badge "Pay on delivery")
        $cash = $this->placeOk($this->orderData([$this->uploadPdf(1)['uuid']], ['payment_method' => 'cash']));
        $page($cash)->assertDontSee('data-pay-box', false)->assertDontSee('data-pay-now', false)->assertSee('order-pay-status--pay_on_delivery', false);
    }
}
