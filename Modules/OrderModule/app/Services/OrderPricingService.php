<?php

namespace Modules\OrderModule\app\Services;

use Illuminate\Support\Collection;
use Modules\CouponModule\app\Services\CouponService;
use Modules\ExtraModule\app\Services\ExtraService;
use Modules\OrderModule\app\Models\Order;
use Modules\PaperModule\app\Services\PaperPriceService;
use Modules\PickupPointModule\app\Services\PickupPointService;
use Modules\ReferralModule\app\Services\ReferralService;
use Modules\SettingModule\app\Services\SettingService;
use Modules\StudentModule\app\Models\Student;
use Modules\ZoneModule\app\Services\ZoneService;

/**
 * Order prices, server side only (the page shows what quote() returns; place() uses calculate() with $strict).
 *  line print   = unit price (price_bw / price_color of the type x size, per page) x pages x copies
 *  file extras  = extra price x pages x copies (every page is a board)
 *  order extras = extra price once
 *  base         = print + file extras + order extras
 *  discount     = a coupon (CouponService::check, on the base) OR the referral discount (ReferralService::refereeDiscount,
 *                 on the print subtotal); a valid coupon removes the referral discount (with a message)
 *  delivery     = the pickup point's or the zone's delivery_fee + each used extra's delivery_fee once
 *  total        = base - discount + delivery
 * The rule of the applied discount (type, rate, max) is stored on the order; recalculate() (an admin page fix) uses it and the
 * order's other snapshots, never live prices.
 * Options: active paper types / sizes with a price in the matrix, active extras.
 * Hidden features (SettingService, off unless config('settingmodule.features.order_limits')): minimum order, free delivery.
 */
class OrderPricingService
{
    public function __construct(
        private PaperPriceService $paperPriceService,
        private ExtraService $extraService,
        private PickupPointService $pickupPointService,
        private ZoneService $zoneService,
        private CouponService $couponService,
        private ReferralService $referralService,
        private SettingService $settingService,
        private OrderUploadService $uploadService,
    ) {}

    /**
     * What a student can order: ['types' => [id => name], 'sizes' => [id => name], 'prices' => ["typeId-sizeId" => ['bw' => ?float,
     * 'color' => ?float]], 'file_extras' / 'order_extras' => [id => Extra]]. Only active types / sizes with a price, active extras.
     */
    public function options(): array
    {
        $matrix = $this->paperPriceService->matrix();
        $types = $matrix['types']->where('is_active', true)->keyBy('id');
        $sizes = $matrix['sizes']->where('is_active', true)->keyBy('id');

        $prices = [];
        foreach ($matrix['prices'] as $price) {
            if (! $types->has($price->paper_type_id) || ! $sizes->has($price->paper_size_id)) {
                continue;
            }
            $bw = $price->price_bw === null ? null : (float) $price->price_bw;
            $color = $price->price_color === null ? null : (float) $price->price_color;
            if ($bw !== null || $color !== null) {
                $prices[$price->paper_type_id . '-' . $price->paper_size_id] = ['bw' => $bw, 'color' => $color];
            }
        }
        $usedTypes = collect(array_keys($prices))->map(fn ($key) => (int) explode('-', $key)[0])->unique();
        $usedSizes = collect(array_keys($prices))->map(fn ($key) => (int) explode('-', $key)[1])->unique();

        $extras = $this->extraService->activeExtras();

        return [
            'types' => $types->filter(fn ($type) => $usedTypes->contains($type->id))->values(),
            'sizes' => $sizes->filter(fn ($size) => $usedSizes->contains($size->id))->values(),
            'prices' => $prices,
            'file_extras' => $extras->where('applies_to', 'file')->keyBy('id'),
            'order_extras' => $extras->where('applies_to', 'order')->keyBy('id'),
        ];
    }

    // the options as the page's JS reads them
    public function optionsForScreen(): array
    {
        $options = $this->options();
        $extra = fn ($extra) => ['id' => $extra->id, 'name' => $extra->name, 'price' => (float) $extra->price];

        return [
            'types' => $options['types']->map(fn ($type) => ['id' => $type->id, 'name' => $type->name])->all(),
            'sizes' => $options['sizes']->map(fn ($size) => ['id' => $size->id, 'name' => $size->name])->all(),
            'prices' => $options['prices'],
            'file_extras' => $options['file_extras']->map($extra)->values()->all(),
            'order_extras' => $options['order_extras']->map($extra)->values()->all(),
        ];
    }

