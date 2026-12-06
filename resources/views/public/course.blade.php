@extends('public.layout')
@section('content')
{{-- تفاصيل الدورة العامة --}}

<section class="pub-page-hero">
    <div class="pub-container">
        <div class="pub-breadcrumb">
            <a href="/">الرئيسية</a> ←
            <a href="/courses">الدورات</a> ←
            <span>{{ $course->title }}</span>
        </div>
        <div class="pub-course-meta" style="margin-bottom:0.75rem">
            @if ($course->specialty)
                <span class="pub-chip" style="background:rgba(255,255,255,.15);color:#A8F0E6">
                    {{ $course->specialty->name }}
                </span>
            @endif
            @if ($course->level)
                <span class="pub-chip teal" style="background:rgba(0,179,166,.25);color:#5EEAD4">
                    {{ $course->level->name }}
                </span>
            @endif
        </div>
        <h1>{{ $course->title }}</h1>
        @if ($course->short_description)
            <p>{{ $course->short_description }}</p>
        @endif
    </div>
</section>

<section class="pub-section">
    <div class="pub-container pub-detail-grid">
        <div>
            <div class="pub-panel">
                <div class="pub-tabs" role="tablist">
                    <button type="button" class="pub-tab is-active" data-tab="overview">نظرة عامة</button>
                    <button type="button" class="pub-tab" data-tab="content">محتوى الدورة</button>
                    <button type="button" class="pub-tab" data-tab="learn">ماذا ستتعلم؟</button>
                    <button type="button" class="pub-tab" data-tab="requirements">متطلبات الدورة</button>
                </div>

                <div class="pub-tab-pane is-active" id="tab-overview">
                    <h2 style="border:0;padding:0;margin-bottom:0.75rem">عن الدورة</h2>
                    <div style="line-height:2;color:#334155;font-size:0.97rem">
                        {!! nl2br(e($course->detailed_description ?? $course->short_description ?? 'دورة تدريبية متخصصة بمحتوى منظّم وتطبيقي.')) !!}
                    </div>

                    <div class="pub-why" style="margin-top:1.5rem;grid-template-columns:repeat(4,1fr);padding:1.25rem;box-shadow:none">
                        <div class="pub-why-item">
                            <div class="ico">📜</div>
                            <h4>شهادة معتمدة</h4>
                            <p>عند إتمام الاختبار النهائي</p>
                        </div>
                        <div class="pub-why-item">
                            <div class="ico">∞</div>
                            <h4>وصول مدى الحياة</h4>
                            <p>ارجع للمحتوى متى شئت</p>
                        </div>
                        <div class="pub-why-item">
                            <div class="ico">📱</div>
                            <h4>محتوى على الجوال</h4>
                            <p>تعلم من أي جهاز</p>
                        </div>
                        <div class="pub-why-item">
                            <div class="ico">📥</div>
                            <h4>موارد قابلة للتحميل</h4>
                            <p>ملفات الدروس التعليمية</p>
                        </div>
                    </div>
                </div>

                <div class="pub-tab-pane" id="tab-content">
                    <h2 style="border:0;padding:0;margin-bottom:0.75rem">
                        محتوى الدورة
                        <small style="font-size:0.8rem;color:#64748b;font-weight:700">
                            · {{ $course->modules->count() }} وحدات · {{ $lessonCount }} دروس
                        </small>
                    </h2>

                    @if ($course->modules->isEmpty())
                        <div class="pub-empty"><div class="heart">📚</div><h3>المحتوى قيد الإعداد</h3></div>
                    @else
                        @foreach ($course->modules as $module)
                            <div class="pub-module">
                                <div class="pub-module-head">
                                    <span class="pub-module-num">{{ $loop->iteration }}</span>
                                    <span>{{ $module->title }}</span>
                                    <span class="pub-chip teal" style="margin-right:auto">
                                        {{ $module->lessons->count() }} دروس
                                    </span>
                                </div>
                                <ul class="pub-module-lessons">
                                    @foreach ($module->lessons as $lesson)
                                        <li>
                                            <span>
                                                <span class="pub-lesson-idx">{{ $loop->iteration }}</span>
                                                {{ $lesson->title }}
                                                @if ($lesson->is_free)
                                                    <span class="pub-chip teal" style="margin-right:0.4rem">مجاني</span>
                                                @endif
                                            </span>
                                            <span class="dur">{{ $lesson->duration_minutes }} د</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    @endif
                </div>

                <div class="pub-tab-pane" id="tab-learn">
                    <h2 style="border:0;padding:0;margin-bottom:0.75rem">ماذا ستتعلم؟</h2>
                    @php
                        $objectives = array_values(array_filter(array_map('trim', explode("\n", (string) ($course->objectives ?? '')))));
                        $outcomes = array_values(array_filter(array_map('trim', explode("\n", (string) ($course->outcomes ?? '')))));
                        $learn = array_merge($objectives, $outcomes);
                    @endphp
                    @if (empty($learn))
                        <ul class="pub-check-list">
                            <li>المفاهيم الأساسية في {{ $course->specialty?->name ?? 'المجال الصحي' }}</li>
                            <li>المهارات التطبيقية العملية خطوة بخطوة</li>
                            <li>أفضل الممارسات المعتمدة في سوق العمل</li>
                            <li>الاستعداد للاختبار النهائي والحصول على الشهادة</li>
                        </ul>
                    @else
                        <ul class="pub-check-list">
                            @foreach ($learn as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div class="pub-tab-pane" id="tab-requirements">
                    <h2 style="border:0;padding:0;margin-bottom:0.75rem">متطلبات الدورة</h2>
                    @php
                        $requirements = array_values(array_filter(array_map('trim', explode("\n", (string) ($course->requirements ?? '')))));
                    @endphp
                    @if (empty($requirements))
                        <ul class="pub-check-list">
                            <li>لا توجد متطلبات سابقة — الدورة مناسبة للمبتدئين</li>
                            <li>اتصال بالإنترنت لمشاهدة الدروس</li>
                            <li>حساب مجاني للتسجيل في المنصة</li>
                        </ul>
                    @else
                        <ul class="pub-check-list">
                            @foreach ($requirements as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            @if ($related->isNotEmpty())
                <div class="pub-panel" style="margin-top:1.15rem">
                    <h2>دورات ذات صلة</h2>
                    <div class="pub-courses" style="grid-template-columns:repeat(2,1fr)">
                        @foreach ($related as $course)
                            @include('public.partials.course-card', ['course' => $course])
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <aside>
            <div class="pub-side-card">
                <div class="pub-price">
                    @if ($course->type?->value === 'free')
                        مجاني
                    @elseif ($course->price !== null && (float) $course->price > 0)
                        {{ number_format((float) $course->price, 0) }} $
                    @else
                        {{ $course->type?->label() ?? 'دورة' }}
                    @endif
                    <small>· {{ $course->hours ?? '—' }} ساعة</small>
                </div>

                @auth
                    @if (auth()->user()->isStudent() && $course->requiresPayment())
                        <a href="/student/pay-course?courseId={{ $course->id }}" class="pub-btn pub-btn-primary pub-btn-lg"
                           style="width:100%;margin-top:1rem">
                            💳 ادفع والتحق بالدورة ←
                        </a>
                    @elseif (auth()->user()->isStudent())
                        <a href="/student/available-courses" class="pub-btn pub-btn-primary pub-btn-lg"
                           style="width:100%;margin-top:1rem">
                            سجّل الآن في الدورة ←
                        </a>
                    @else
                        <a href="/dashboard" class="pub-btn pub-btn-primary pub-btn-lg"
                           style="width:100%;margin-top:1rem">اذهب إلى لوحتي</a>
                    @endif
                @else
                    @if ($course->requiresPayment())
                        <a href="/register" class="pub-btn pub-btn-primary pub-btn-lg"
                           style="width:100%;margin-top:1rem">أنشئ حساباً وادفع ←</a>
                        <a href="/login" class="pub-btn pub-btn-ghost pub-btn-lg"
                           style="width:100%;margin-top:0.55rem">لديك حساب؟ سجّل الدخول</a>
                    @else
                        <a href="/register" class="pub-btn pub-btn-primary pub-btn-lg"
                           style="width:100%;margin-top:1rem">ابدأ التعلم الآن ←</a>
                        <a href="/login" class="pub-btn pub-btn-ghost pub-btn-lg"
                           style="width:100%;margin-top:0.55rem">لديك حساب؟ سجّل الدخول</a>
                    @endif
                @endauth

                @if (! $course->enrollment_open)
                    <p style="margin-top:0.75rem;font-size:0.85rem;color:#B45309;font-weight:800;text-align:center">
                        التسجيل مغلق حالياً في هذه الدورة
                    </p>
                @endif

                <div class="pub-side-meta">
                    <div><span>المدة</span> <b>{{ $course->hours ?? '—' }} ساعة</b></div>
                    <div><span>الوحدات</span> <b>{{ $course->modules->count() }}</b></div>
                    <div><span>الدروس</span> <b>{{ $lessonCount }}</b></div>
                    <div><span>المستوى</span> <b>{{ $course->level?->name ?? '—' }}</b></div>
                    <div><span>النوع</span> <b>{{ $course->type?->label() ?? '—' }}</b></div>
                    <div><span>الشهادة</span> <b>معتمدة ✓</b></div>
                </div>

                @if ($course->instructor)
                    <div class="pub-instructor">
                        <span class="pub-avatar">{{ mb_substr($course->instructor->name, 0, 1) }}</span>
                        <div>
                            <b>{{ $course->instructor->name }}</b>
                            <small>مدرب المعتمد في {{ $course->specialty?->name ?? 'المجال' }}</small>
                        </div>
                    </div>
                @endif
            </div>
        </aside>
    </div>
</section>

<script>
document.querySelectorAll('.pub-tab').forEach(function (tab) {
    tab.addEventListener('click', function () {
        document.querySelectorAll('.pub-tab').forEach(function (t) { t.classList.remove('is-active'); });
        document.querySelectorAll('.pub-tab-pane').forEach(function (p) { p.classList.remove('is-active'); });
        tab.classList.add('is-active');
        var pane = document.getElementById('tab-' + tab.dataset.tab);
        if (pane) pane.classList.add('is-active');
    });
});
</script>
@endsection
