<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('short_description')->nullable();
            $table->longText('detailed_description')->nullable();
            $table->string('cover_image')->nullable();
            $table->foreignId('specialty_id')->constrained('specialties')->restrictOnDelete();
            $table->foreignId('level_id')->constrained('course_levels')->restrictOnDelete();
            $table->foreignId('instructor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('hours')->default(0);
            $table->string('type', 20)->default('free');
            $table->decimal('price', 10, 2)->default(0);
            $table->json('requirements')->nullable();
            $table->json('objectives')->nullable();
            $table->json('outcomes')->nullable();
            $table->string('status', 20)->default('draft');
            $table->boolean('enrollment_open')->default(true);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('type');
            $table->index('specialty_id');
            $table->index('level_id');
            $table->index('instructor_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
