<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // الهوية الرسمية للمتدرب (رقم الهوية/السجل/القيد) — للتدقيق الرسمي
            $table->string('national_id', 50)->nullable()->after('phone');
            $table->string('training_entity', 255)->nullable()->after('national_id'); // جهة التدريب/العمل
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['national_id', 'training_entity']);
        });
    }
};
