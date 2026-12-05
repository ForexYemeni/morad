<x-filament-panels::page>
    <div dir="rtl" class="mv-student-page">
        <div class="mb-5">
            <div class="mv-section-kicker">
                <span aria-hidden="true">♥</span>
                Medvion · مساري التعليمي
            </div>
            <h2 class="mv-section-title">دوراتي</h2>
            <p class="text-sm text-slate-500">تابع وحداتك ودروسك المكتملة مع نسبة إنجاز لحظية.</p>
        </div>

        @php
            $enrollments = $this->enrollments;
        @endphp

        @if ($enrollments->isEmpty())
            <div class="mv-empty">
                <div class="mv-empty-heart">💙</div>
                <div class="text-lg font-extrabold text-[#0f2a5c] mb-1">لا توجد دورات بعد</div>
                <div class="text-sm">ابدأ من <strong>الدورات المتاحة</strong> واطلب الالتحاق لتنطلق رحلتك.</div>
            </div>
        @else
            <div class="mv-cards">
                @foreach ($enrollments as $row)
                    @php
                        $enrollment = $row['enrollment'];
                        $course = $enrollment->course;
                        $percent = $row['percent'];
                        $moduleCount = $course->modules()->count();
                        $lessonCount = \App\Models\Lesson::whereIn('module_id', $course->modules()->select('id'))->count();
                        $initials = mb_substr((string) ($course->instructor?->name ?? 'م'), 0, 1);
                    @endphp

                    <article class="mv-card">
                        <div class="mv-card-head">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <div class="mv-meta-row mb-2">
                                        @if ($course->specialty)
                                            <span class="mv-pill mv-pill-blue">{{ $course->specialty->name }}</span>
                                        @endif
                                        <span class="mv-pill mv-pill-teal">{{ $moduleCount }} وحدة</span>
                                        <span class="mv-pill mv-pill-slate">{{ $lessonCount }} درس</span>
                                    </div>
                                    <h3 class="text-lg font-extrabold text-[#0f2a5c] leading-snug">
                                        {{ $course->title }}
                                    </h3>
                                    @if ($course->short_description)
                                        <p class="mt-1.5 text-sm text-slate-500 line-clamp-2">
                                            {{ $course->short_description }}
                                        </p>
                                    @endif
                                </div>

                                <div class="mv-ring-wrap" title="نسبة الإنجاز">
                                    <svg class="mv-ring" viewBox="0 0 36 36" aria-hidden="true">
                                        <defs>
                                            <linearGradient id="mvRingGrad{{ $course->id }}" x1="0%" y1="0%" x2="100%" y2="0%">
                                                <stop offset="0%" stop-color="#2563eb" />
                                                <stop offset="100%" stop-color="#0d9488" />
                                            </linearGradient>
                                        </defs>
                                        <path class="mv-ring-bg" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                                        <path class="mv-ring-bar"
                                              stroke="url(#mvRingGrad{{ $course->id }})"
                                              stroke-dasharray="{{ $percent }}, 100"
                                              d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                                    </svg>
                                    <span class="mv-ring-label">{{ $percent }}%</span>
                                </div>
                            </div>
                        </div>

                        <div class="mv-card-body">
                            <div class="flex items-center justify-between gap-3 mb-4">
                                <div class="mv-instructor">
                                    <span class="mv-instructor-av">{{ $initials }}</span>
                                    <span>{{ $course->instructor?->name ?? 'مدرب Medvion' }}</span>
                                </div>

                                <span class="mv-pill {{ $enrollment->status->value === 'completed' ? 'mv-pill-emerald' : 'mv-pill-blue' }}">
                                    {{ $enrollment->status->label() }}
                                </span>
                            </div>

                            <div class="mb-4">
                                <div class="flex items-center justify-between text-xs font-bold text-slate-500 mb-1.5">
                                    <span>نسبة الإنجاز</span>
                                    <span dir="ltr">{{ $percent }}%</span>
                                </div>
                                <div class="h-2.5 w-full rounded-full bg-[rgba(37,99,235,0.1)] overflow-hidden">
                                    <div class="h-full rounded-full transition-all duration-700"
                                         style="width: {{ $percent }}%; background: linear-gradient(90deg, #2563eb, #0d9488);"></div>
                                </div>
                            </div>

                            <a href="/student/course-player?courseId={{ $course->id }}"
                               class="mv-btn mv-btn-primary w-full justify-center">
                                <x-filament::icon icon="heroicon-m-play" class="h-4 w-4" />
                                @if ($percent >= 100)
                                    مراجعة الدروس
                                @elseif ($percent > 0)
                                    متابعة الدروس
                                @else
                                    ابدأ الدروس
                                @endif
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-panels::page>
