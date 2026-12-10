<?php

namespace Tests\Concerns;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\ExtraModule\app\Models\Extra;
use Modules\ExtraModule\app\Services\ExtraService;
use Modules\OrderModule\app\Models\Order;
use Modules\PaperModule\app\Models\PaperSize;
use Modules\PaperModule\app\Models\PaperType;
use Modules\PaperModule\app\Services\PaperPriceService;
use Modules\PaperModule\app\Services\PaperSizeService;
use Modules\PaperModule\app\Services\PaperTypeService;
use Modules\PickupPointModule\app\Models\PickupPoint;
use Modules\SettingModule\app\Services\SettingService;
use Modules\StudentModule\app\Models\Student;
use Modules\UserModule\app\Models\User;
use Modules\ZoneModule\app\Models\Zone;

// orders placed through the real student routes: prices, extras, a college, a zone and a student (with CreatesAccounts + MakesPdfs)
trait PlacesOrders
{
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
}
