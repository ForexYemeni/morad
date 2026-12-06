@extends('public.layout')

@section('content')
    <section class="pub-page-hero pub-health-hero">
        <div class="pub-container">
            <div class="pub-breadcrumb"><a href="/">الرئيسية</a> ← <span>منصة التثقيف الصحي</span></div>
            <div class="pub-health-hero-grid">
                <div>
                    <h1>منصة التثقيف الصحي</h1>
                    <p>محتوى صحي موثوق ومبسّط لرفع الوعي ودعم صحة المجتمع — بإشراف نخبة من الخبراء والمختصين.</p>
                    <form class="pub-health-search" method="get" action="/health">
                        <input type="search" name="q" value="{{ $search }}" placeholder="ابحث عن موضوع صحي..." aria-label="بحث">
                        @if ($activeCategory)
                            <input type="hidden" name="category" value="{{ $activeCategory }}">
                        @endif
                        <button type="submit" class="pub-btn pub-btn-primary" aria-label="بحث">بحث</button>
                    </form>
                </div>
                <div class="pub-health-badges" aria-hidden="true">
                    <span class="pub-float-badge">📄 مقالات منوعة</span>
                    <span class="pub-float-badge">🎬 فيديوهات تعليمية</span>
                    <span class="pub-float-badge">👥 محتوى للجميع</span>
                </div>
            </div>
        </div>
    </section>

    <section class="pub-section">
        <div class="pub-container">
            {{-- التصنيفات --}}
            <div class="pub-cat-bar" role="tablist" aria-label="التصنيفات الصحية">
                <a href="/health"
                   class="pub-cat-tab {{ $activeCategory === '' ? 'is-active' : '' }}">
                    الكل
                </a>
                @foreach ($categories as $cat)
                    <a href="/health?category={{ urlencode($cat) }}"
                       class="pub-cat-tab {{ $activeCategory === $cat ? 'is-active' : '' }}">
                        {{ $cat }}
                    </a>
                @endforeach
            </div>

            <div class="pub-health-layout">
                <div class="pub-health-main">
                    <div class="pub-section-head">
                        <h2 class="pub-section-title">أحدث المحتوى</h2>
                        @if ($activeCategory || $search)
                            <a href="/health" class="pub-link-more">مسح الفلاتر ←</a>
                        @endif
                    </div>

                    @if ($articles->isEmpty())
                        <div class="pub-empty">
                            <div class="heart">🩺</div>
                            <h3>لا يوجد محتوى منشور بعد</h3>
                            <p>تُضاف مقالات ومقاطع تعليمية جديدة باستمرار من فريق التحرير الصحي.</p>
                        </div>
                    @else
                        <div class="pub-health-grid">
                            @foreach ($articles as $article)
                                <article class="pub-health-card">
                                    <div class="pub-health-cover">
                                        @if ($article->cover)
                                            <img src="{{ $article->cover }}" alt="{{ $article->title }}" loading="lazy">
                                        @else
                                            <div class="pub-health-cover-fallback">
                                                {{ $article->isVideo() ? '🎬' : '🩺' }}
                                            </div>
                                        @endif
                                        <span class="pub-type-badge">
                                            {{ $article->isVideo() ? 'فيديو' : 'مقال' }}
                                        </span>
                                    </div>
                                    <div class="pub-health-body">
                                        <div class="pub-meta-row">
                                            @if ($article->category)
                                                <span class="pub-chip pub-chip-blue">{{ $article->category }}</span>
                                            @endif
                                            <span class="pub-read-time">⏱ {{ $article->read_minutes }} دقائق قراءة</span>
                                        </div>
                                        <h3>{{ $article->title }}</h3>
                                        @if ($article->excerpt)
                                            <p>{{ $article->excerpt }}</p>
                                        @endif
                                    </div>
                                </article>
                            @endforeach
                        </div>

                        <div class="pub-pagination">
                            {{ $articles->links() }}
                        </div>
                    @endif
                </div>

                <aside class="pub-health-side">
                    <div class="pub-side-card">
                        <h3 class="pub-side-title">الأكثر قراءة</h3>
                        @if ($mostRead->isEmpty())
                            <p class="pub-muted" style="font-size:.88rem">لا توجد مقالات منشورة بعد.</p>
                        @else
                            <ol class="pub-most-read">
                                @foreach ($mostRead as $i => $item)
                                    <li>
                                        <span class="pub-most-num">{{ $i + 1 }}</span>
                                        <div>
                                            <b>{{ $item->title }}</b>
                                            <small>{{ $item->read_minutes }} دقائق قراءة</small>
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    </div>

                    <div class="pub-side-card pub-newsletter">
                        <div class="pub-newsletter-ico">✉️</div>
                        <h3>اشترك في الصحة</h3>
                        <p>أضف على أحدث المقالات والنصائح الصحية مباشرة إلى بريدك الإلكتروني.</p>
                        <form onsubmit="event.preventDefault(); this.querySelector('button').textContent='تم الاشتراك ✓';">
                            <input type="email" required placeholder="بريدك الإلكتروني" aria-label="البريد الإلكتروني">
                            <button type="submit" class="pub-btn pub-btn-primary pub-btn-block">اشترك الآن</button>
                        </form>
                    </div>
                </aside>
            </div>
        </div>
    </section>
@endsection
