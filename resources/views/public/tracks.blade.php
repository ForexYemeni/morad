@extends('public.layout')
@section('content')
{{-- المسارات / التخصصات --}}

<section class="pub-page-hero">
    <div class="pub-container">
        <div class="pub-breadcrumb"><a href="/">الرئيسية</a> ← <span>المسارات المهنية</span></div>
        <h1>المسارات المهنية</h1>
        <p>خط واضحة لبناء مستقبلك المهني في المجالات الصحية والمهنية والرقمية — مع شهادات معتمدة.</p>
    </div>
</section>

<section class="pub-section">
    <div class="pub-container">
        @if ($specialties->isEmpty())
            <div class="pub-empty">
                <div class="heart">💙</div>
                <h3>المسارات قيد الإعداد</h3>
                <p>ستُضاف المسارات التدريبية قريباً.</p>
            </div>
        @else
            <div class="pub-tracks">
                @foreach ($specialties as $i => $specialty)
                    <a href="/courses?specialty={{ $specialty->id }}" class="pub-track">
                        <div class="pub-track-ico">
                            {{ ['🩺','💼','💻','🎓'][$i % 4] }}
                        </div>
                        <div>
                            <h3>{{ $specialty->name }}</h3>
                            <p>
                                {{ $specialty->description
                                    ?? 'خط تدريبية متخصصة تؤهلك للاعتماد الأكاديمي والمهني في هذا المجال.' }}
                            </p>
                            <div class="count">
                                {{ $specialty->courses_count }} دورة متاحة · استكشف المسار ←
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif

        <div class="pub-why" style="margin-top:2.5rem">
            <div class="pub-why-item">
                <div class="ico">🎯</div>
                <h4>حد أهدافك</h4>
                <p>اختر المسار الأنسب لطموحك المهني.</p>
            </div>
            <div class="pub-why-item">
                <div class="ico">📚</div>
                <h4>اجتذب المهارات</h4>
                <p>محتوى منظّم في وحدات ودروس تطبيقية.</p>
            </div>
            <div class="pub-why-item">
                <div class="ico">📜</div>
                <h4>اجتذب على الشهادات</h4>
                <p>شهادات برقم مرجعي يمكن التحقق منها.</p>
            </div>
            <div class="pub-why-item">
                <div class="ico">💼</div>
                <h4>طور مساراتك</h4>
                <p>واصل التعلم وطوّر مهاراتك مستمراً.</p>
            </div>
        </div>
    </div>
</section>
@endsection
