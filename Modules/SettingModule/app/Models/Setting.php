<?php

namespace Modules\SettingModule\app\Models;

use Illuminate\Database\Eloquent\Model;

// One site setting (key / value). Read through SettingService (cached, values cast by type).
class Setting extends Model
{
    const TYPES = ['string', 'number', 'boolean'];

    protected $fillable = ['key', 'value', 'type'];
}
