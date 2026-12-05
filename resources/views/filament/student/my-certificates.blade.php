<x-filament-panels::page>
    <div class="mb-6 rounded-2xl border border-amber-200/60 bg-gradient-to-r from-amber-50/80 via-white to-amber-50/40 p-5">
        <h2 class="text-lg font-bold text-slate-800">🏆 شهاداتي</h2>
        <p class="mt-1 text-sm text-slate-500">
            الشهادات التي حصلت عليها بعد اجتياز الاختبارات النهائية. كل شهادة تحمل رقماً مرجعياً ورمز تحقق.
        </p>
    </div>

    @if ($certificates->isEmpty())
        <div class="rounded-2xl border border-dashed border-amber-300 bg-amber-50/50 p-10 text-center">
            <div class="text-5xl">📜</div>
            <h3 class="mt-3 font-bold text-slate-700">لا توجد شهادات بعد</h3>
            <p class="mt-1 text-sm text-slate-500">اجتز الاختبار النهائي لأحد دوراتك لتحصل على شهادتك.</p>
        </div>
    @else
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($certificates as $cert)
                <div class="rounded-2xl border {{ $cert->isValid() ? 'border-amber-300/70' : 'border-rose-200' }}
                        bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between">
                        <div>
                            <div class="text-xs font-bold text-amber-600">{{ $cert->serial }}</div>
                            <h3 class="mt-1 text-lg font-extrabold text-slate-800">{{ $cert->course_title }}</h3>
                        </div>
                        <span class="rounded-full px-3 py-1 text-xs font-bold
                            {{ $cert->isValid() ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                            {{ $cert->isValid() ? 'سارية ✓' : 'ملغاة ✗' }}
                        </span>
                    </div>

                    <div class="mt-3 text-sm text-slate-500">
                        الدرجة: <b class="text-slate-700">{{ $cert->final_score }}%</b> ·
                        الإصدار: {{ $cert->issued_at->locale('ar')->isoFormat('D MMMM YYYY') }}
                    </div>

                    <div class="mt-4 flex gap-2">
                        <a href="{{ route('certificates.verify', $cert->serial) }}" target="_blank"
                           class="flex-1 rounded-xl bg-slate-900 px-4 py-2.5 text-center text-sm font-bold text-white hover:bg-slate-800">
                            عرض التحقق
                        </a>
                        @if ($cert->isValid())
                            <a href="{{ route('certificates.download', $cert->serial) }}"
                               class="flex-1 rounded-xl bg-gradient-to-l from-amber-500 to-amber-600 px-4 py-2.5 text-center text-sm font-bold text-white hover:brightness-105">
                                ⬇ تنزيل PDF
                            </a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-filament-panels::page>