    // the summary of the New order screen (incomplete lines count 0, nothing is refused)
    public function quote(Student $student, array $input): array
    {
        $uuids = array_column(array_filter((array) ($input['files'] ?? []), 'is_array'), 'uuid');

        return $this->publicBreakdown($this->calculate($student, $input, $this->uploadService->unusedFor($student, $uuids)));
    }

    /**
     * The full breakdown. $input: files [key => [uuid, paper_type_id, paper_size_id, color_mode, copies, extras => [ids]]],
     * order_extras [ids], destination_type, pickup_point_id, address [zone_id], coupon_code. $uploads: [uuid => OrderUpload].
     * $strict (placing): every line must be complete and available, a destination chosen, the coupon valid; each problem
     * is in 'errors' [field => message] (field names as the form sends them, e.g. files.3.paper_size_id).
     * The lines keep their upload and the extras their model, and 'options' is the options() used, for OrderService's
     * snapshots (publicBreakdown() removes them for the page). Options are read again on every call (never kept on the service).
     */
    public function calculate(Student $student, array $input, Collection $uploads, bool $strict = false): array
    {
        $options = $this->options();
        $errors = [];
        $messages = [];
        $lines = [];
        $usedExtras = [];   // extra id => Extra (delivery fee once)
        $print = 0.0;
        $fileExtrasTotal = 0.0;
        $boards = 0;

        $files = array_filter((array) ($input['files'] ?? []), 'is_array');
        if ($strict && ! $files) {
            $errors['files'] = __('messages.orders.errors.no_files');
        }

        foreach ($files as $key => $file) {
            $upload = $uploads[(string) ($file['uuid'] ?? '')] ?? null;
            if (! $upload) {
                $errors["files.$key.uuid"] = __('messages.orders.errors.upload_missing');
                continue;
            }
            $pages = (int) $upload->pages;
            $copies = max(1, (int) ($file['copies'] ?? 1));
            $typeId = (int) ($file['paper_type_id'] ?? 0);
            $sizeId = (int) ($file['paper_size_id'] ?? 0);
            $mode = in_array($file['color_mode'] ?? null, ['bw', 'color'], true) ? $file['color_mode'] : null;
            $unit = $mode ? ($options['prices']["$typeId-$sizeId"][$mode] ?? null) : null;
            $complete = $unit !== null;

            if (! $complete && $strict) {
                $errors["files.$key.paper_size_id"] = $typeId && $sizeId && $mode
                    ? __('messages.orders.errors.option_unavailable', ['name' => $upload->original_name])
                    : __('messages.orders.errors.specs_missing', ['name' => $upload->original_name]);
            }

            $lineBoards = $pages * $copies;
            $printTotal = $complete ? round($unit * $lineBoards, 2) : 0.0;
            $lineExtras = [];
            foreach (array_unique(array_map('intval', (array) ($file['extras'] ?? []))) as $extraId) {
                $extra = $options['file_extras'][$extraId] ?? null;
                if (! $extra) {
                    if ($strict) {
                        $errors["files.$key.extras"] = __('messages.orders.errors.extra_unavailable');
                    }
                    continue;
                }
                $usedExtras[$extra->id] = $extra;
                $lineExtras[] = ['id' => $extra->id, 'name' => $extra->name, 'price' => (float) $extra->price,
                    'quantity' => $lineBoards, 'total' => round((float) $extra->price * $lineBoards, 2), 'model' => $extra];
            }
            $extrasTotal = round(array_sum(array_column($lineExtras, 'total')), 2);

            $lines[$key] = [
                'uuid' => $upload->uuid,
                'name' => $upload->original_name,
                'pages' => $pages,
                'pages_verified' => (bool) $upload->pages_verified,
                'copies' => $copies,
                'boards' => $lineBoards,
                'paper_type_id' => $typeId ?: null,
                'paper_size_id' => $sizeId ?: null,
                'color_mode' => $mode,
                'complete' => $complete,
                'unit_price' => $unit,
                'print_total' => $printTotal,
                'extras' => $lineExtras,
                'extras_total' => $extrasTotal,
                'line_total' => round($printTotal + $extrasTotal, 2),
                'upload' => $upload,
            ];
            $print += $printTotal;
            $fileExtrasTotal += $extrasTotal;
            $boards += $lineBoards;
        }

        $orderExtras = [];
        foreach (array_unique(array_map('intval', (array) ($input['order_extras'] ?? []))) as $extraId) {
            $extra = $options['order_extras'][$extraId] ?? null;
            if (! $extra) {
                if ($strict) {
                    $errors['order_extras'] = __('messages.orders.errors.extra_unavailable');
                }
                continue;
            }
            $usedExtras[$extra->id] = $extra;
            $orderExtras[] = ['id' => $extra->id, 'name' => $extra->name, 'price' => (float) $extra->price, 'quantity' => 1,
                'total' => round((float) $extra->price, 2), 'model' => $extra];
        }

        $print = round($print, 2);
        $extrasSubtotal = round($fileExtrasTotal + array_sum(array_column($orderExtras, 'total')), 2);
        $base = round($print + $extrasSubtotal, 2);

        $minimum = $this->settingService->minOrderAmount();
        if ($strict && $minimum !== null && $base < $minimum) {
            $errors['files'] = __('messages.orders.errors.min_order', ['amount' => \Illuminate\Support\Str::money($minimum)]);
        }

        // destination
        $destination = ['type' => null, 'name' => null, 'fee' => 0.0, 'point' => null, 'zone' => null];
        $type = $input['destination_type'] ?? null;
        if ($type === Order::DESTINATION_PICKUP_POINT) {
            $point = $this->pickupPointService->activePoints()->firstWhere('id', (int) ($input['pickup_point_id'] ?? 0));
            if ($point) {
                $destination = ['type' => $type, 'name' => $point->name, 'fee' => (float) $point->delivery_fee, 'point' => $point, 'zone' => null];
            } elseif ($strict) {
                $errors['pickup_point_id'] = __('messages.orders.errors.pickup_point_invalid');
            }
        } elseif ($type === Order::DESTINATION_ADDRESS) {
            $zone = $this->zoneService->activeZones()->firstWhere('id', (int) ($input['address']['zone_id'] ?? 0));
            if ($zone) {
                $destination = ['type' => $type, 'name' => $zone->name, 'fee' => (float) $zone->delivery_fee, 'point' => null, 'zone' => $zone];
            } elseif ($strict) {
                $errors['address.zone_id'] = __('messages.orders.errors.zone_invalid');
            }
        } elseif ($strict) {
            $errors['destination_type'] = __('messages.orders.errors.destination_missing');
        }

        $destinationFee = round($destination['fee'], 2);
        $extrasDeliveryFee = round(array_sum(array_map(fn ($extra) => (float) $extra->delivery_fee, $usedExtras)), 2);
        $freeFrom = $this->settingService->freeDeliveryThreshold();
        if ($freeFrom !== null && $base > 0 && $base >= $freeFrom) {
            $destinationFee = 0.0;
            $extrasDeliveryFee = 0.0;
            $messages[] = __('messages.orders.free_delivery');
        }
        $deliveryTotal = round($destinationFee + $extrasDeliveryFee, 2);
        // the extras whose fee is in extras_delivery_fee (the "includes … handling" line under Delivery)
        $deliveryExtras = $extrasDeliveryFee > 0 ? array_values(array_filter(array_map(
            fn ($extra) => ['name' => $extra->name, 'fee' => round((float) $extra->delivery_fee, 2)], $usedExtras), fn ($extra) => $extra['fee'] > 0)) : [];

        // discount: a valid coupon, else the referral discount of a first order
        $code = $this->couponService->normalizeCode($input['coupon_code'] ?? '');
        $referral = $this->referralService->refereeDiscount($student, $print, false);
        $coupon = ['code' => $code !== '' ? $code : null, 'applied' => false, 'error' => null, 'model' => null];
        $source = null;
        $discount = 0.0;
        $rule = null;   // ['type', 'rate', 'max'] of the applied discount
        if ($code !== '') {
            $check = $this->couponService->check($student, $code, $base);
            if ($check['error'] === null) {
                $source = Order::DISCOUNT_COUPON;
                $discount = $check['discount'];
                $rule = $this->couponService->discountRule($check['coupon']);
                $coupon = ['code' => $check['coupon']->code, 'applied' => true, 'error' => null, 'model' => $check['coupon']];
                if ($referral > 0) {
                    $messages[] = __('messages.coupons.referral_removed');
                }
            } else {
                $coupon['error'] = $check['error'];
                if ($strict) {
                    $errors['coupon_code'] = $check['error'];
                }
            }
        }
        if ($source === null && $referral > 0) {
            $source = Order::DISCOUNT_REFERRAL;
            $discount = $referral;
            $rule = $this->referralService->refereeDiscountRule();
        }
        $discount = round(min($discount, $base), 2);

        return [
            'lines' => $lines,
            'order_extras' => $orderExtras,
            'boards' => $boards,
            'print_subtotal' => $print,
            'extras_subtotal' => $extrasSubtotal,
            'base_amount' => $base,
            'discount_source' => $source,
            'discount_amount' => $discount,
            'discount_rule' => $rule,
            'coupon' => $coupon,
            'destination' => $destination,
            'destination_fee' => $destinationFee,
            'extras_delivery_fee' => $extrasDeliveryFee,
            'delivery_total' => $deliveryTotal,
            'delivery_extras' => $deliveryExtras,
            'total' => round($base - $discount + $deliveryTotal, 2),
            'complete' => $lines && collect($lines)->every('complete'),
            'messages' => $messages,
            'errors' => $errors,
            'options' => $options,
        ];
    }

