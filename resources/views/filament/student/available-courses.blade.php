<x-filament-panels::page>
    <div dir="rtl" class="mv-student-page">
        <div class="mb-5">
            <div class="mv-section-kicker">
                <span aria-hidden="true">♥</span>
                Medvion · اكتشف · التحق · تعلّم
            </div>
            <h2 class="mv-section-title">الدورات المتاحة</h2>
            <p class="text-sm text-slate-500">اختر تخصصك واطلب الالتحاق بدورات التدريب الصحي الرقمي.</p>
        </div>

        @php
            $specialties = $this->specialties;
        @endphp

        @if ($specialties->isNotEmpty())
            <div class="mv-chips mb-6">
                <button type="button"
                        class="mv-chip {{ $specialtyFilter === null ? 'is-active' : '' }}"
                        wire:click="setSpecialtyFilter(null)">
                    الكل
                </button>
                @foreach ($specialties as $specialty)
                    <button type="button"
                            class="mv-chip {{ (int) $specialtyFilter === (int) $specialty->id ? 'is-active' : '' }}"
                            wire:click="setSpecialtyFilter({{ $specialty->id }})">
                        {{ $specialty->name }}
                    </button>
                @endforeach
            </div>
        @endif

        @php
            $courses = $this->courses;
        @endphp

        @if ($courses->isEmpty())
            <div class="mv-empty">
                <div class="mv-empty-heart">💙</div>
                <div class="text-lg font-extrabold text-[#0F2D4A] mb-1">لا توجد دورات متاحة</div>
                <div class="text-sm">جرّب تخصصاً آخر أو عد لاحقاً — تُضاف دورات جديدة باستمرار.</div>
            </div>
        @else
            <div class="mv-cards">
                @foreach ($courses as $course)
                    @php
                        $enrollment = $course->my_enrollment;
                        $lessonCount = \App\Models\Lesson::whereIn('module_id', $course->modules()->select('id'))->count();
                        $initials = mb_substr((string) ($course->instructor?->name ?? 'م'), 0, 1);
                        $isFree = $course->type?->value === 'free';
                    @endphp

                    <article class="mv-card">
                        <div class="mv-card-head">
                            <div class="mv-meta-row mb-2">
                                @if ($course->specialty)
                                    <span class="mv-pill mv-pill-blue">{{ $course->specialty->name }}</span>
                                @endif
                                @if ($course->level)
                                    <span class="mv-pill mv-pill-teal">{{ $course->level->name }}</span>
                                @endif
                                <span class="mv-pill {{ $isFree ? 'mv-pill-emerald' : 'mv-pill-amber' }}">
                                    {{ $course->type?->label() ?? 'دورة' }}
                                </span>
                            </div>

                            <h3 class="text-lg font-extrabold text-[#0F2D4A] leading-snug">
                                {{ $course->title }}
                            </h3>

                            @if ($course->short_description)
                                <p class="mt-1.5 text-sm text-slate-500 line-clamp-2">
                                    {{ $course->short_description }}
                                </p>
                            @endif
                        </div>

                        <div class="mv-card-body">
                            <div class="mv-meta-row mb-3">
                                <span class="mv-pill mv-pill-slate">{{ $course->hours ?? '—' }} ساعة</span>
                                <span class="mv-pill mv-pill-slate">{{ $lessonCount }} درس</span>
                                @if ($enrollment)
                                    <span class="mv-pill {{ match ($enrollment->status->value) {
                                        'approved' => 'mv-pill-emerald',
                                        'completed' => 'mv-pill-blue',
                                        'pending' => 'mv-pill-amber',
                                        'rejected' => 'mv-pill-rose',
                                        default => 'mv-pill-slate',
                                    } }}">
                                        {{ $enrollment->status->label() }}
                                    </span>
                                @endif
                            </div>

                            <div class="flex items-center justify-between gap-3">
                                <div class="mv-instructor">
                                    <span class="mv-instructor-av">{{ $initials }}</span>
                                    <span>{{ $course->instructor?->name ?? 'مدرب Medvion' }}</span>
                                </div>

                                @if (! $enrollment && $course->enrollment_open && $course->requiresPayment())
                                    <a class="mv-btn mv-btn-teal"
                                       href="/student/pay-course?courseId={{ $course->id }}">
                                        💳 الدفع والالتحاق
                                        @if ((float) $course->price > 0)
                                            · <span dir="ltr">{{ number_format((float) $course->price, 0) }} ر.ي</span>
                                        @endif
                                    </a>
                                @elseif (! $enrollment && $course->enrollment_open)
                                    <button type="button"
                                            class="mv-btn mv-btn-teal"
                                            wire:click="requestEnrollment({{ $course->id }})"
                                            wire:loading.attr="disabled">
                                        طلب الالتحاق
                                    </button>
                                @elseif ($enrollment && in_array($enrollment->status->value, ['approved', 'completed'], true))
                                    <a class="mv-btn mv-btn-primary"
                                       href="/student/course-player?courseId={{ $course->id }}">
                                        <x-filament::icon icon="heroicon-m-play" class="h-4 w-4" />
                                        فتح الدورة
                                    </a>
                                @elseif ($enrollment && $enrollment->status->value === 'pending')
                                    <span class="mv-pill mv-pill-amber">قيد المراجعة</span>
                                @elseif ($enrollment && $enrollment->status->value === 'rejected')
                                    <span class="mv-pill mv-pill-rose">مرفوض</span>
                                @else
                                    <span class="mv-pill mv-pill-slate">الالتحاق مغلق</span>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-panels::page>
