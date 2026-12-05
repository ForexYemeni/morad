<x-filament-panels::page>
    <div class="mb-6 rounded-2xl border border-amber-200/60 bg-gradient-to-r from-amber-50/80 via-white to-amber-50/40 p-5">
        <h2 class="text-lg font-bold text-slate-800">📋 اختباراتي</h2>
        <p class="mt-1 text-sm text-slate-500">
            اختبارات الدورات المسجّل فيها. الاختبار الرسمي (النهائي) مطلوب للحصول على الشهادة.
        </p>
    </div>

    <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
        {{ $this->table }}
    </div>
</x-filament-panels::page>
