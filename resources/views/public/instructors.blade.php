@extends('public.layout')

@section('content')
    <section class="pub-page-hero">
        <div class="pub-container">
            <div class="pub-breadcrumb"><a href="/">الرئيسية</a> ← <span>المدربون</span></div>
            <h1>المدربون المعتمدون</h1>
            <p>نخبة من المتخصصين في المجالات الطبية والرقمية يقودون رحلتك التدريبية نحو الاحتراف.</p>
        </div>
    </section>

    <section class="pub-section">
        <div class="pub-container">
            @if ($instructors->isEmpty())
                <div class="pub-empty">
                    <div class="heart">👨‍🏫</div>
                    <h3>لا يوجد مدربون معتمدون بعد</h3>
                    <p>سيتم إضافة المدربين فور اعتمادهم من إدارة المنصة.</p>
                    <a href="/courses" class="pub-btn pub-btn-primary" style="margin-top:1rem">تصفح الدورات</a>
                </div>
            @else
                <div class="pub-instructors-grid">
                    @foreach ($instructors as $row)
                        @php($user = $row['user'])
                        <article class="pub-instructor-card">
                            <div class="pub-instructor-top">
                                <span class="pub-avatar pub-avatar-lg">
                                    {{ $user->avatar ? '' : mb_substr($user->name, 0, 1) }}
                                    @if ($user->avatar)
                                        <img src="{{ $user->avatar }}" alt="{{ $user->name }}" style="width:100%;height:100%;object-fit:cover;border-radius:inherit">
                                    @endif
                                </span>
                                <div class="pub-instructor-meta">
                                    <h3>{{ $user->name }}</h3>
                                    <span class="pub-chip pub-chip-teal">مدرب معتمد</span>
                                </div>
                            </div>

                            @if ($row['specialties']->isNotEmpty())
                                <div class="pub-chips">
                                    @foreach ($row['specialties'] as $specialty)
                                        <span class="pub-chip">{{ $specialty->name }}</span>
                                    @endforeach
                                </div>
                            @endif

                            <div class="pub-instructor-stats">
                                <div><b>{{ $row['courses_count'] }}</b><span>دورة</span></div>
                                <div><b>{{ $user->training_entity ?? '—' }}</b><span>الجهة</span></div>
                            </div>

                            @if ($row['courses']->isNotEmpty())
                                <ul class="pub-instructor-courses">
                                    @foreach ($row['courses']->take(3) as $course)
                                        <li>
                                            <a href="/courses/{{ $course->slug }}">{{ $course->title }}</a>
                                        </li>
                                    @endforeach
                                </ul>
                                <a href="/courses" class="pub-btn pub-btn-ghost pub-btn-block">عرض جميع الدورات ←</a>
                            @else
                                <p class="pub-muted" style="font-size:.85rem">دورات هذا المدرب قيد الإعداد.</p>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="pub-why-strip">
        <div class="pub-container pub-why">
            <div class="pub-why-item">
                <div class="ico">👨‍🏫</div>
                <h4>خبراء متخصصون</h4>
                <p>تدريب من نخبة المتخصصين في المجالات الطبية والرقمية.</p>
            </div>
            <div class="pub-why-item">
                <div class="ico">📜</div>
                <h4>شهادات معتمدة</h4>
                <p>شهادات برقم مرجعي ورمز QR يمكن التحقق منها علناً.</p>
            </div>
            <div class="pub-why-item">
                <div class="ico">🛡️</div>
                <h4>محتوى موثوق</h4>
                <p>منصة تجمع بين التدريب المهني والتأهيل الصحي الرقمي.</p>
            </div>
            <div class="pub-why-item">
                <div class="ico">⏱️</div>
                <h4>تعلّم من أي وقت</h4>
                <p>ودروس ميسّرة في أي وقت ومن أي مكان.</p>
            </div>
        </div>
    </section>
@endsection
