<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Admin side of the orders: internal notes, the rule of the applied discount (a page fix recalculates the discount from it,
     * never from the live coupon / settings) and the time the order's files were removed.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->text('admin_notes')->nullable()->after('notes');   // never shown to the student
            $table->string('discount_type', 10)->nullable()->after('coupon_code');   // percent | fixed | null (no discount / unknown)
            $table->decimal('discount_rate', 10, 2)->nullable()->after('discount_type');   // the percent, or the fixed amount
            $table->decimal('discount_max', 10, 2)->nullable()->after('discount_rate');   // the cap of a percent (null = none)
            $table->timestamp('files_purged_at')->nullable()->after('needs_page_review');
        });

        $this->backfill();
    }

    /**
     * The rule of the orders placed before these columns: the coupon's, or the referee discount settings (a referral reward row
     * holds the code owner's reward, not the discount the student got, so it can't be used). Both may have changed since the
     * order: a rule is stored only when it gives exactly the order's discount, else it stays null (a page fix then keeps the
     * stored amount).
     */
    public function backfill(): void
    {
        $settings = DB::table('settings')->whereIn('key', ['referee_discount_type', 'referee_discount_value', 'referee_discount_max'])->pluck('value', 'key');

        DB::table('orders')->whereNotNull('discount_source')->whereNull('discount_type')->orderBy('id')->each(function ($order) use ($settings) {
            if ($order->discount_source === 'coupon') {
                $coupon = DB::table('coupons')->where('id', $order->coupon_id)->first();
                $rule = $coupon ? [$coupon->type, $coupon->value, $coupon->max_discount] : null;
                $base = (float) $order->base_amount;
            } else {
                $rule = isset($settings['referee_discount_value'])
                    ? [$settings['referee_discount_type'] ?? 'percent', $settings['referee_discount_value'], $settings['referee_discount_max'] ?? null] : null;
                $base = (float) $order->print_subtotal;
            }
            if (! $rule) {
                return;
            }

            [$type, $rate, $max] = $rule;
            $max = $type === 'percent' && $max !== null && $max !== '' ? (float) $max : null;
            $discount = $type === 'percent' ? round($base * (float) $rate / 100, 2) : (float) $rate;
            $discount = round(min($discount, $max ?? $discount, $base), 2);
            if (abs($discount - (float) $order->discount_amount) < 0.005) {
                DB::table('orders')->where('id', $order->id)->update(['discount_type' => $type, 'discount_rate' => $rate, 'discount_max' => $max]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['admin_notes', 'discount_type', 'discount_rate', 'discount_max', 'files_purged_at']);
        });
    }
};
