<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['slug' => 'admin', 'name' => 'مدير النظام', 'description' => 'صلاحيات كاملة على المنصة'],
            ['slug' => 'instructor', 'name' => 'المدرب', 'description' => 'إدارة دوراته وطلابه فقط'],
            ['slug' => 'student', 'name' => 'المتدرب', 'description' => 'الالتحاق بالدورات ومتابعة تقدمه'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['slug' => $role['slug']], $role);
        }

        $permissions = [
            // المستخدمون
            ['slug' => 'users.view', 'name' => 'عرض المستخدمين', 'group' => 'المستخدمون'],
            ['slug' => 'users.create', 'name' => 'إنشاء مستخدمين', 'group' => 'المستخدمون'],
            ['slug' => 'users.update', 'name' => 'تعديل المستخدمين', 'group' => 'المستخدمون'],
            ['slug' => 'users.delete', 'name' => 'حذف المستخدمين', 'group' => 'المستخدمون'],
            ['slug' => 'users.toggle_status', 'name' => 'تفعيل/تعطيل الحسابات', 'group' => 'المستخدمون'],

            // الدورات
            ['slug' => 'courses.view', 'name' => 'عرض الدورات', 'group' => 'الدورات'],
            ['slug' => 'courses.create', 'name' => 'إنشاء دورات', 'group' => 'الدورات'],
            ['slug' => 'courses.update', 'name' => 'تعديل الدورات', 'group' => 'الدورات'],
            ['slug' => 'courses.delete', 'name' => 'حذف الدورات', 'group' => 'الدورات'],
            ['slug' => 'courses.publish', 'name' => 'نشر الدورات', 'group' => 'الدورات'],
            ['slug' => 'courses.manage_own', 'name' => 'إدارة دورات المدرب الخاصة', 'group' => 'الدورات'],

            // المحتوى
            ['slug' => 'content.manage', 'name' => 'إدارة الوحدات والدروس', 'group' => 'المحتوى'],
            ['slug' => 'content.manage_own', 'name' => 'إدارة محتوى دورات المدرب', 'group' => 'المحتوى'],

            // التخصصات والمستويات
            ['slug' => 'specialties.manage', 'name' => 'إدارة التخصصات', 'group' => 'الإعدادات'],
            ['slug' => 'levels.manage', 'name' => 'إدارة المستويات', 'group' => 'الإعدادات'],

            // التسجيلات
            ['slug' => 'enrollments.manage', 'name' => 'إدارة التسجيلات', 'group' => 'التسجيلات'],
            ['slug' => 'enrollments.request', 'name' => 'طلب الالتحاق بالدورات', 'group' => 'التسجيلات'],
            ['slug' => 'enrollments.view_own', 'name' => 'عرض تسجيلاتي', 'group' => 'التسجيلات'],

            // التقدم
            ['slug' => 'progress.view_all', 'name' => 'متابعة تقدم جميع الطلاب', 'group' => 'التقدم'],
            ['slug' => 'progress.view_own', 'name' => 'عرض تقدمي', 'group' => 'التقدم'],

            // السجلات
            ['slug' => 'logs.view', 'name' => 'عرض سجل النشاط', 'group' => 'السجلات'],
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(['slug' => $permission['slug']], $permission);
        }

        $admin = Role::where('slug', 'admin')->first();
        $instructor = Role::where('slug', 'instructor')->first();
        $student = Role::where('slug', 'student')->first();

        // المدير: كل الصلاحيات
        $admin->permissions()->sync(Permission::pluck('id'));

        // المدرب: صلاحيات محدودة على دوراته
        $instructor->permissions()->sync(
            Permission::whereIn('slug', [
                'courses.view', 'courses.create', 'courses.manage_own',
                'content.manage_own',
                'enrollments.view_own',
                'progress.view_own',
            ])->pluck('id')
        );

        // الطالب: صلاحيات الالتحاق ومتابعة تقدمه
        $student->permissions()->sync(
            Permission::whereIn('slug', [
                'courses.view',
                'enrollments.request', 'enrollments.view_own',
                'progress.view_own',
            ])->pluck('id')
        );
    }
}
