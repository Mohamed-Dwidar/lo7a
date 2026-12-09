<?php

namespace Modules\ReferralModule\app\Repositories;

use Illuminate\Support\Collection;
use Modules\ReferralModule\app\Models\ReferralReward;
use Prettus\Repository\Eloquent\BaseRepository;

class ReferralRewardRepository extends BaseRepository
{
    public function model()
    {
        return ReferralReward::class;
    }

    public function existsForReferee(int $refereeId): bool
    {
        return ReferralReward::where('referee_id', $refereeId)->exists();
    }

    // the reward of that order, locked until the transaction ends
    public function findForOrderLocked(int $orderId): ?ReferralReward
    {
        return ReferralReward::where('order_id', $orderId)->lockForUpdate()->first();
    }

    public function save(ReferralReward $reward): bool
    {
        return $reward->save();
    }

    // a pending reward of a cancelled first order (frees the referee's slot)
    public function deleteReward(ReferralReward $reward): void
    {
        $reward->delete();
    }

    // the referrer's rewards, newest first, with the referee
    public function forReferrer(int $referrerId): Collection
    {
        return ReferralReward::with('referee')->where('referrer_id', $referrerId)->latest('id')->get();
    }

    // [referee_id => status] of these referees' rewards
    public function statusesByReferee(array $refereeIds): array
    {
        return $refereeIds ? ReferralReward::whereIn('referee_id', $refereeIds)->pluck('status', 'referee_id')->all() : [];
    }

    // approved -> paid, in that payout; the number of rewards changed
    public function markApprovedPaid(int $referrerId, int $payoutId): int
    {
        return ReferralReward::where('referrer_id', $referrerId)->where('status', ReferralReward::STATUS_APPROVED)
            ->update(['status' => ReferralReward::STATUS_PAID, 'payout_id' => $payoutId]);
    }
}