    /**
     * Recalculates an order in place (not saved) after the pages of a file changed: every line, the subtotals, the discount and
     * the total, from the order's own snapshots (unit prices, extras, discount rule); the delivery fees don't depend on the pages.
     * Needs files.extras and orderExtras loaded.
     */
    public function recalculate(Order $order): void
    {
        foreach ($order->files as $file) {
            $boards = $file->boards();
            foreach ($file->extras as $extra) {
                $extra->quantity = $boards;
                $extra->total = round((float) $extra->price * $boards, 2);
            }
            $file->print_total = round((float) $file->unit_price * $boards, 2);
            $file->extras_total = round($file->extras->sum(fn ($extra) => (float) $extra->total), 2);
            $file->line_total = round((float) $file->print_total + (float) $file->extras_total, 2);
        }

        $print = round($order->files->sum(fn ($file) => (float) $file->print_total), 2);
        $extras = round($order->files->sum(fn ($file) => (float) $file->extras_total) + $order->orderExtras->sum(fn ($extra) => (float) $extra->total), 2);
        $base = round($print + $extras, 2);
        // the same bases as when it was placed: a coupon is on print + extras, the referral discount on the printing only
        $discount = $this->storedDiscount($order, $order->discount_source === Order::DISCOUNT_REFERRAL ? $print : $base);

        $order->print_subtotal = $print;
        $order->extras_subtotal = $extras;
        $order->base_amount = $base;
        $order->discount_amount = $discount;
        $order->total = round($base - $discount + (float) $order->delivery_total, 2);
    }

