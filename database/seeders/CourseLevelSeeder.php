<?php

namespace Database\Seeders;

use App\Models\CourseLevel;
use Illuminate\Database\Seeder;

class CourseLevelSeeder extends Seeder
{
    public function run(): void
    {
        $levels = [
            ['name' => 'مبتدئ', 'slug' => 'beginner', 'position' => 1, 'description' => 'مناسب لمن يبدأ من الصفر'],
            ['name' => 'متوسط', 'slug' => 'intermediate', 'position' => 2, 'description' => 'لدى المتدرب أساسيات سابقة'],
            ['name' => 'متقدم', 'slug' => 'advanced', 'position' => 3, 'description' => 'للمتدربين ذوي الخبرة العملية'],
            ['name' => 'احترافي', 'slug' => 'professional', 'position' => 4, 'description' => 'مستوى احترافي متخصص'],
        ];

        foreach ($levels as $level) {
            CourseLevel::updateOrCreate(['slug' => $level['slug']], $level);
        }
    }
}
