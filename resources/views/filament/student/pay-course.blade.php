<x-filament-panels::page>
    @unless ($course)
        {{-- قسم الدفعات بدون دورة محددة — اختر دورة مدفوعة --}}
        <div class="mx-auto max-w-3xl">
            <div class="mb-5 rounded-2xl border border-blue-200/60 bg-gradient-to-b from-blue-50/70 to-white p-5 shadow-sm">
                <h2 class="text-lg font-extrabold text-slate-800">اختر دورة مدفوعة للدفع</h2>
                <p class="mt-1 text-sm text-slate-500">
                    اختر الدورة التي تريد الالتحاق بها، ثم حوّل المبلغ وأرفق الإيصال.
                </p>
            </div>

            @if (empty($payableCourses))
                <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-center">
                    <h3 class="font-extrabold text-amber-900">لا توجد دورات مدفوعة متاحة حالياً</h3>
                    <p class="mt-1 text-sm text-amber-800">
                        تصفّح الدورات المتاحة — الدورات المجانية التحق بها مباشرة بدون دفع.
                    </p>
                    <a href="/student/available-courses"
                       class="mt-4 inline-flex items-center gap-2 rounded-lg bg-blue-600 px-5 py-2.5
                              font-bold text-white shadow hover:bg-blue-700">
                        تصفّح الدورات المتاحة
                    </a>
                </div>
            @else
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($payableCourses as $pc)
                        <a href="/student/pay-course?courseId={{ $pc['id'] }}"
                           class="group rounded-2xl border border-gray-200 bg-white p-5 shadow-sm
                                  transition hover:border-blue-400 hover:shadow-md">
                            <div class="text-xs font-bold text-blue-600">دورة مدفوعة</div>
                            <h3 class="mt-1 font-extrabold text-slate-800 group-hover:text-blue-700">
                                {{ $pc['title'] }}
                            </h3>
                            <div class="mt-3 flex items-center justify-between">
                                <b class="text-lg text-blue-700" dir="ltr">
                                    {{ number_format((float) $pc['price'], 0) }} ر.ي
                                </b>
                                <span class="rounded-lg bg-blue-50 px-3 py-1.5 text-sm font-bold text-blue-700">
                                    💳 الدفع
                                </span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    @else
        <div class="mb-6 rounded-2xl border border-blue-200/60 bg-gradient-to-r from-blue-50 via-white to-teal-50 p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="text-xs font-bold text-blue-600">دورة مدفوعة</div>
                    <h2 class="text-xl font-extrabold text-slate-800">{{ $course->title }}</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        المبلغ المطلوب:
                        <b class="text-blue-700" dir="ltr">{{ number_format((float) $course->price, 0) }} ر.ي</b>
                    </p>
                </div>
                <div class="text-left">
                    @if ($existingPayment)
                        <span @class([
                            'rounded-full px-4 py-1.5 text-sm font-bold',
                            'bg-amber-100 text-amber-700' => $existingPayment->status->value === 'pending',
                            'bg-emerald-100 text-emerald-700' => $existingPayment->status->value === 'approved',
                            'bg-rose-100 text-rose-700' => $existingPayment->status->value === 'rejected',
                        ])>
                            الدفعة: {{ $existingPayment->status->label() }}
                        </span>
                    @endif
                </div>
            </div>
        </div>

        @php($wallets = $this->wallets)

        @if ($wallets->isEmpty())
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-center">
                <div class="text-3xl">👛</div>
                <h3 class="mt-2 font-extrabold text-amber-900">لم تُضف محافظ الدفع بعد</h3>
                <p class="mt-1 text-sm text-amber-800">تواصل مع الإدارة للاستعلام عن طرق الدفع المتاحة.</p>
            </div>
        @elseif ($existingPayment && $existingPayment->status->value !== 'rejected')
            <div class="rounded-2xl border p-6
                {{ $existingPayment->status->value === 'approved'
                    ? 'border-emerald-200 bg-emerald-50'
                    : 'border-amber-200 bg-amber-50' }}">
                <h3 class="font-extrabold">
                    @if ($existingPayment->status->value === 'approved')
                        ✅ تم اعتماد دفتك — يمكنك فتح الدورة الآن
                    @else
                        ⏳ إيصالك قيد المراجعة
                    @endif
                </h3>
                <p class="mt-2 text-sm">
                    @if ($existingPayment->status->value === 'approved')
                        <a class="underline font-bold" href="/student/course-player?courseId={{ $course->id }}">الذهاب إلى الدورة ←</a>
                    @else
                        ستُفتح الدورة تلقائياً بعد اعتماد الإدارة للإيصال.
                    @endif
                </p>
                @if ($existingPayment->review_note)
                    <p class="mt-2 text-sm text-slate-600">ملاحظة المراجعة: {{ $existingPayment->review_note }}</p>
                @endif
            </div>
        @else
            <div class="grid gap-6 lg:grid-cols-2">
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-lg font-extrabold text-slate-800">خطوات الدفع</h3>
                    <ol class="space-y-3 text-sm text-slate-700">
                        @foreach ($wallets as $i => $wallet)
                            <li class="rounded-xl border border-blue-100 bg-blue-50/60 p-3">
                                <b>{{ $i + 1 }}. حوّل إلى:</b>
                                {{ $wallet->name }}
                                @if ($wallet->provider)
                                    <span class="text-slate-500">({{ $wallet->provider }})</span>
                                @endif
                                <div class="mt-1 font-mono text-base font-bold text-blue-800" dir="ltr">{{ $wallet->number }}</div>
                                <div class="mt-1 text-xs text-slate-500">
                                    المبلغ: <b dir="ltr">{{ number_format((float) $course->price, 0) }} ر.ي</b>
                                </div>
                            </li>
                        @endforeach
                        <li class="rounded-xl border border-teal-100 bg-teal-50 p-3">
                            <b>{{ $wallets->count() + 1 }}.</b> أرفق صورة الإيصال أدناه وأرسلها للمراجعة.
                        </li>
                    </ol>
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-lg font-extrabold text-slate-800">رفع الإيصال</h3>
                    <form wire:submit="submitPayment">
                        {{ $this->form }}
                        <div class="mt-4">
                            <x-filament::button type="submit" color="success" icon="heroicon-o-paper-airplane" class="w-full">
                                إرسال الإيصال للمراجعة
                            </x-filament::button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endif
</x-filament-panels::page>
