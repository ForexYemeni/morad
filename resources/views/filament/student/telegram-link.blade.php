<x-filament-panels::page>
    <div class="mx-auto max-w-2xl">
        {{-- حالة الربط --}}
        <div class="rounded-2xl border {{ $isLinked ? 'border-emerald-300 bg-emerald-50/70' : 'border-amber-300/70 bg-amber-50/60' }}
                p-6 shadow-sm">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="text-3xl">✈️</div>
                    <div>
                        <h3 class="text-lg font-extrabold text-slate-800">
                            {{ $isLinked ? 'حسابك مرتبط ✓' : 'اربط حسابك ببوت تيليجرام' }}
                        </h3>
                        <p class="text-sm text-slate-500">
                            @if ($isLinked)
                                {{ $linkedUsername ? '@' . $linkedUsername : 'مرتبط حالياً' }} — ستصلك إشعارات الدورات والاختبارات.
                            @else
                                احصل على كود وأرسله للبوت لتفعيل الإشعارات السريعة.
                            @endif
                        </p>
                    </div>
                </div>

                @if ($isLinked)
                    <x-filament::button color="danger" wire:click="unlink" icon="heroicon-o-x-mark">
                        إلغاء الربط
                    </x-filament::button>
                @endif
            </div>
        </div>

        @unless ($isLinked)
            {{-- توليد الكود --}}
            <div class="mt-6 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                <h4 class="font-bold text-slate-700">الخطوات:</h4>
                <ol class="mt-3 list-decimal space-y-2 pr-5 text-sm text-slate-600">
                    <li>افتح بوت تيليجرام وأرسل <code class="rounded bg-slate-100 px-2 py-0.5">/start</code></li>
                    <li>اضغط «توليد كود» بالأسفل</li>
                    <li>أرسل الكود للبوت خلال 15 دقيقة</li>
                </ol>

                @if ($linkCode)
                    <div class="mt-5 rounded-xl bg-slate-900 p-6 text-center">
                        <div class="text-xs text-amber-400">كود الربط</div>
                        <div class="mt-2 font-mono text-4xl font-black tracking-[0.3em] text-white">
                            {{ $linkCode }}
                        </div>
                        <div class="mt-2 text-xs text-slate-400">
                            ينتهي عند {{ $codeExpiresAt }}
                        </div>
                    </div>
                @endif

                <div class="mt-5">
                    <x-filament::button color="warning" icon="heroicon-o-key" wire:click="generateCode">
                        {{ $linkCode ? 'توليد كود جديد' : 'توليد كود الربط' }}
                    </x-filament::button>
                </div>
            </div>
        @endunless

        {{-- معلومات البوت --}}
        <div class="mt-6 rounded-2xl border border-gray-200 bg-slate-50 p-5 text-center text-sm text-slate-500">
            بوت المنصة يدعم: <b>/courses</b> · <b>/progress</b> · <b>/exams</b> · <b>/help</b>
        </div>
    </div>
</x-filament-panels::page>
