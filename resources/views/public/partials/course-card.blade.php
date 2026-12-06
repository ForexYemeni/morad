{{-- بطاقة دورة عامة — تُستخدم في الرئيسية والقائمة --}}
@php
    $isFree = $course->type?->value === 'free';
    $initials = mb_substr((string) ($course->instructor?->name ?? 'M'), 0, 1);
    $lessonCount = $lessonCount ?? (\App\Models\Lesson::whereIn('module_id', $course->modules()->select('id'))->count());
@endphp
<article class="pub-course">
    <a href="{{ route('public.course', $course->slug) }}" class="pub-course-cover">
        <span class="pub-course-badge {{ $isFree ? 'free' : '' }}">
            {{ $isFree ? 'مجانية' : ($course->type?->label() ?? 'دورة') }}
        </span>
        📚
    </a>
    <div class="pub-course-body">
        <div class="pub-course-meta">
            @if ($course->specialty)
                <span class="pub-chip">{{ $course->specialty->name }}</span>
            @endif
            @if ($course->level)
                <span class="pub-chip teal">{{ $course->level->name }}</span>
            @endif
        </div>
        <h3>
            <a href="{{ route('public.course', $course->slug) }}">
                {{ $course->title }}
            </a>
        </h3>
        <div class="pub-course-foot">
            <span>⏱ {{ $course->hours ?? '—' }} ساعة · {{ $lessonCount }} درس</span>
            <span class="go">التفاصيل ←</span>
        </div>
    </div>
</article>