    // the discount of the order's stored rule on this base (no rule stored: the stored amount), never more than the base
    private function storedDiscount(Order $order, float $base): float
    {
        if ($order->discount_source === null) {
            return 0.0;
        }
        $discount = match ($order->discount_type) {
            'percent' => round($base * (float) $order->discount_rate / 100, 2),
            'fixed' => (float) $order->discount_rate,
            default => (float) $order->discount_amount,
        };
        if ($order->discount_type === 'percent' && $order->discount_max !== null) {
            $discount = min($discount, (float) $order->discount_max);
        }

        return round(max(0, min($discount, $base)), 2);
    }

    // the breakdown without models / uploads (the JSON of account.orders.quote)
    public function publicBreakdown(array $breakdown): array
    {
        $strip = fn (array $extras) => array_map(fn ($extra) => array_diff_key($extra, ['model' => 1]), $extras);
        $breakdown['lines'] = array_map(fn ($line) => array_diff_key($line, ['upload' => 1]) + ['extras' => []], $breakdown['lines']);
        foreach ($breakdown['lines'] as $key => $line) {
            $breakdown['lines'][$key]['extras'] = $strip($line['extras']);
        }
        $breakdown['order_extras'] = $strip($breakdown['order_extras']);
        $breakdown['coupon'] = array_diff_key($breakdown['coupon'], ['model' => 1]);
        $breakdown['destination'] = array_diff_key($breakdown['destination'], ['point' => 1, 'zone' => 1]);
        unset($breakdown['errors'], $breakdown['options'], $breakdown['discount_rule']);

        return $breakdown;
    }
}
