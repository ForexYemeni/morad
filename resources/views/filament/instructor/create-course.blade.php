<x-filament-panels::page>
    <div class="mb-4 rounded-2xl border border-blue-200/60 bg-gradient-to-b from-blue-50/70 to-white p-5 shadow-sm">
        <form wire:submit="createCourse">
            {{ $this->form }}
            <div class="mt-4 flex gap-3">
                <x-filament::button type="submit" color="primary" icon="heroicon-o-plus">
                    حفظ كمسودة
                </x-filament::button>
                <a href="/instructor/my-courses" class="inline-flex items-center gap-2 rounded-lg bg-gray-100 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-200">
                    إلغاء
                </a>
            </div>
        </form>
    </div>

    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
        <strong>ملاحظة:</strong> الدورة الجديدة تُحفظ دائماً كـ«مسودة».
        أضف الوحدات والدروس من «إدارة المحتوى»، ثم تنشرها الإدارة عندما تكتمل.
    </div>
</x-filament-panels::page>
