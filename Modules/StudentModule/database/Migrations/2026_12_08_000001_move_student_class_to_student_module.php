<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Student moved from UserModule to StudentModule: users.userable_type stores the full class name.
    // (model_has_roles.model_type holds User, which did not move.)
    private const OLD = 'Modules\UserModule\app\Models\Student';

    private const NEW = 'Modules\StudentModule\app\Models\Student';

    public function up(): void
    {
        DB::table('users')->where('userable_type', self::OLD)->update(['userable_type' => self::NEW]);
    }

    public function down(): void
    {
        DB::table('users')->where('userable_type', self::NEW)->update(['userable_type' => self::OLD]);
    }
};
