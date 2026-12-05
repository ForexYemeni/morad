<x-filament-panels::page>
    @if ($exam)
        {{-- رأس الاختبار + المؤقّت --}}
        <div @unless($submitted) wire:poll.1s="tick" @endunless
             class="mb-6 rounded-2xl border border-amber-300/60 bg-gradient-to-r from-amber-50 via-white to-amber-50/50 p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl font-extrabold text-slate-800">
                        {{ $exam->title }}
                        @if ($exam->is_final)
                            <span class="mr-2 rounded-full bg-amber-500 px-3 py-1 text-xs font-bold text-white">اختبار نهائي</span>
                        @endif
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        الدورة: {{ $exam->course?->title }} ·
                        النجاح من {{ $exam->pass_score }}% ·
                        المحاولة {{ $attempt?->id ? 'الحالية' : '—' }}
                    </p>
                </div>

                @unless($submitted)
                    <div class="text-center">
                        <div class="rounded-xl bg-slate-900 px-6 py-3 font-mono text-3xl font-bold text-amber-400 shadow-lg"
                             id="exam-timer"
                             data-seconds="{{ $secondsLeft }}">
                            {{ sprintf('%02d:%02d', intdiv(max(0, $secondsLeft), 60), max(0, $secondsLeft) % 60) }}
                        </div>
                        <span class="mt-1 block text-xs text-slate-500">الوقت المتبقي</span>
                    </div>
                @endunless
            </div>
        </div>

        @if ($submitted && $result)
            {{-- بطاقة النتيجة --}}
            <div class="rounded-2xl border p-8 text-center shadow-sm {{ $result['passed'] ? 'border-emerald-300 bg-emerald-50' : 'border-rose-300 bg-rose-50' }}">
                <div class="text-6xl">{{ $result['passed'] ? '🎉' : '📕' }}</div>
                <h3 class="mt-3 text-2xl font-extrabold {{ $result['passed'] ? 'text-emerald-700' : 'text-rose-700' }}">
                    {{ $result['passed'] ? 'أحسنت! لقد نجحت' : 'لم تحقق درجة النجاح' }}
                </h3>
                <div class="mt-4 text-5xl font-black {{ $result['passed'] ? 'text-emerald-600' : 'text-rose-600' }}">
                    {{ $result['percentage'] }}%
                </div>
                <p class="mt-2 text-slate-600">
                    النقاط: {{ $result['score'] }} من {{ $result['total'] }}
                    · المطلوب: {{ $exam->pass_score }}%
                </p>

                {{-- مراجعة الإجابات --}}
                <div class="mt-6 text-right">
                    <h4 class="mb-3 text-right font-bold text-slate-700">مراجعة الإجابات:</h4>
                    @foreach ($exam->questions as $i => $q)
                        @php
                            $g = $result['grading'][$q->id] ?? null;
                        @endphp
                        <div class="mb-3 rounded-xl border p-4 text-right {{ ($g['correct'] ?? false) ? 'border-emerald-200 bg-emerald-50/60' : 'border-rose-200 bg-rose-50/60' }}">
                            <div class="font-bold text-slate-800">{{ $i + 1 }}. {{ $q->question }}</div>
                            <div class="mt-2 text-sm">
                                <span class="text-slate-500">إجابتك:</span>
                                <span class="font-bold {{ ($g['correct'] ?? false) ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ is_array($g['given'] ?? null) ? implode('، ', $g['given']) : ($g['given'] ?? '—') }}
                                </span>
                            </div>
                            @unless ($g['correct'] ?? false)
                                <div class="mt-1 text-sm">
                                    <span class="text-slate-500">الإجابة الصحيحة:</span>
                                    <span class="font-bold text-emerald-600">{{ $g['expected'] ?? '—' }}</span>
                                </div>
                            @endunless
                        </div>
                    @endforeach
                </div>

                <a href="{{ route('filament.student.pages.my-exams') }}" class="mt-4 inline-block">
                    <x-filament::button color="gray" icon="heroicon-o-arrow-left">العودة للاختبارات</x-filament::button>
                </a>
            </div>
        @else
            {{-- نموذج الأسئلة --}}
            <form wire:submit="submitFromForm">
                {{ $this->form }}

                <div class="mt-6 flex justify-start gap-3">
                    <x-filament::button type="submit" color="warning" icon="heroicon-o-paper-airplane">
                        تسليم الاختبار
                    </x-filament::button>
                    <span class="self-center text-xs text-slate-400">
                        سيتم التصحيح تلقائياً فور التسليم
                    </span>
                </div>
            </form>
        @endif
    @endif

    {{-- سكريبت المؤقّت --}}
    @unless($submitted)
        @push('scripts')
            <script>
                (function () {
                    const el = document.getElementById('exam-timer');
                    if (!el) return;
                    let s = parseInt(el.dataset.seconds || '0', 10);
                    setInterval(function () {
                        if (s <= 0) return;
                        s--;
                        const m = Math.floor(s / 60);
                        const sec = s % 60;
                        el.textContent = String(m).padStart(2, '0') + ':' + String(sec).padStart(2, '0');
                    }, 1000);
                })();
            </script>
        @endpush
    @endunless
</x-filament-panels::page>
