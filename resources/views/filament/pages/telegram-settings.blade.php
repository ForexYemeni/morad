<x-filament-panels::page>
    <div class="mx-auto max-w-3xl space-y-6">
        @php
            $ready = $status['ready'] ?? false;
            $tokenOk = $status['token_ok'] ?? false;
            $hookHealthy = $status['webhook_healthy'] ?? false;
            $hookErr = $status['webhook']['last_error'] ?? null;
            $pending = (int) ($status['webhook']['pending'] ?? 0);
            $errDate = $status['webhook']['last_error_date'] ?? null;
            $errDateText = $errDate ? date('Y-m-d H:i:s', (int) $errDate) : null;
        @endphp

        {{-- شريط الحالة الحقيقي --}}
        <div class="rounded-2xl border {{ $ready ? 'border-emerald-300 bg-emerald-50/70' : ($isConfigured ? 'border-amber-300 bg-amber-50/70' : 'border-slate-300 bg-slate-50') }}
                p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <span class="inline-flex h-12 w-12 items-center justify-center rounded-xl
                            {{ $ready ? 'bg-emerald-500' : ($isConfigured ? 'bg-[#229ED9]' : 'bg-slate-400') }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="white" class="h-6 w-6" aria-hidden="true">
                            <path d="M9.78 18.65l.28-4.23 7.68-6.92c.34-.31-.07-.46-.52-.19L7.74 13.3 3.64 12c-.88-.25-.89-.86.2-1.3l15.97-6.16c.73-.33 1.43.18 1.15 1.3l-2.72 12.81c-.19.91-.74 1.13-1.5.71L12.6 16.3l-1.99 1.93c-.23.23-.42.42-.83.42z"/>
                        </svg>
                    </span>
                    <div>
                        <h3 class="text-lg font-extrabold text-slate-800">
                            @if ($ready)
                                ✅ البوت مُفعَّل وجاهز للربط الحقيقي
                            @elseif ($isConfigured)
                                ⚠️ التوكن محفوظ — لكن الربط غير مُفعَّل
                            @else
                                إعداد بوت تيليجرام
                            @endif
                        </h3>
                        <p class="text-sm text-slate-500">
                            @if ($botUsername)
                                <span dir="ltr" class="font-mono">@{{ $botUsername }}</span> ·
                            @endif
                            حسابات مرتبطة: <b>{{ $linkedCount }}</b>
                            @if ($isConfigured && ! $ready)
                                — اضغط «تفعيل كامل» لتفعيل الربط فعلياً
                            @endif
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    <x-filament::button color="success" icon="heroicon-o-bolt" wire:click="activate">
                        تفعيل كامل
                    </x-filament::button>
                    <x-filament::button color="info" icon="heroicon-o-signal" wire:click="selfTest">
                        اختبار الاستقبال
                    </x-filament::button>
                    <x-filament::button color="gray" icon="heroicon-o-arrow-path" wire:click="refresh">
                        تحديث الحالة
                    </x-filament::button>
                </div>
            </div>

            {{-- قائمة تحقق حقيقية --}}
            <div class="mt-4 space-y-1.5 rounded-xl bg-white/70 p-4 text-sm">
                <div class="flex items-center gap-2">
                    <span>{{ $tokenOk ? '✅' : ($isConfigured ? '❌' : '⬜') }}</span>
                    <span>التوكن يعمل مع تيليجرام (getMe)</span>
                </div>
                <div class="flex items-center gap-2">
                    <span>{{ $hookHealthy ? '✅' : ($isConfigured ? '❌' : '⬜') }}</span>
                    <span>الويب هوك مُفعَّل ويستقبل رسائل الربط</span>
                </div>
                @if (($status['webhook_url_expected'] ?? '') !== '')
                    <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                        <span>الرابط:</span>
                        <code dir="ltr" class="rounded bg-slate-100 px-1.5 py-0.5 font-mono">{{ $status['webhook_url_expected'] }}</code>
                    </div>
                @endif
                <div class="flex items-center gap-2">
                    <span>{{ $pending > 0 ? '⚠️' : '✅' }}</span>
                    <span>رسائل معلّقة لدى تيليجرام: <b>{{ $pending }}</b>
                        @if ($pending > 0)
                            — تعني أن البوت لا يستجيب أو الموقع متأخر
                        @endif
                    </span>
                </div>
                @if ($hookErr)
                    <div class="mt-2 rounded-lg bg-rose-50 px-3 py-2 text-xs text-rose-700">
                        آخر خطأ من تيليجرام: <b>{{ $hookErr }}</b>
                        @if ($errDateText)
                            <span class="opacity-70">({{ $errDateText }})</span>
                        @endif
                        — عادةً يعني أن الموقع لا يستجيب أو الرابط خاطئ أو السر غير مطابق.
                    </div>
                @endif
            </div>
        </div>

        {{-- النموذج --}}
        {{ $this->form }}

        {{-- خطوات --}}
        <div class="rounded-2xl border border-gray-200 bg-slate-50 p-5 text-sm text-slate-600">
            <h4 class="mb-2 font-bold text-slate-700">خطوات التشغيل (مرة واحدة):</h4>
            <ol class="list-decimal space-y-1 pr-5">
                <li>افتح <b>@BotFather</b> → <code class="rounded bg-white px-1">/newbot</code> → انسخ التوكن</li>
                <li>الصق التوكن بالأسفل (يُحفظ تلقائياً)</li>
                <li>اضغط <b>تفعيل كامل</b> — يتحقق من التوكن ويُسجّل الويب هوك على نطاق هذا الموقع</li>
                <li>اضغط <b>اختبار الاستقبال</b> — يتأكد أن الموقع فعلاً يستقبل رسائل تيليجرام</li>
                <li>تأكد أن كل علامة ✅ خضراء و«رسائل معلّقة = 0»</li>
                <li>الآن يستطيع الطلاب الربط بنقرة واحدة من صفحة «ربط تيليجرام»</li>
            </ol>
        </div>
    </div>
</x-filament-panels::page>
