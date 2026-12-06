<x-filament-panels::page>
    <div class="mx-auto max-w-2xl"
         @if ($linkCode && ! $isLinked) wire:poll.3s="refreshState" @endif>
        {{-- حالة الربط --}}
        <div class="rounded-2xl border {{ $isLinked ? 'border-emerald-300 bg-emerald-50/70' : 'border-sky-300/70 bg-sky-50/60' }}
                p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <span class="inline-flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl
                            {{ $isLinked ? 'bg-emerald-500' : 'bg-[#229ED9]' }} shadow-md">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="white" class="h-7 w-7" aria-hidden="true">
                            <path d="M9.78 18.65l.28-4.23 7.68-6.92c.34-.31-.07-.46-.52-.19L7.74 13.3 3.64 12c-.88-.25-.89-.86.2-1.3l15.97-6.16c.73-.33 1.43.18 1.15 1.3l-2.72 12.81c-.19.91-.74 1.13-1.5.71L12.6 16.3l-1.99 1.93c-.23.23-.42.42-.83.42z"/>
                        </svg>
                    </span>
                    <div>
                        <h3 class="text-lg font-extrabold text-slate-800">
                            @if ($isLinked)
                                حسابك مرتبط ✓
                            @elseif ($botReady)
                                اربط حسابك ببوت تيليجرام
                            @elseif ($botConfigured)
                                البوت قيد الإعداد
                            @else
                                ربط حساب تيليجرام
                            @endif
                        </h3>
                        <p class="text-sm text-slate-500">
                            @if ($isLinked)
                                {{ $linkedUsername ? '@' . $linkedUsername : 'مرتبط حالياً' }} — ستصلك إشعارات الدورات والاختبارات.
                            @elseif ($botReady)
                                افتح البوت بنقرة واحدة — سيرد عليك البوت فوراً بتأكيد الربط.
                            @elseif ($botConfigured)
                                التوكن محفوظ لكن الويب هوك غير مُفعَّل — اتصل بالإدارة.
                            @else
                                سيتم تفعيل البوت من الإدارة قريباً.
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
            @if (! $botConfigured)
                <div class="mt-6 rounded-2xl border border-amber-300 bg-amber-50/80 p-6 text-center shadow-sm">
                    <p class="font-bold text-amber-800">البوت غير مُفعَّل بعد</p>
                    <p class="mt-1 text-sm text-amber-700">
                        تتم إعدادات البوت من حساب الإدارة — عُد لاحقاً لتفعيل الربط.
                    </p>
                </div>
            @elseif (! $botReady)
                <div class="mt-6 rounded-2xl border border-rose-300 bg-rose-50/80 p-6 text-center shadow-sm">
                    <p class="font-bold text-rose-800">الربط غير جاهز فنياً</p>
                    <p class="mt-1 text-sm text-rose-700">
                        التوكن محفوظ لكن الويب هوك غير مُسجَّل لدى تيليجرام —
                        لن تستطيع أنت أو الطلاب الربط حتى تُفعَّل من الإدارة.
                    </p>
                </div>
            @else
                <div class="mt-6 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                    <h4 class="font-bold text-slate-700">طريقة الربط (بنقرة واحدة):</h4>
                    <ol class="mt-3 list-decimal space-y-2 pr-5 text-sm text-slate-600">
                        <li>اضغط زر «فتح تيليجرام» بالأسفل</li>
                        <li>اضغط <b>Start</b> في البوت — يصل الكود تلقائياً</li>
                        <li>البوت يرد بتأكيد الربط — تتحدث الصفحة تلقائياً ✓</li>
                    </ol>

                    @if ($linkCode)
                        <div class="mt-5 rounded-xl bg-slate-900 p-6 text-center">
                            <div class="text-xs text-blue-400">كود الربط</div>
                            <div class="mt-2 font-mono text-4xl font-black tracking-[0.3em] text-white">
                                {{ $linkCode }}
                            </div>
                            <div class="mt-2 text-xs text-slate-400">
                                ينتهي عند {{ $codeExpiresAt }} — الصفحة تتحدث تلقائياً
                            </div>
                        </div>
                    @endif

                    <div class="mt-5 flex flex-wrap gap-3">
                        @if ($linkCode && $deepLink)
                            <a href="{{ $deepLink }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="inline-flex items-center gap-2 rounded-lg bg-[#229ED9] px-5 py-2.5
                                      font-bold text-white shadow-md transition hover:bg-[#1B8AC4]
                                      focus:outline-none focus:ring-2 focus:ring-[#229ED9]/50">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-5 w-5" aria-hidden="true">
                                    <path d="M9.78 18.65l.28-4.23 7.68-6.92c.34-.31-.07-.46-.52-.19L7.74 13.3 3.64 12c-.88-.25-.89-.86.2-1.3l15.97-6.16c.73-.33 1.43.18 1.15 1.3l-2.72 12.81c-.19.91-.74 1.13-1.5.71L12.6 16.3l-1.99 1.93c-.23.23-.42.42-.83.42z"/>
                                </svg>
                                فتح تيليجرام وإرسال الكود
                            </a>
                        @elseif ($botUsername)
                            <a href="https://t.me/{{ $botUsername }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="inline-flex items-center gap-2 rounded-lg bg-[#229ED9] px-5 py-2.5
                                      font-bold text-white shadow-md transition hover:bg-[#1B8AC4]">
                                فتح البوت في تيليجرام
                            </a>
                        @endif

                        <x-filament::button color="warning" icon="heroicon-o-key" wire:click="generateCode">
                            {{ $linkCode ? 'توليد كود جديد' : 'توليد كود الربط' }}
                        </x-filament::button>
                    </div>

                    @if ($linkCode)
                        <div class="mt-4 flex items-center justify-center gap-2 text-xs text-slate-400">
                            <span class="inline-block h-2 w-2 animate-pulse rounded-full bg-emerald-400"></span>
                            بانتظار الربط من تيليجرام…
                        </div>
                    @endif
                </div>
            @endif
        @endunless

        {{-- معلومات البوت --}}
        <div class="mt-6 rounded-2xl border border-gray-200 bg-slate-50 p-5 text-center text-sm text-slate-500">
            @if ($botUsername)
                البوت:
                <a href="https://t.me/{{ $botUsername }}" target="_blank" rel="noopener noreferrer"
                   class="font-bold text-[#229ED9] hover:underline" dir="ltr">@{{ $botUsername }}</a>
                <span class="mx-2">·</span>
            @endif
            الأوامر: <b>/courses</b> · <b>/progress</b> · <b>/exams</b> · <b>/help</b>
        </div>
    </div>
</x-filament-panels::page>
