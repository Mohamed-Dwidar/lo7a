<?php

namespace Modules\AdminModule\app\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\UserModule\app\Contracts\Userable;
use Modules\UserModule\app\Models\Concerns\HasUserAccount;

// Admin (users.userable_type = this class name); its login (email / password) and roles are on its User.
class Admin extends Model implements Userable
{
    use HasUserAccount;

    protected $fillable = ['name', 'phone', 'status', 'alert_sound', 'alert_desktop'];

    // the DB defaults, for a model that was just created
    protected $attributes = ['alert_sound' => true, 'alert_desktop' => true];

    protected function casts(): array
    {
        return ['alert_sound' => 'boolean', 'alert_desktop' => 'boolean'];
    }

    public function homeRoute(): string
    {
        return 'admin.dashboard';
    }
}
