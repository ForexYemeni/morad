@extends('public.layout')
@section('content')
{{-- قائمة الدورات العامة --}}

<section class="pub-page-hero">
    <div class="pub-container">
        <div class="pub-breadcrumb"><a href="/">الرئيسية</a> ← <span>الدورات</span></div>
        <h1>الدورات التدريبية</h1>
        <p>اكتسب مهارات جديدة من خلال دورات متخصصة في المجال الصحي والرقمي، من خبراء متمرّسين.</p>
    </div>
</section>

<form class="pub-toolbar" action="/courses" method="GET">
    <div class="pub-filters">
        <input class="pub-input" type="search" name="q" value="{{ $filters['q'] }}"
               placeholder="ابحث عن دورة، مهارة أو مجال..." aria-label="بحث">
        <select class="pub-select" name="specialty" aria-label="التخصص">
            <option value="">كل التخصصات</option>
            @foreach ($specialties as $s)
                <option value="{{ $s->id }}" @selected((int) $filters['specialty'] === (int) $s->id)>
                    {{ $s->name }}
                </option>
            @endforeach
        </select>
        <select class="pub-select" name="level" aria-label="المستوى">
            <option value="">كل المستويات</option>
            @foreach ($levels as $l)
                <option value="{{ $l->id }}" @selected((int) $filters['level'] === (int) $l->id)>
                    {{ $l->name }}
                </option>
            @endforeach
        </select>
        <select class="pub-select" name="type" aria-label="النوع">
            <option value="">كل الأنواع</option>
            <option value="free" @selected($filters['type'] === 'free')>مجانية</option>
            <option value="paid" @selected($filters['type'] === 'paid')>مدفوعة</option>
        </select>
        <button type="submit" class="pub-btn pub-btn-primary">تطبيق الفلاتر</button>
        @if ($filters['q'] || $filters['specialty'] || $filters['level'] || $filters['type'])
            <a href="/courses" class="pub-btn pub-btn-ghost">إعادة تعيين</a>
        @endif
    </div>
</form>

<section class="pub-section" style="padding-top:0">
    <div class="pub-container">
        <div class="pub-section-head">
            <div>
                <h2 class="pub-section-title">
                    عرض {{ $courses->count() }} من {{ $courses->total() }} دورة
                </h2>
            </div>
        </div>

        @if ($courses->isEmpty())
            <div class="pub-empty">
                <div class="heart">💙</div>
                <h3>لا توجد دورات مطابقة</h3>
                <p>جرّب تعديل الفلاتر أو ابحث بكلمة أخرى.</p>
                <a href="/courses" class="pub-btn pub-btn-primary" style="margin-top:1rem">عرض كل الدورات</a>
            </div>
        @else
            <div class="pub-courses">
                @foreach ($courses as $course)
                    @include('public.partials.course-card', ['course' => $course])
                @endforeach
            </div>

            <div class="pub-pagination">
                {{ $courses->links() }}
            </div>
        @endif
    </div>
</section>
@endsection
