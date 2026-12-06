@extends('public.layout')
@section('content')
{{-- الرئيسية العامة — Medvion كما في الهوية المرجعية --}}

<section class="pub-hero">
    <div class="pub-container pub-hero-grid">
        <div>
            <div class="pub-kicker">♥ منصة Medvion للتدريب الصحي</div>
            <h1>
                معرفة اليوم<br>
                <span class="accent">لمستقبل مهني أفضل</span>
            </h1>
            <p class="pub-hero-lead">
                تدريب وتأهيل مهني متخصص في المجال الصحي والرقمي —
                لتمكينك من مهارات المستقبل بمحتوى منظّم، اختبارات موثّقة، وشهادات معتمدة.
            </p>
            <div class="pub-hero-cta">
                <a href="/register" class="pub-btn pub-btn-primary pub-btn-lg">ابدأ التعلم الآن ←</a>
                <a href="/courses" class="pub-btn pub-btn-teal pub-btn-lg">استكشف الدورات ▶</a>
            </div>
            <div class="pub-hero-stats">
                <div class="pub-stat">
                    <b>+{{ number_format($stats['students']) }}</b>
                    <span>متدرب ومتدرّبة</span>
                </div>
                <div class="pub-stat">
                    <b>+{{ number_format($stats['courses']) }}</b>
                    <span>دورة تدريبية</span>
                </div>
                <div class="pub-stat">
                    <b>+{{ number_format($stats['instructors']) }}</b>
                    <span>خبير ومدرب</span>
                </div>
            </div>
        </div>

        <div class="pub-hero-card">
            <h3>🎓 تقدمك في متناول يدك</h3>
            <p style="font-size:.88rem;color:#64748b;line-height:1.8">
                تعلّم من أي وقت ومن أي مكان — وتابع نسبة إنجازك لحظياً في كل دورة.
            </p>
            <div class="pub-progress-demo">
                <div class="row"><span>أساسيات الرعاية الصحية</span><span>70%</span></div>
                <div class="pub-bar"><i style="width:70%"></i></div>
            </div>
            <div class="pub-progress-demo" style="margin-top:1rem">
                <div class="row"><span>التمريض والرعاية اليومية</span><span>45%</span></div>
                <div class="pub-bar"><i style="width:45%"></i></div>
            </div>
            <div class="pub-progress-demo" style="margin-top:1rem">
                <div class="row"><span>الشهادات المعتمدة</span><span>90%</span></div>
                <div class="pub-bar"><i style="width:90%"></i></div>
            </div>
            <a href="/register" class="pub-btn pub-btn-primary" style="width:100%;margin-top:1.25rem">
                انضم إلى Medvion مجاناً
            </a>
        </div>
    </div>
</section>

<section class="pub-section">
    <div class="pub-container">
        <div class="pub-section-head">
            <div>
                <div class="pub-section-kicker">♥ تخصصاتنا الرئيسية</div>
                <h2 class="pub-section-title">مسارات تدريبية مصممة لك</h2>
                <p class="pub-section-sub">اختر المجال الذي يناسب طموحك وابدأ رحلتك المهنية</p>
            </div>
            <a href="/tracks" class="pub-link-more">استعرض جميع المسارات ←</a>
        </div>

        <div class="pub-cats">
            @forelse ($specialties as $i => $specialty)
                <a href="/courses?specialty={{ $specialty->id }}" class="pub-cat">
                    <div class="pub-cat-ico">{{ ['🩺','💻','📈','🎓'][$i % 4] }}</div>
                    <h3>{{ $specialty->name }}</h3>
                    <p>{{ $specialty->description ?? 'مسار تدريبي متخصص بمحتوى تطبيقي معتمد.' }}</p>
                    <div class="count">{{ $specialty->courses_count }} دورة</div>
                </a>
            @empty
                <div class="pub-cat">
                    <div class="pub-cat-ico">🎓</div>
                    <h3>التدريب الصحي</h3>
                    <p>مسارات التدريب والتأهيل في المجال الطبي.</p>
                    <div class="count">قريباً</div>
                </div>
                <div class="pub-cat">
                    <div class="pub-cat-ico">💻</div>
                    <h3>التدريب الرقمي</h3>
                    <p>مهارات رقمية لمستقبل العمل الأكثر تطوراً.</p>
                    <div class="count">قريباً</div>
                </div>
                <div class="pub-cat">
                    <div class="pub-cat-ico">📈</div>
                    <h3>التطوير المهني</h3>
                    <p>مسارات مهنية تؤهلك لريادة أعمالك وسوق العمل.</p>
                    <div class="count">قريباً</div>
                </div>
                <div class="pub-cat">
                    <div class="pub-cat-ico">🎓</div>
                    <h3>التأهيل الصحي</h3>
                    <p>محتوى صحي موثوق للمجتمع والمتخصصين.</p>
                    <div class="count">قريباً</div>
                </div>
            @endforelse
        </div>
    </div>
</section>

<section class="pub-section" style="padding-top:0">
    <div class="pub-container">
        <div class="pub-section-head">
            <div>
                <div class="pub-section-kicker">♥ أبرز الدورات التدريبية</div>
                <h2 class="pub-section-title">ابدأ من هنا</h2>
                <p class="pub-section-sub">دورات مختارة تساعدك على بناء مستقبلك المهني</p>
            </div>
            <a href="/courses" class="pub-link-more">عرض جميع الدورات ←</a>
        </div>

        @if ($courses->isEmpty())
            <div class="pub-empty">
                <div class="heart">💙</div>
                <h3>لا توجد دورات منشورة بعد</h3>
                <p>عد لاحقاً — تُضاف دورات جديدة باستمرار.</p>
            </div>
        @else
            <div class="pub-courses">
                @foreach ($courses as $course)
                    @include('public.partials.course-card', ['course' => $course])
                @endforeach
            </div>
        @endif
    </div>
</section>

<section class="pub-section" style="padding-top:0">
    <div class="pub-container">
        <div class="pub-why">
            <div class="pub-why-item">
                <div class="ico">🏆</div>
                <h4>شهادات معتمدة</h4>
                <p>شهادات برقم مرجعي ورمز QR يمكن التحقق منها علناً.</p>
            </div>
            <div class="pub-why-item">
                <div class="ico">👨‍🏫</div>
                <h4>خبراء متخصصون</h4>
                <p>تدريب من نخبة المتخصصين في المجالات الطبية والرقمية.</p>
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
    </div>
</section>
@endsection
