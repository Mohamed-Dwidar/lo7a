<?php

namespace Modules\UserModule\app\Models\Concerns;

use Illuminate\Database\Eloquent\Relations\MorphOne;
use Modules\UserModule\app\Contracts\Userable;
use Modules\UserModule\app\Models\User;

/**
 * For userable models (Student, Admin): their login row in users (users.userable_type / userable_id).
 * Deleting the model deletes its User too; a soft delete keeps it (the login is refused: no userable). Needs a `status` column (active | inactive).
 */
trait HasUserAccount
{
    public static function bootHasUserAccount(): void
    {
        static::deleting(function ($userable) {
            if (method_exists($userable, 'isForceDeleting') && !$userable->isForceDeleting()) {
                return;
            }
            $userable->user?->delete();
        });
    }

    public function user(): MorphOne
    {
        return $this->morphOne(User::class, 'userable');
    }

    public function isActive(): bool
    {
        return $this->status === Userable::STATUS_ACTIVE;
    }
}
