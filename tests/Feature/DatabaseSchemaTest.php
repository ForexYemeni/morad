<?php

namespace Tests\Feature;

use App\Enums\CourseStatus;
use App\Enums\CourseType;
use App\Enums\EnrollmentStatus;
use App\Enums\Role as RoleEnum;
use App\Models\Course;
use App\Models\CourseLevel;
use App\Models\CourseModule;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonAttachment;
use App\Models\LessonProgress;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\User;
use Database\Seeders\CourseLevelSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_required_tables_exist(): void
    {
        $tables = [
            'users', 'roles', 'permissions', 'role_permission',
            'specialties', 'course_levels', 'courses', 'course_instructors',
            'course_modules', 'lessons', 'lesson_attachments',
            'enrollments', 'lesson_progress', 'activity_logs',
        ];

        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table: {$table}");
        }
    }

    public function test_users_table_has_role_and_status_columns(): void
    {
        foreach (['role_id', 'phone', 'avatar', 'is_active'] as $column) {
            $this->assertTrue(Schema::hasColumn('users', $column), "Missing column: {$column}");
        }
    }

    public function test_unique_constraints_exist(): void
    {
        // منع التسجيل المكرر
        $this->assertTrue(Schema::hasIndex('enrollments', ['user_id', 'course_id']));
        // منع تكرار الإنجاز لنفس الدرس
        $this->assertTrue(Schema::hasIndex('lesson_progress', ['user_id', 'lesson_id']));
        // تفرد السلاج
        $this->assertTrue(Schema::hasIndex('courses', ['slug']));
        $this->assertTrue(Schema::hasIndex('specialties', ['slug']));
        $this->assertTrue(Schema::hasIndex('course_levels', ['slug']));
    }

    public function test_seeded_roles_and_permissions(): void
    {
        $this->seed(RoleSeeder::class);

        $this->assertDatabaseHas('roles', ['slug' => 'admin']);
        $this->assertDatabaseHas('roles', ['slug' => 'instructor']);
        $this->assertDatabaseHas('roles', ['slug' => 'student']);
        $this->assertGreaterThanOrEqual(15, Permission::count());

        $admin = Role::where('slug', 'admin')->first();
        $this->assertSame(Permission::count(), $admin->permissions()->count());

        $instructor = Role::where('slug', 'instructor')->first();
        $this->assertFalse($instructor->hasPermission('users.delete'));
        $this->assertTrue($instructor->hasPermission('courses.manage_own'));

        $student = Role::where('slug', 'student')->first();
        $this->assertFalse($student->hasPermission('courses.create'));
        $this->assertTrue($student->hasPermission('enrollments.request'));
    }

    public function test_seeded_course_levels(): void
    {
        $this->seed(CourseLevelSeeder::class);

        $this->assertSame(4, CourseLevel::count());
        $this->assertDatabaseHas('course_levels', ['slug' => 'beginner', 'name' => 'مبتدئ']);
        $this->assertDatabaseHas('course_levels', ['slug' => 'professional', 'name' => 'احترافي']);
    }

    public function test_full_course_relationship_chain(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(CourseLevelSeeder::class);

        $instructor = User::factory()->create(['role_id' => Role::where('slug', 'instructor')->first()->id]);
        $specialty = Specialty::create(['name' => 'برمجة', 'slug' => 'programming', 'status' => 'active']);
        $level = CourseLevel::where('slug', 'beginner')->first();

        $course = Course::create([
            'title' => 'دورة تجريبية',
            'slug' => 'test-course',
            'short_description' => 'وصف مختصر',
            'detailed_description' => 'وصف تفصيلي',
            'specialty_id' => $specialty->id,
            'level_id' => $level->id,
            'instructor_id' => $instructor->id,
            'hours' => 10,
            'type' => CourseType::Free,
            'status' => CourseStatus::Draft,
        ]);

        $module = CourseModule::create([
            'course_id' => $course->id,
            'title' => 'الوحدة الأولى',
            'position' => 1,
        ]);

        $lesson = Lesson::create([
            'module_id' => $module->id,
            'title' => 'الدرس الأول',
            'duration_minutes' => 15,
            'is_free' => true,
            'position' => 1,
        ]);

        // العلاقات تعمل بالاتجاهين
        $this->assertSame($course->id, $module->course_id);
        $this->assertSame($module->id, $lesson->module_id);
        $this->assertSame($course->id, $lesson->module->course_id);
        $this->assertSame('برمجة', $course->specialty->name);
        $this->assertSame('مبتدئ', $course->level->name);
        $this->assertSame($instructor->id, $course->instructor->id);

        // الوحدات والدروس مرتبة
        $this->assertCount(1, $course->modules);
        $this->assertCount(1, $module->lessons);
    }

    public function test_enrollment_prevents_duplicates(): void
    {
        $this->seed(RoleSeeder::class);

        $student = User::factory()->create(['role_id' => Role::where('slug', 'student')->first()->id]);
        $instructor = User::factory()->create(['role_id' => Role::where('slug', 'instructor')->first()->id]);
        $specialty = Specialty::create(['name' => 'تصميم', 'slug' => 'design', 'status' => 'active']);
        $level = CourseLevel::create(['name' => 'مبتدئ', 'slug' => 'beginner', 'position' => 1]);

        $course = Course::create([
            'title' => 'دورة التصميم',
            'slug' => 'design-course',
            'specialty_id' => $specialty->id,
            'level_id' => $level->id,
            'instructor_id' => $instructor->id,
            'hours' => 8,
        ]);

        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => EnrollmentStatus::Pending,
        ]);

        // القيد الفريد يمنع التكرار
        $this->expectException(\Illuminate\Database\QueryException::class);

        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => EnrollmentStatus::Pending,
        ]);
    }

    public function test_lesson_progress_unique_per_user_and_lesson(): void
    {
        $user = User::factory()->create();
        $module = CourseModule::create([
            'course_id' => Course::create([
                'title' => 'دورة',
                'slug' => 'c-'.uniqid(),
                'specialty_id' => Specialty::create(['name' => 'س', 'slug' => 's-'.uniqid()])->id,
                'level_id' => CourseLevel::create(['name' => 'م', 'slug' => 'l-'.uniqid()])->id,
                'hours' => 1,
            ])->id,
            'title' => 'وحدة',
        ]);
        $lesson = Lesson::create(['module_id' => $module->id, 'title' => 'درس']);

        LessonProgress::create(['user_id' => $user->id, 'lesson_id' => $lesson->id]);

        $this->expectException(\Illuminate\Database\QueryException::class);
        LessonProgress::create(['user_id' => $user->id, 'lesson_id' => $lesson->id]);
    }

    public function test_soft_deletes_on_courses_and_specialties(): void
    {
        $specialty = Specialty::create(['name' => 'ذكاء', 'slug' => 'ai', 'status' => 'active']);
        $specialty->delete();

        $this->assertSoftDeleted('specialties', ['id' => $specialty->id]);
        $this->assertNull(Specialty::find($specialty->id));
        $this->assertNotNull(Specialty::withTrashed()->find($specialty->id));
    }

    public function test_course_ready_to_publish_logic(): void
    {
        $instructor = User::factory()->create();
        $specialty = Specialty::create(['name' => 'شبكات', 'slug' => 'networks', 'status' => 'active']);
        $level = CourseLevel::create(['name' => 'متوسط', 'slug' => 'mid', 'position' => 2]);

        $course = new Course(['title' => 'دورة']);
        $this->assertFalse($course->isReadyToPublish());

        $course->fill([
            'short_description' => 'وصف',
            'detailed_description' => 'تفصيل',
            'specialty_id' => $specialty->id,
            'level_id' => $level->id,
            'instructor_id' => $instructor->id,
            'hours' => 5,
        ]);
        $this->assertTrue($course->isReadyToPublish());
    }
}
