<?php

namespace Modules\UserModule\app\Models;

use App\Helpers\SafeMorphHelper;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Modules\AdminModule\app\Models\Admin;
use Spatie\Permission\Traits\HasRoles;

/**
 * Login data of everyone (single "web" guard): email + password only. userable = Student | Admin, stored as the full
 * class name (users.userable_type = Modules\StudentModule\app\Models\Student ...), which holds the name / phone / status.
 * Moving / renaming a userable class = a data fix of users.userable_type (+ model_has_roles.model_type for User). userable_type / userable_id are never mass assigned:
 * they are set through $userable->user()->create().
 */
class User extends Authenticatable
{
    use HasRoles, Notifiable, SafeMorphHelper;

    protected $fillable = ['email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function userable(): MorphTo
    {
        return $this->morphTo();
    }

    // the owner is of this class: $user->hasUserableType(Student::class) (the owner's module passes its class, UserModule imports none of them)
    public function hasUserableType(string $class): bool
    {
        return $this->userable_type === $class;
    }

    public function isAdmin(): bool
    {
        return $this->hasUserableType(Admin::class);
    }

    // the owner exists and is active
    public function isActive(): bool
    {
        return (bool) $this->userable?->isActive();
    }

    // shown in the header / menus
    public function displayName(): string
    {
        return (string) $this->userable?->name;
    }
}
