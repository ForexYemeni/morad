<x-filament-panels::page>
    <div class="mx-auto max-w-3xl space-y-6">
        {{-- شريط حالة علوي --}}
        <div class="rounded-2xl border {{ $isConfigured ? 'border-emerald-300 bg-emerald-50/70' : 'border-amber-300 bg-amber-50/70' }}
                p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <span class="inline-flex h-12 w-12 items-center justify-center rounded-xl
                            {{ $isConfigured ? 'bg-[#229ED9]' : 'bg-slate-300' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="white" class="h-6 w-6" aria-hidden="true">
                            <path d="M9.78 18.65l.28-4.23 7.68-6.92c.34-.31-.07-.46-.52-.19L7.74 13.3 3.64 12c-.88-.25-.89-.86.2-1.3l15.97-6.16c.73-.33 1.43.18 1.15 1.3l-2.72 12.81c-.19.91-.74 1.13-1.5.71L12.6 16.3l-1.99 1.93c-.23.23-.42.42-.83.42z"/>
                        </svg>
                    </span>
                    <div>
                        <h3 class="text-lg font-extrabold text-slate-800">
                            {{ $isConfigured ? 'البوت مُعد وجاهز' : 'إعداد بوت تيليجرام' }}
                        </h3>
                        <p class="text-sm text-slate-500">
                            @if ($isConfigured)
                                @if ($botUsername)
                                    <span dir="ltr" class="font-mono">@{{ $botUsername }}</span> ·
                                @endif
                                حسابات مرتبطة: <b>{{ $linkedCount }}</b>
                            @else
                                أدخل توكن البوت من @BotFather لتفعيل ربط الطلاب والإشعارات.
                            @endif
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    <x-filament::button color="info" icon="heroicon-o-signal" wire:click="testConnection">
                        فحص الاتصال
                    </x-filament::button>
                    <x-filament::button color="success" icon="heroicon-o-link" wire:click="registerWebhook"
                            :disabled="! $isConfigured">
                        تسجيل الويب هوك
                    </x-filament::button>
                </div>
            </div>
        </div>

        {{-- النموذج --}}
        {{ $this->form }}

        {{-- خطوات التشغيل --}}
        <div class="rounded-2xl border border-gray-200 bg-slate-50 p-5 text-sm text-slate-600">
            <h4 class="mb-2 font-bold text-slate-700">خطوات التشغيل الكامل:</h4>
            <ol class="list-decimal space-y-1 pr-5">
                <li>افتح <b>@BotFather</b> في تيليجرام → <code class="rounded bg-white px-1">/newbot</code> → انسخ التوكن</li>
                <li>الصق التوكن بالأسفل (يُحفظ تلقائياً)</li>
                <li>اضغط <b>فحص الاتصال</b> للتحقق</li>
                <li>اضغط <b>تسجيل الويب هوك</b> لتفعيل استقبال رسائل الربط</li>
                <li>سيظهر للطلاب رابط «فتح تيليجرام» مباشرة — ربط بنقرة واحدة ✅</li>
            </ol>
        </div>
    </div>
</x-filament-panels::page>
