<x-filament-panels::page>
    <div dir="rtl" class="mv-student-page">
        {{-- ===== رأس الدورة الفاخر ===== --}}
        <div class="mv-player-hero mb-6">
            <div class="relative z-10 flex flex-wrap items-center justify-between gap-5">
                <div class="min-w-0 flex-1">
                    <div class="mv-meta-row mb-2">
                        @if ($course->specialty)
                            <span class="mv-pill">{{ $course->specialty->name }}</span>
                        @endif
                        @if ($course->level)
                            <span class="mv-pill">{{ $course->level->name }}</span>
                        @endif>
                        <span class="mv-pill">{{ $this->totalLessons }} درس</span>
                        @if ($isEnrolled)
                            <span class="mv-pill">مسجّل</span>
                        @else
                            <span class="mv-pill">وضع تجريبي · دروس مجانية</span>
                        @endif
                    </div>

                    <h2 class="text-2xl font-extrabold tracking-tight drop-shadow">
                        {{ $course->title }}
                    </h2>

                    <p class="mt-1.5 text-sm text-sky-100/85">
                        @if ($course->instructor)
                            مع المدرب {{ $course->instructor->name }}
                        @endif
                        @if ($course->hours)
                            · {{ $course->hours }} ساعة تدريبية
                        @endif
                    </p>

                    <div class="mt-4 max-w-md">
                        <div class="flex items-center justify-between text-xs font-bold text-sky-100/90 mb-1.5">
                            <span>نسبة الإنجاز</span>
                            <span dir="ltr">{{ $this->percent }}%</span>
                        </div>
                        <div class="h-2.5 w-full overflow-hidden rounded-full bg-white/20">
                            <div class="h-full rounded-full transition-all duration-700"
                                 style="width: {{ $this->percent }}%; background: linear-gradient(90deg, #4FD8C8, #8AB4F8);"></div>
                        </div>
                        <div class="mt-1.5 text-[11px] font-semibold text-sky-100/75">
                            {{ $this->completedCount }} من {{ $this->totalLessons }} درساً مكتملاً
                        </div>
                    </div>
                </div>

                <div class="mv-ring-wrap" title="نسبة الإنجاز">
                    <svg class="mv-ring" viewBox="0 0 36 36" aria-hidden="true">
                        <defs>
                            <linearGradient id="mvHeroRing" x1="0%" y1="0%" x2="100%" y2="0%">
                                <stop offset="0%" stop-color="#4FD8C8" />
                                <stop offset="100%" stop-color="#8AB4F8" />
                            </linearGradient>
                        </defs>
                        <path class="mv-ring-bg" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                        <path class="mv-ring-bar"
                              stroke="url(#mvHeroRing)"
                              stroke-dasharray="{{ $this->percent }}, 100"
                              d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                    </svg>
                    <span class="mv-ring-label">{{ $this->percent }}%</span>
                </div>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            {{-- ===== الوحدات والدروس ===== --}}
            <div class="lg:col-span-1 space-y-4">
                <div class="mv-section-kicker">
                    <span aria-hidden="true">♥</span>
                    محتوى الدورة
                </div>
                <h3 class="mv-section-title !mb-3">الوحدات والدروس</h3>

                @forelse ($course->modules as $module)
                    <div class="mv-module">
                        <div class="mv-module-head">
                            <span class="mv-module-num">{{ $loop->iteration }}</span>
                            <span class="min-w-0 flex-1 truncate">{{ $module->title }}</span>
                            <span class="mv-pill mv-pill-blue">{{ $module->lessons->count() }}</span>
                        </div>

                        <ul class="list-none m-0 p-0">
                            @foreach ($module->lessons as $lesson)
                                @php
                                    $done = $this->isCompleted($lesson);
                                    $isCurrent = $currentLesson?->id === $lesson->id;
                                    $allowed = $this->canOpenLesson($lesson);
                                    $stateClass = trim(
                                        ($isCurrent ? 'is-current' : '')
                                        . ' ' . ($done ? 'is-done' : '')
                                        . ' ' . ((! $isCurrent && ! $done && ! $allowed) ? 'is-locked' : '')
                                    );
                                @endphp
                                <li>
                                    <button
                                        type="button"
                                        wire:click="selectLesson({{ $lesson->id }})"
                                        @unless($allowed) disabled @endunless
                                        class="mv-lesson {{ $stateClass }}"
                                        aria-current="{{ $isCurrent ? 'true' : 'false' }}">
                                        <span class="flex items-center gap-2.5 min-w-0 flex-1">
                                            <span class="mv-lesson-idx">
                                                @if ($done)
                                                    ✓
                                                @elseif ($isCurrent)
                                                    <x-filament::icon icon="heroicon-m-play" class="h-3.5 w-3.5" />
                                                @elseif (! $allowed)
                                                    <x-filament::icon icon="heroicon-m-lock-closed" class="h-3.5 w-3.5" />
                                                @else
                                                    {{ $loop->iteration }}
                                                @endif
                                            </span>
                                            <span class="mv-lesson-title truncate">{{ $lesson->title }}</span>
                                        </span>

                                        <span class="flex items-center gap-1.5 flex-shrink-0">
                                            @if ($lesson->is_free)
                                                <span class="mv-pill mv-pill-emerald">مجاني</span>
                                            @endif
                                            <span class="text-[11px] font-bold text-slate-400" dir="ltr">
                                                {{ $lesson->duration_minutes }} د
                                            </span>
                                        </span>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @empty
                    <div class="mv-empty">
                        <div class="mv-empty-heart">💙</div>
                        <div class="text-sm">لا توجد وحدات في هذه الدورة بعد.</div>
                    </div>
                @endforelse
            </div>

            {{-- ===== محتوى الدرس الحالي ===== --}}
            <div class="lg:col-span-2">
                @if ($currentLesson)
                    <div class="mv-lesson-pane">
                        <div class="mv-lesson-pane-head">
                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div class="min-w-0">
                                    <div class="mv-meta-row mb-1.5">
                                        <span class="mv-pill mv-pill-blue">الدرس الحالي</span>
                                        @if ($currentLesson->is_free)
                                            <span class="mv-pill mv-pill-emerald">مجاني</span>
                                        @endif
                                        @if ($this->isCompleted($currentLesson))
                                            <span class="mv-pill mv-pill-teal">مكتمل ✓</span>
                                        @endif
                                    </div>
                                    <h3 class="text-xl font-extrabold text-[#0F2D4A]">
                                        {{ $currentLesson->title }}
                                    </h3>
                                    <p class="mt-1 text-sm text-slate-500">
                                        المدة: {{ $currentLesson->duration_minutes }} دقيقة
                                        @if ($currentLesson->module)
                                            · الوحدة: {{ $currentLesson->module->title }}
                                        @endif
                                    </p>
                                </div>

                                <button
                                    type="button"
                                    wire:click="markComplete"
                                    @if ($this->isCompleted($currentLesson)) disabled @endif
                                    class="mv-btn {{ $this->isCompleted($currentLesson) ? 'mv-btn-success is-disabled' : 'mv-btn-teal' }}">
                                    @if ($this->isCompleted($currentLesson))
                                        تم الإكمال ✓
                                    @else
                                        تعليم كمكتمل
                                    @endif
                                </button>
                            </div>
                        </div>

                        <div class="mv-lesson-pane-body">
                            @if ($currentLesson->video_url)
                                <div class="mv-video-frame mb-5">
                                    @if (preg_match('#^https?://#i', $currentLesson->video_url))
                                        <iframe
                                            src="{{ $currentLesson->video_url }}"
                                            title="فيديو الدرس"
                                            referrerpolicy="no-referrer"
                                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                            allowfullscreen>
                                        </iframe>
                                    @else
                                        <video
                                            controls
                                            controlsList="nodownload"
                                            preload="metadata"
                                            src="{{ app(\App\Http\Controllers\VideoStreamController::class)->signedUrl($currentLesson) }}">
                                            متصفحك لا يدعم تشغيل الفيديو.
                                        </video>
                                    @endif
                                </div>
                            @endif

                            @if ($currentLesson->content)
                                <div class="rounded-2xl border border-[rgba(37,99,235,0.12)] bg-[rgba(244,248,253,0.7)] p-5">
                                    <div class="mv-section-kicker mb-2">
                                        <span aria-hidden="true">●</span>
                                        محتوى الدرس
                                    </div>
                                    <div class="prose prose-lg max-w-none text-slate-700 leading-relaxed" dir="rtl">
                                        {!! nl2br(e($currentLesson->content)) !!}
                                    </div>
                                </div>
                            @endif

                            @if ($currentLesson->attachments->count())
                                <div class="mt-5">
                                    <div class="mv-section-kicker mb-3">
                                        <span aria-hidden="true">●</span>
                                        الملفات التعليمية
                                    </div>
                                    <div class="grid gap-2.5 sm:grid-cols-2">
                                        @foreach ($currentLesson->attachments as $attachment)
                                            <a href="{{ route('attachments.show', $attachment) }}" class="mv-attach">
                                                <span class="mv-attach-ico">
                                                    <x-filament::icon icon="heroicon-m-document-arrow-down" class="h-5 w-5" />
                                                </span>
                                                <span class="min-w-0 flex-1">
                                                    <span class="block text-sm font-bold text-[#0F2D4A] truncate">
                                                        {{ $attachment->original_name }}
                                                    </span>
                                                    <span class="block text-xs text-slate-500" dir="ltr">
                                                        {{ $attachment->humanSize() }}
                                                    </span>
                                                </span>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            {{-- تنقل سابق / تالي --}}
                            <div class="mv-pane-actions">
                                @if ($this->previousLesson)
                                    <button type="button"
                                            class="mv-btn mv-btn-ghost"
                                            wire:click="selectLesson({{ $this->previousLesson->id }})">
                                        <x-filament::icon icon="heroicon-m-arrow-right" class="h-4 w-4" />
                                        السابق: {{ \Illuminate\Support\Str::limit($this->previousLesson->title, 28) }}
                                    </button>
                                @else
                                    <span></span>
                                @endif

                                @if ($this->nextLesson)
                                    @if ($this->canOpenLesson($this->nextLesson))
                                        <button type="button"
                                                class="mv-btn mv-btn-primary"
                                                wire:click="selectLesson({{ $this->nextLesson->id }})">
                                            التالي: {{ \Illuminate\Support\Str::limit($this->nextLesson->title, 28) }}
                                            <x-filament::icon icon="heroicon-m-arrow-left" class="h-4 w-4" />
                                        </button>
                                    @else
                                        <span class="mv-pill mv-pill-slate">
                                            <x-filament::icon icon="heroicon-m-lock-closed" class="h-3.5 w-3.5" />
                                            الدرس التالي مقفل — سجّل في الدورة
                                        </span>
                                    @endif
                                @else
                                    <span class="mv-pill mv-pill-emerald">وصلت إلى نهاية الدورة 🎉</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @else
                    <div class="mv-empty">
                        <div class="mv-empty-heart">💙</div>
                        <div class="text-lg font-extrabold text-[#0F2D4A] mb-1">اختر درساً للبدء</div>
                        <div class="text-sm">اضغط أي درس من قائمة الوحدات لتشغيل محتواه هنا.</div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-filament-panels::page>
