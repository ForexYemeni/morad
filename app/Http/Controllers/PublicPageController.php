<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseLevel;
use App\Models\HealthArticle;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * الصفحات العامة (رئيسية / دورات / تفاصيل / مسارات / عن المنصة) — بدون مصادقة.
 */
class PublicPageController extends Controller
{
    public function about(): View
    {
        return view('public.about');
    }

    public function terms(): View
    {
        return view('public.terms');
    }

    public function privacy(): View
    {
        return view('public.privacy');
    }

    /** الصفحة الرئيسية التسويقية للزوار. */
    public function home(): View
    {
        $courses = Course::query()
            ->published()
            ->with(['specialty', 'level', 'instructor'])
            ->latest('published_at')
            ->latest('id')
            ->take(8)
            ->get();

        $specialties = Specialty::active()
            ->withCount(['courses' => fn ($q) => $q->published()])
            ->orderByDesc('courses_count')
            ->take(4)
            ->get();

        $stats = [
            'students' => User::whereHas('role', fn ($q) => $q->where('slug', 'student'))->count(),
            'courses' => Course::published()->count(),
            'instructors' => User::whereHas('role', fn ($q) => $q->where('slug', 'instructor'))->count(),
            'certificates' => \App\Models\Certificate::whereNull('revoked_at')->count(),
        ];

        return view('public.home', [
            'courses' => $courses,
            'specialties' => $specialties,
            'stats' => $stats,
        ]);
    }

    /** قائمة الدورات العامة مع تصفية. */
    public function courses(Request $request): View
    {
        $query = Course::query()
            ->published()
            ->with(['specialty', 'level', 'instructor']);

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%");
            });
        }

        if ($specialtyId = (int) $request->query('specialty', 0)) {
            $query->where('specialty_id', $specialtyId);
        }

        if ($levelId = (int) $request->query('level', 0)) {
            $query->where('level_id', $levelId);
        }

        if ($type = (string) $request->query('type', '')) {
            if (in_array($type, ['free', 'paid'], true)) {
                $query->where('type', $type);
            }
        }

        return view('public.courses', [
            'courses' => $query->orderBy('title')->paginate(12)->withQueryString(),
            'specialties' => Specialty::active()->orderBy('name')->get(),
            'levels' => CourseLevel::orderBy('position')->get(),
            'filters' => [
                'q' => $search,
                'specialty' => $specialtyId,
                'level' => $levelId,
                'type' => $type,
            ],
        ]);
    }

    /** تفاصيل دورة عامة (نشر فقط). */
    public function course(string $slug): View
    {
        $course = Course::query()
            ->published()
            ->with([
                'specialty',
                'level',
                'instructor',
                'modules.lessons' => fn ($q) => $q->orderBy('position'),
            ])
            ->where('slug', $slug)
            ->firstOrFail();

        $related = Course::query()
            ->published()
            ->with(['specialty', 'instructor'])
            ->when($course->specialty_id, fn ($q) => $q->where('specialty_id', $course->specialty_id))
            ->whereKeyNot($course->id)
            ->take(4)
            ->get();

        $lessonCount = $course->modules->sum(fn ($m) => $m->lessons->count());

        return view('public.course', [
            'course' => $course,
            'related' => $related,
            'lessonCount' => $lessonCount,
        ]);
    }

    /** المسارات / التخصصات التدريبية. */
    public function tracks(): View
    {
        $specialties = Specialty::active()
            ->withCount(['courses' => fn ($q) => $q->published()])
            ->orderBy('name')
            ->get();

        return view('public.tracks', [
            'specialties' => $specialties,
        ]);
    }

    /** المدربون المعتمدون — من قاعدة البيانات. */
    public function instructors(): View
    {
        $instructors = User::query()
            ->whereHas('role', fn ($q) => $q->where('slug', 'instructor'))
            ->where('is_active', true)
            ->withCount([
                'taughtCourses as courses_count' => fn ($q) => $q->published(),
                'assignedCourses as assigned_count' => fn ($q) => $q->published(),
            ])
            ->orderBy('name')
            ->get()
            ->map(function (User $instructor): array {
                $courses = $instructor->taughtCourses()
                    ->published()
                    ->with('specialty')
                    ->get();

                return [
                    'user' => $instructor,
                    'courses' => $courses,
                    'courses_count' => max($instructor->courses_count, $instructor->assigned_count, $courses->count()),
                    'specialties' => $courses->pluck('specialty')->filter()->unique('id')->values(),
                ];
            })
            ->values();

        return view('public.instructors', [
            'instructors' => $instructors,
        ]);
    }

    /** منصة التثقيف الصحي — مقالات ومقاطع منشورة. */
    public function health(Request $request): View
    {
        $category = trim((string) $request->query('category', ''));
        $search = trim((string) $request->query('q', ''));

        $query = HealthArticle::latestPublished();

        if ($category !== '') {
            $query->where('category', $category);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', '%'.$search.'%')
                    ->orWhere('excerpt', 'like', '%'.$search.'%');
            });
        }

        $articles = $query->paginate(9)->withQueryString();

        $categories = HealthArticle::published()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->orderBy('category')
            ->distinct()
            ->pluck('category');

        $mostReadQuery = HealthArticle::latestPublished();
        if ($category !== '') {
            $mostReadQuery->where('category', $category);
        }
        $mostRead = $mostReadQuery->take(5)->get();

        return view('public.health', [
            'articles' => $articles,
            'categories' => $categories,
            'mostRead' => $mostRead,
            'activeCategory' => $category,
            'search' => $search,
        ]);
    }
}
