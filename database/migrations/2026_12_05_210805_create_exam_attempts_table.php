<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('in_progress'); // in_progress | submitted | graded
            $table->timestamp('started_at');
            $table->timestamp('submitted_at')->nullable();
            $table->unsignedInteger('score')->default(0); // النقاط المحصلة
            $table->unsignedInteger('total_points')->default(0);
            $table->unsignedInteger('percentage')->default(0);
            $table->boolean('passed')->nullable();
            $table->json('answers')->nullable(); // {question_id: answer}
            $table->json('grading')->nullable(); // {question_id: {awarded, correct}}
            $table->timestamps();

            $table->unique(['exam_id', 'user_id', 'started_at']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_attempts');
    }
};
