<?php

namespace Modules\AdminModule\app\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\UserModule\app\Contracts\Userable;
use Modules\UserModule\app\Models\Concerns\HasUserAccount;

// Admin (users.userable_type = this class name); its login (email / password) and roles are on its User.
class Admin extends Model implements Userable
{
    use HasUserAccount;

    protected $fillable = ['name', 'phone', 'status'];

    public function homeRoute(): string
    {
        return 'admin.dashboard';
    }
}
