<x-filament-panels::page>
    @if ($record)
        <div class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                <h3 class="mb-4 text-lg font-extrabold text-slate-800">تفاصيل الدفعة</h3>
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">الطالب</dt>
                        <dd class="font-bold text-slate-800">{{ $record->user?->name }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">البريد</dt>
                        <dd class="font-mono text-xs" dir="ltr">{{ $record->user?->email }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">الدورة</dt>
                        <dd class="font-bold text-slate-800">{{ $record->course?->title }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">المبلغ</dt>
                        <dd class="font-extrabold text-blue-700" dir="ltr">{{ number_format((float) $record->amount, 0) }} ر.ي</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">المحفظة</dt>
                        <dd class="font-bold">
                            {{ $record->wallet?->name ?? '—' }}
                            @if ($record->wallet?->number)
                                <span class="block font-mono text-xs text-slate-500" dir="ltr">{{ $record->wallet->number }}</span>
                            @endif
                        </dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">الحالة</dt>
                        <dd>
                            <span @class([
                                'rounded-full px-3 py-1 text-xs font-bold',
                                'bg-amber-100 text-amber-700' => $record->status->value === 'pending',
                                'bg-emerald-100 text-emerald-700' => $record->status->value === 'approved',
                                'bg-rose-100 text-rose-700' => $record->status->value === 'rejected',
                            ])>{{ $record->status->label() }}</span>
                        </dd>
                    </div>
                    @if ($record->notes)
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">ملاحظات الطالب</dt>
                            <dd class="text-left text-slate-700">{{ $record->notes }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">أُرسلت</dt>
                        <dd>{{ $record->created_at?->format('Y/m/d H:i') }}</dd>
                    </div>
                </dl>

                @if ($record->status->value === 'pending')
                    <div class="mt-6 space-y-3">
                        <textarea wire:model="reviewNote"
                                  rows="2"
                                  class="w-full rounded-xl border border-gray-200 p-3 text-sm focus:border-blue-500 focus:outline-none"
                                  placeholder="ملاحظة مراجعة (اختياري)…"></textarea>
                        <div class="flex flex-wrap gap-3">
                            <button type="button" wire:click="approve"
                                    class="rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-emerald-700">
                                ✅ اعتماد الدفعة وفتح الدورة
                            </button>
                            <button type="button" wire:click="reject"
                                    class="rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-rose-700">
                                ❌ رفض الدفعة
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                <h3 class="mb-4 text-lg font-extrabold text-slate-800">إيصال التحويل</h3>
                @if ($receiptUrl())
                    <img src="{{ $receiptUrl() }}" alt="إيصال التحويل"
                         class="w-full rounded-xl border border-gray-100 object-contain"
                         style="max-height:480px" />
                    <a href="{{ $receiptUrl() }}" target="_blank" rel="noopener"
                       class="mt-3 inline-block text-sm font-bold text-blue-600 underline">
                        فتح الإيصال بحجم كامل ←
                    </a>
                @else
                    <div class="rounded-xl bg-gray-50 p-8 text-center text-sm text-slate-500">
                        ملف الإيصال غير موجود
                    </div>
                @endif
            </div>
        </div>
    @endif
</x-filament-panels::page>
