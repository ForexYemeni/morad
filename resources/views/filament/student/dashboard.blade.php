<x-filament-panels::page>
    <div dir="rtl" class="mv-student-page">
        {{-- ===== بانر الترحيب ===== --}}
        <div class="mv-player-hero mb-6" style="border-radius:20px">
            <div class="relative z-10 flex flex-wrap items-center justify-between gap-5">
                <div class="min-w-0 flex-1">
                    <div class="mv-meta-row mb-2">
                        <span class="mv-pill">Medvion · الطالب</span>
                        <span class="mv-pill">مسارك التدريبي</span>
                    </div>
                    <h2 class="text-2xl font-extrabold drop-shadow">
                        مرحباً {{ $this->userFirstName }} 👋
                    </h2>
                    <p class="mt-1.5 text-sm text-sky-100/85">
                        سعيدون بعودتك مجدداً — استمر في رحلتك التدريبية لتحقيق أهدافك المهنية.
                    </p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <a href="/student/my-courses" class="mv-btn mv-btn-teal">دوراتي</a>
                        <a href="/student/available-courses" class="mv-btn mv-btn-ghost"
                           style="background:rgba(255,255,255,.14);color:#e0f2fe;border-color:rgba(255,255,255,.25)">
                            استكشف دورات جديدة
                        </a>
                    </div>
                </div>
                <div class="mv-ring-wrap" title="متوسط إنجازك">
                    <svg class="mv-ring" viewBox="0 0 36 36" aria-hidden="true">
                        <defs>
                            <linearGradient id="mvDashRing" x1="0%" y1="0%" x2="100%" y2="0%">
                                <stop offset="0%" stop-color="#5eead4" />
                                <stop offset="100%" stop-color="#93c5fd" />
                            </linearGradient>
                        </defs>
                        <path class="mv-ring-bg" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                        <path class="mv-ring-bar"
                              stroke="url(#mvDashRing)"
                              stroke-dasharray="{{ $this->goals[2]['percent'] }}, 100"
                              d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                    </svg>
                    <span class="mv-ring-label">{{ $this->goals[2]['percent'] }}%</span>
                </div>
            </div>
        </div>

        {{-- ===== الإحصائيات ===== --}}
        @php
            $stats = $this->stats;
        @endphp
        <div class="mv-cards mb-6" style="grid-template-columns:repeat(auto-fit,minmax(200px,1fr))">
            <article class="mv-card" style="border-color:rgba(10,91,216,.2)">
                <div class="mv-card-body" style="display:flex;align-items:center;gap:.9rem;padding:1.15rem 1.25rem">
                    <span class="pub-stat-ico" style="width:48px;height:48px;border-radius:14px;background:rgba(10,91,216,.1);display:inline-flex;align-items:center;justify-content:center;font-size:1.3rem">📜</span>
                    <div>
                        <div style="font-size:1.55rem;font-weight:900;color:#0F2D4A;line-height:1.1">{{ $stats['certificates'] }}</div>
                        <div style="font-size:.8rem;font-weight:700;color:#64748b">الشهادات المكتسبة</div>
                    </div>
                </div>
            </article>

            <article class="mv-card" style="border-color:rgba(0,179,166,.25)">
                <div class="mv-card-body" style="display:flex;align-items:center;gap:.9rem;padding:1.15rem 1.25rem">
                    <span style="width:48px;height:48px;border-radius:14px;background:rgba(0,179,166,.12);display:inline-flex;align-items:center;justify-content:center;font-size:1.3rem">⏱️</span>
                    <div>
                        <div style="font-size:1.55rem;font-weight:900;color:#0F2D4A;line-height:1.1">{{ $stats['hours'] }} ساعة</div>
                        <div style="font-size:.8rem;font-weight:700;color:#64748b">ساعات التدريب</div>
                    </div>
                </div>
            </article>

            <article class="mv-card" style="border-color:rgba(0,179,166,.25)">
                <div class="mv-card-body" style="display:flex;align-items:center;gap:.9rem;padding:1.15rem 1.25rem">
                    <span style="width:48px;height:48px;border-radius:14px;background:rgba(0,179,166,.12);display:inline-flex;align-items:center;justify-content:center;font-size:1.3rem">✅</span>
                    <div>
                        <div style="font-size:1.55rem;font-weight:900;color:#0F2D4A;line-height:1.1">{{ $stats['completed'] }}</div>
                        <div style="font-size:.8rem;font-weight:700;color:#64748b">الدورات المكتملة</div>
                    </div>
                </div>
            </article>

            <article class="mv-card" style="border-color:rgba(10,91,216,.2)">
                <div class="mv-card-body" style="display:flex;align-items:center;gap:.9rem;padding:1.15rem 1.25rem">
                    <span style="width:48px;height:48px;border-radius:14px;background:rgba(10,91,216,.1);display:inline-flex;align-items:center;justify-content:center;font-size:1.3rem">▶️</span>
                    <div>
                        <div style="font-size:1.55rem;font-weight:900;color:#0F2D4A;line-height:1.1">{{ $stats['enrolled'] }}</div>
                        <div style="font-size:.8rem;font-weight:700;color:#64748b">الدورات المسجلة</div>
                    </div>
                </div>
            </article>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2 space-y-6">
                {{-- ===== الدورة الجارية ===== --}}
                <section class="mv-lesson-pane">
                    <div class="mv-lesson-pane-head">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="text-lg font-extrabold text-[#0F2D4A]">الدورة الجارية</h3>
                            <a href="/student/my-courses" class="mv-btn mv-btn-ghost" style="padding:.4rem .85rem;font-size:.8rem">
                                عرض الكل ←
                            </a>
                        </div>
                    </div>
                    <div class="mv-lesson-pane-body">
                        @if ($current = $this->currentCourse)
                            @php
            $course = $current['course'];
        @endphp
                            <div class="flex flex-wrap items-center gap-4">
                                <div style="width:96px;height:96px;border-radius:16px;background:linear-gradient(135deg,#0F2D4A,#0A5BD8 70%,#00B3A6);display:flex;align-items:center;justify-content:center;font-size:2rem;flex-shrink:0">
                                    📚
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="mv-meta-row mb-1">
                                        @if ($course->specialty)
                                            <span class="mv-pill mv-pill-blue">{{ $course->specialty->name }}</span>
                                        @endif
                                        <span class="mv-pill mv-pill-teal">جارية</span>
                                    </div>
                                    <h4 class="text-base font-extrabold text-[#0F2D4A]">{{ $course->title }}</h4>
                                    <div class="mt-2">
                                        <div class="flex items-center justify-between text-xs font-bold text-slate-500 mb-1">
                                            <span>مكتمل</span>
                                            <span dir="ltr">{{ $current['percent'] }}%</span>
                                        </div>
                                        <div class="h-2.5 w-full rounded-full bg-[rgba(10,91,216,.1)] overflow-hidden">
                                            <div class="h-full rounded-full transition-all duration-700"
                                                 style="width:{{ $current['percent'] }}%;background:linear-gradient(90deg,#0A5BD8,#00B3A6)"></div>
                                        </div>
                                    </div>
                                </div>
                                <a href="/student/course-player?courseId={{ $course->id }}"
                                   class="mv-btn mv-btn-primary">
                                    متابعة التعلم ←
                                </a>
                            </div>
                        @else
                            <div class="mv-empty" style="padding:2rem 1rem">
                                <div class="mv-empty-heart">💙</div>
                                <div class="font-extrabold text-[#0F2D4A] mb-1">لا توجد دورة جارية</div>
                                <div class="text-sm">اختر دورة من الدورات المتاحة وابدأ رحلتك.</div>
                                <a href="/student/available-courses" class="mv-btn mv-btn-primary" style="margin-top:.9rem">
                                    تصفح الدورات المتاحة
                                </a>
                            </div>
                        @endif
                    </div>
                </section>

                {{-- ===== دورات مقترحة ===== --}}
                <section class="mv-lesson-pane">
                    <div class="mv-lesson-pane-head">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="text-lg font-extrabold text-[#0F2D4A]">دورات مقترحة لك</h3>
                            <a href="/student/available-courses" class="mv-btn mv-btn-ghost" style="padding:.4rem .85rem;font-size:.8rem">
                                عرض الكل ←
                            </a>
                        </div>
                    </div>
                    <div class="mv-lesson-pane-body">
                        @php
            $recommended = $this->recommended;
        @endphp
                        @if ($recommended->isEmpty())
                            <div class="text-sm text-slate-500 text-center py-6">
                                أنت ملتحق بكل الدورات المتاحة حالياً — رائع! 🎉
                            </div>
                        @else
                            <div class="mv-cards" style="grid-template-columns:repeat(auto-fill,minmax(220px,1fr))">
                                @foreach ($recommended as $course)
                                    <article class="mv-card">
                                        <div class="mv-card-head" style="padding:.9rem 1rem .5rem">
                                            <div class="mv-meta-row mb-1">
                                                @if ($course->specialty)
                                                    <span class="mv-pill mv-pill-blue">{{ $course->specialty->name }}</span>
                                                @endif
                                            </div>
                                            <h4 style="font-size:.92rem;font-weight:800;color:#0F2D4A;line-height:1.45">
                                                {{ $course->title }}
                                            </h4>
                                        </div>
                                        <div class="mv-card-body" style="padding:.5rem 1rem 1rem">
                                            <div style="font-size:.78rem;color:#64748b;font-weight:700;margin-bottom:.7rem">
                                                ⏱ {{ $course->hours ?? '—' }} ساعة
                                                · {{ $course->type?->value === 'free' ? 'مجانية' : ($course->type?->label() ?? '') }}
                                            </div>
                                            <a href="/student/available-courses" class="mv-btn mv-btn-primary w-full justify-center" style="padding:.5rem;font-size:.82rem">
                                                عرض التفاصيل ←
                                            </a>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>
            </div>

            <div class="space-y-6">
                {{-- ===== أهداف التدريب ===== --}}
                <section class="mv-lesson-pane">
                    <div class="mv-lesson-pane-head">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="text-lg font-extrabold text-[#0F2D4A]">أهداف التدريب</h3>
                            <span class="mv-pill mv-pill-teal">تحديث الأهداف</span>
                        </div>
                    </div>
                    <div class="mv-lesson-pane-body space-y-4">
                        @foreach ($this->goals as $goal)
                            <div class="flex items-center gap-3">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2 mb-1.5">
                                        <span style="font-size:.86rem;font-weight:800;color:#0F2D4A">
                                            {{ $goal['icon'] }} {{ $goal['label'] }}
                                        </span>
                                        <span dir="ltr" style="font-size:.8rem;font-weight:900;color:#0A5BD8">
                                            {{ $goal['percent'] }}%
                                        </span>
                                    </div>
                                    <div class="h-2 w-full rounded-full bg-[rgba(10,91,216,.1)] overflow-hidden">
                                        <div class="h-full rounded-full"
                                             style="width:{{ $goal['percent'] }}%;background:linear-gradient(90deg,#0A5BD8,#00B3A6)"></div>
                                    </div>
                                    <div style="font-size:.72rem;color:#94a3b8;font-weight:700;margin-top:.3rem" dir="ltr">
                                        {{ $goal['done'] }} من {{ $goal['target'] }}
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>

                {{-- ===== النشاط الأخير ===== --}}
                <section class="mv-lesson-pane">
                    <div class="mv-lesson-pane-head">
                        <h3 class="text-lg font-extrabold text-[#0F2D4A]">النشاط الأخير</h3>
                    </div>
                    <div class="mv-lesson-pane-body">
                        @php
            $activity = $this->activity;
        @endphp
                        @if ($activity->isEmpty())
                            <div class="text-sm text-slate-500 text-center py-5">
                                لا يوجد نشاط بعد — ابدأ درساً ليظهر هنا.
                            </div>
                        @else
                            <ul class="list-none m-0 p-0 space-y-3">
                                @foreach ($activity as $row)
                                    @php
                                        $lesson = $row->lesson;
                                        $courseTitle = $lesson->module?->course?->title ?? 'دورة';
                                        $when = $row->completed_at ?? $row->last_viewed_at;
                                    @endphp
                                    <li class="flex items-start gap-3">
                                        <span style="width:36px;height:36px;border-radius:10px;flex-shrink:0;display:inline-flex;align-items:center;justify-content:center;font-size:.95rem;background:{{ $row->is_completed ? 'rgba(0,179,166,.14)' : 'rgba(10,91,216,.1)' }};">
                                            {{ $row->is_completed ? '✓' : '▶' }}
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <div style="font-size:.86rem;font-weight:800;color:#0F2D4A">
                                                {{ $row->is_completed ? 'أكملت درس' : 'شاهدت' }} «{{ $lesson->title }}»
                                            </div>
                                            <div style="font-size:.75rem;color:#94a3b8;font-weight:700">
                                                {{ $courseTitle }}
                                                @if ($when)
                                                    · {{ $when->diffForHumans() }}
                                                @endif
                                            </div>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-filament-panels::page>
