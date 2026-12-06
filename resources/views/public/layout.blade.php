{{-- قالب الصفحة العامة: ترويسة + محتوى + تذييل + أنماط Medvion --}}
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Medvion — التدريب والتأهيل الصحي الرقمي' }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --blue: #0A5BD8;
            --blue-dark: #073F9E;
            --teal: #00B3A6;
            --teal-bright: #00C2B4;
            --navy: #0F2D4A;
            --navy-2: #163A55;
            --ice: #F5F7FA;
            --soft-blue: #EAF6FF;
            --soft-teal: #E6F7F5;
            --line: rgba(10, 91, 216, 0.14);
            --shadow: 0 12px 40px -18px rgba(15, 45, 74, 0.35);
            --radius: 16px;
            --font: 'Tajawal', 'Segoe UI', Tahoma, sans-serif;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            font-family: var(--font);
            background: var(--ice);
            color: var(--navy);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        a { color: inherit; text-decoration: none; }
        img { max-width: 100%; display: block; }
        .pub-container { width: min(1180px, 92%); margin-inline: auto; }

        /* ===== Header ===== */
        .pub-header {
            background: rgba(255,255,255,0.92);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--line);
            position: sticky; top: 0; z-index: 50;
        }
        .pub-header-inner {
            display: flex; align-items: center; justify-content: space-between;
            gap: 1rem; padding: 0.85rem 0;
        }
        .pub-logo { display: flex; align-items: center; gap: 0.6rem; }
        .pub-logo-mark {
            width: 44px; height: 44px; border-radius: 12px;
            background: linear-gradient(135deg, var(--blue), var(--teal));
            color: #fff; font-weight: 900; font-size: 1.25rem;
            display: inline-flex; align-items: center; justify-content: center;
            box-shadow: 0 8px 20px -8px rgba(10,91,216,.55);
        }
        .pub-logo-plus { color: #A8F0E6; font-size: 0.85em; }
        .pub-logo-text { display: flex; flex-direction: column; line-height: 1.15; }
        .pub-logo-text strong {
            font-size: 1.2rem; font-weight: 900;
            background: linear-gradient(90deg, var(--blue), var(--teal));
            -webkit-background-clip: text; background-clip: text; color: transparent;
        }
        .pub-logo-text small { font-size: 0.7rem; color: #64748b; font-weight: 600; }
        .pub-nav { display: flex; gap: 0.25rem; flex-wrap: wrap; }
        .pub-nav a {
            padding: 0.45rem 0.85rem; border-radius: 999px;
            font-size: 0.92rem; font-weight: 700; color: var(--navy-2);
            transition: all .18s ease;
        }
        .pub-nav a:hover { background: var(--soft-blue); color: var(--blue); }
        .pub-nav a.is-active {
            background: linear-gradient(135deg, var(--blue), var(--blue-dark));
            color: #fff; box-shadow: 0 8px 18px -10px rgba(10,91,216,.7);
        }
        .pub-header-actions { display: flex; gap: 0.5rem; align-items: center; }
        .pub-btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 0.4rem;
            border: 0; border-radius: 12px; padding: 0.6rem 1.15rem;
            font-family: inherit; font-weight: 800; font-size: 0.92rem;
            cursor: pointer; transition: all .18s ease; white-space: nowrap;
        }
        .pub-btn-primary {
            background: linear-gradient(135deg, var(--blue), var(--blue-dark));
            color: #fff; box-shadow: 0 10px 24px -12px rgba(10,91,216,.75);
        }
        .pub-btn-primary:hover { transform: translateY(-1px); }
        .pub-btn-ghost {
            background: #fff; color: var(--blue);
            border: 1.5px solid rgba(10,91,216,.35);
        }
        .pub-btn-ghost:hover { background: var(--soft-blue); }
        .pub-btn-teal {
            background: linear-gradient(135deg, var(--teal), var(--teal-bright));
            color: #fff; box-shadow: 0 10px 24px -12px rgba(0,179,166,.7);
        }
        .pub-btn-lg { padding: 0.85rem 1.6rem; font-size: 1rem; border-radius: 14px; }
        .pub-burger { display: none; background: none; border: 0; font-size: 1.4rem; color: var(--navy); cursor: pointer; }

        /* ===== Hero ===== */
        .pub-hero {
            position: relative; overflow: hidden;
            background:
                radial-gradient(900px 420px at 85% -10%, rgba(0,179,166,.22), transparent 55%),
                radial-gradient(700px 380px at 10% 110%, rgba(10,91,216,.2), transparent 55%),
                linear-gradient(135deg, #0B2244 0%, var(--navy) 45%, #0E4A62 100%);
            color: #fff;
            padding: 4.5rem 0 5rem;
        }
        .pub-hero::after {
            content: '';
            position: absolute; left: 0; right: 0; bottom: 0; height: 48px;
            background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 600 40' preserveAspectRatio='none'%3E%3Cpath d='M0,20 H120 L135,20 L148,6 L162,34 L176,20 H300 L315,20 L328,6 L342,34 L356,20 H600' fill='none' stroke='%2300C2B4' stroke-width='2' opacity='0.5'/%3E%3C/svg%3E") repeat-x bottom / 600px 48px;
            animation: ecgSlide 14s linear infinite;
            pointer-events: none;
        }
        @keyframes ecgSlide { from { background-position: 0 bottom; } to { background-position: -600px bottom; } }
        .pub-hero-grid {
            display: grid; grid-template-columns: 1.15fr 0.85fr;
            gap: 2.5rem; align-items: center; position: relative; z-index: 1;
        }
        .pub-kicker {
            display: inline-flex; align-items: center; gap: 0.4rem;
            background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.2);
            padding: 0.35rem 0.9rem; border-radius: 999px;
            font-size: 0.82rem; font-weight: 800; color: #A8F0E6;
            margin-bottom: 1.1rem;
        }
        .pub-hero h1 {
            font-size: clamp(1.9rem, 4vw, 3.1rem);
            font-weight: 900; line-height: 1.28; letter-spacing: -0.02em;
        }
        .pub-hero h1 .accent {
            background: linear-gradient(90deg, #5EEAD4, #93C5FD);
            -webkit-background-clip: text; background-clip: text; color: transparent;
        }
        .pub-hero-lead {
            margin-top: 1rem; font-size: 1.05rem; line-height: 1.9;
            color: rgba(255,255,255,.82); max-width: 34rem;
        }
        .pub-hero-cta { display: flex; flex-wrap: wrap; gap: 0.75rem; margin-top: 1.75rem; }
        .pub-hero-stats {
            display: grid; grid-template-columns: repeat(3, 1fr);
            gap: 0.85rem; margin-top: 2.25rem;
        }
        .pub-stat {
            background: rgba(255,255,255,.08);
            border: 1px solid rgba(255,255,255,.14);
            border-radius: 14px; padding: 0.95rem 1rem;
            backdrop-filter: blur(6px);
        }
        .pub-stat b { display: block; font-size: 1.45rem; font-weight: 900; color: #5EEAD4; }
        .pub-stat span { font-size: 0.8rem; color: rgba(255,255,255,.75); font-weight: 600; }
        .pub-hero-card {
            background: rgba(255,255,255,.97);
            border-radius: 22px; padding: 1.5rem;
            box-shadow: 0 30px 70px -30px rgba(0,0,0,.55);
            color: var(--navy);
        }
        .pub-hero-card h3 { font-size: 1.05rem; font-weight: 900; margin-bottom: 0.75rem; }
        .pub-progress-demo { margin-top: 0.75rem; }
        .pub-progress-demo .row {
            display: flex; justify-content: space-between; font-size: 0.82rem;
            font-weight: 700; margin-bottom: 0.35rem; color: var(--navy-2);
        }
        .pub-bar {
            height: 9px; border-radius: 999px; background: var(--soft-blue);
            overflow: hidden;
        }
        .pub-bar > i {
            display: block; height: 100%; border-radius: inherit;
            background: linear-gradient(90deg, var(--blue), var(--teal));
        }

        /* ===== Sections ===== */
        .pub-section { padding: 3.5rem 0; }
        .pub-section-head {
            display: flex; align-items: end; justify-content: space-between;
            gap: 1rem; margin-bottom: 1.75rem; flex-wrap: wrap;
        }
        .pub-section-kicker {
            font-size: 0.8rem; font-weight: 800; color: var(--teal);
            display: inline-flex; gap: 0.35rem; align-items: center;
        }
        .pub-section-title { font-size: clamp(1.4rem, 2.5vw, 1.9rem); font-weight: 900; color: var(--navy); }
        .pub-section-sub { color: #64748b; font-size: 0.95rem; margin-top: 0.35rem; }
        .pub-link-more {
            font-weight: 800; color: var(--blue); font-size: 0.92rem;
            display: inline-flex; gap: 0.35rem; align-items: center;
        }
        .pub-link-more:hover { color: var(--teal); }

        /* ===== Category tiles ===== */
        .pub-cats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; }
        .pub-cat {
            background: #fff; border: 1px solid var(--line); border-radius: var(--radius);
            padding: 1.35rem; transition: all .2s ease; position: relative; overflow: hidden;
        }
        .pub-cat::before {
            content: ''; position: absolute; inset: 0 0 auto 0; height: 4px;
            background: linear-gradient(90deg, var(--blue), var(--teal));
            opacity: 0; transition: opacity .2s;
        }
        .pub-cat:hover { transform: translateY(-4px); box-shadow: var(--shadow); }
        .pub-cat:hover::before { opacity: 1; }
        .pub-cat-ico {
            width: 48px; height: 48px; border-radius: 14px;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 1.35rem; background: var(--soft-blue); margin-bottom: 0.85rem;
        }
        .pub-cat h3 { font-size: 1.02rem; font-weight: 800; }
        .pub-cat p { font-size: 0.84rem; color: #64748b; margin-top: 0.35rem; }
        .pub-cat .count { margin-top: 0.75rem; font-size: 0.8rem; font-weight: 800; color: var(--teal); }

        /* ===== Course cards ===== */
        .pub-courses { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.15rem; }
        .pub-course {
            background: #fff; border: 1px solid var(--line); border-radius: var(--radius);
            overflow: hidden; display: flex; flex-direction: column;
            transition: all .22s ease;
        }
        .pub-course:hover { transform: translateY(-5px); box-shadow: var(--shadow); border-color: rgba(0,179,166,.35); }
        .pub-course-cover {
            height: 140px; position: relative;
            background:
                radial-gradient(200px 100px at 80% 20%, rgba(0,179,166,.35), transparent 60%),
                linear-gradient(135deg, var(--navy) 0%, var(--blue) 70%, var(--teal) 100%);
            display: flex; align-items: center; justify-content: center;
            color: rgba(255,255,255,.9); font-size: 2.2rem;
        }
        .pub-course-badge {
            position: absolute; top: 0.75rem; right: 0.75rem;
            background: rgba(255,255,255,.95); color: var(--blue);
            font-size: 0.72rem; font-weight: 800; padding: 0.25rem 0.65rem;
            border-radius: 999px;
        }
        .pub-course-badge.free { color: var(--teal); }
        .pub-course-body { padding: 1.05rem 1.1rem 1.2rem; display: flex; flex-direction: column; flex: 1; }
        .pub-course-meta { display: flex; flex-wrap: wrap; gap: 0.4rem; margin-bottom: 0.55rem; }
        .pub-chip {
            font-size: 0.7rem; font-weight: 800; padding: 0.2rem 0.55rem;
            border-radius: 999px; background: var(--soft-blue); color: var(--blue);
        }
        .pub-chip.teal { background: var(--soft-teal); color: #007A70; }
        .pub-course h3 { font-size: 0.98rem; font-weight: 800; line-height: 1.45; flex: 1; }
        .pub-course-foot {
            margin-top: 0.85rem; padding-top: 0.75rem;
            border-top: 1px dashed var(--line);
            display: flex; align-items: center; justify-content: space-between;
            font-size: 0.8rem; color: #64748b; font-weight: 700;
        }
        .pub-course-foot .go { color: var(--blue); font-weight: 800; }

        /* ===== Why strip ===== */
        .pub-why {
            background: #fff; border: 1px solid var(--line); border-radius: 22px;
            padding: 2rem; display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.25rem;
            box-shadow: var(--shadow);
        }
        .pub-why-item { text-align: center; padding: 0.5rem; }
        .pub-why-item .ico {
            width: 56px; height: 56px; margin: 0 auto 0.75rem; border-radius: 16px;
            background: linear-gradient(135deg, var(--soft-blue), var(--soft-teal));
            display: flex; align-items: center; justify-content: center; font-size: 1.4rem;
        }
        .pub-why-item h4 { font-size: 0.98rem; font-weight: 800; }
        .pub-why-item p { font-size: 0.82rem; color: #64748b; margin-top: 0.3rem; line-height: 1.7; }

    
    .pub-chip-blue { background: rgba(10,91,216,.1); color: #0A5BD8; }
    .pub-chip-teal { background: rgba(0,179,166,.14); color: #008C82; }
    .pub-meta-row { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; margin-bottom: .5rem; }


    .pub-footer-social { display: flex; gap: .6rem; margin-top: .75rem; }
    .pub-footer-social a {
        width: 36px; height: 36px;
        border-radius: 10px;
        background: rgba(255,255,255,.1);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        font-size: .95rem;
        transition: background .15s ease;
    }
    .pub-footer-social a:hover { background: rgba(0,179,166,.35); }

    /* ===== Page hero (inner pages) ===== */
        .pub-page-hero {
            background:
                radial-gradient(700px 280px at 90% -20%, rgba(0,179,166,.25), transparent 55%),
                linear-gradient(135deg, var(--navy), #0E4A62);
            color: #fff; padding: 3rem 0 2.5rem;
            position: relative; overflow: hidden;
        }
        .pub-page-hero h1 { font-size: clamp(1.6rem, 3vw, 2.4rem); font-weight: 900; }
        .pub-page-hero p { margin-top: 0.6rem; color: rgba(255,255,255,.8); max-width: 40rem; line-height: 1.8; }
        .pub-breadcrumb { display: flex; gap: 0.4rem; font-size: 0.82rem; color: rgba(255,255,255,.65); margin-bottom: 0.85rem; font-weight: 600; }
        .pub-breadcrumb a:hover { color: #5EEAD4; }

        /* ===== Toolbar / filters ===== */
        .pub-toolbar {
            display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: center;
            background: #fff; border: 1px solid var(--line); border-radius: var(--radius);
            padding: 1rem; margin: -1.5rem auto 1.75rem; position: relative; z-index: 2;
            box-shadow: var(--shadow); width: min(1180px, 92%);
        }
        .pub-input, .pub-select {
            font-family: inherit; font-size: 0.92rem; font-weight: 600;
            border: 1.5px solid var(--line); border-radius: 12px;
            padding: 0.65rem 0.95rem; background: var(--ice); color: var(--navy);
            min-width: 160px; flex: 1;
        }
        .pub-input:focus, .pub-select:focus {
            outline: none; border-color: var(--blue);
            background: #fff; box-shadow: 0 0 0 4px rgba(10,91,216,.12);
        }
        .pub-filters { display: flex; flex-wrap: wrap; gap: 0.65rem; width: 100%; }
        .pub-chips { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1.5rem; }
        .pub-chip-btn {
            border: 1.5px solid var(--line); background: #fff; color: var(--navy-2);
            border-radius: 999px; padding: 0.45rem 1rem; font-family: inherit;
            font-size: 0.86rem; font-weight: 800; cursor: pointer; transition: all .18s;
        }
        .pub-chip-btn:hover { border-color: rgba(0,179,166,.5); color: var(--teal); }
        .pub-chip-btn.is-active {
            background: linear-gradient(135deg, var(--blue), var(--teal));
            border-color: transparent; color: #fff;
            box-shadow: 0 8px 20px -10px rgba(10,91,216,.65);
        }

        /* ===== Course detail ===== */
        .pub-detail-grid { display: grid; grid-template-columns: 1fr 340px; gap: 1.5rem; align-items: start; }
        .pub-panel {
            background: #fff; border: 1px solid var(--line);
            border-radius: var(--radius); padding: 1.5rem;
        }
        .pub-panel + .pub-panel { margin-top: 1.15rem; }
        .pub-panel h2 {
            font-size: 1.15rem; font-weight: 900; margin-bottom: 1rem;
            padding-bottom: 0.65rem; border-bottom: 2px solid var(--soft-blue);
            display: flex; align-items: center; gap: 0.45rem;
        }
        .pub-tabs { display: flex; gap: 0.35rem; flex-wrap: wrap; border-bottom: 2px solid var(--soft-blue); margin-bottom: 1.25rem; }
        .pub-tab {
            padding: 0.65rem 1.1rem; font-weight: 800; font-size: 0.92rem;
            color: #64748b; border: 0; background: none; font-family: inherit;
            cursor: pointer; border-bottom: 3px solid transparent; margin-bottom: -2px;
        }
        .pub-tab.is-active { color: var(--blue); border-bottom-color: var(--blue); }
        .pub-tab-pane { display: none; }
        .pub-tab-pane.is-active { display: block; }
        .pub-check-list { list-style: none; display: grid; gap: 0.55rem; }
        .pub-check-list li {
            display: flex; gap: 0.55rem; align-items: start;
            font-size: 0.94rem; line-height: 1.75; color: var(--navy-2);
        }
        .pub-check-list li::before {
            content: '✓'; flex-shrink: 0; width: 22px; height: 22px; border-radius: 50%;
            background: var(--soft-teal); color: #007A70; font-weight: 900; font-size: 0.75rem;
            display: inline-flex; align-items: center; justify-content: center; margin-top: 0.15rem;
        }
        .pub-module {
            border: 1px solid var(--line); border-radius: 14px;
            overflow: hidden; margin-bottom: 0.75rem;
        }
        .pub-module-head {
            display: flex; align-items: center; gap: 0.65rem;
            padding: 0.85rem 1rem; background: linear-gradient(90deg, rgba(15,45,74,.05), rgba(0,179,166,.07));
            font-weight: 800; font-size: 0.95rem;
        }
        .pub-module-num {
            width: 30px; height: 30px; border-radius: 9px;
            background: linear-gradient(135deg, var(--blue), var(--teal));
            color: #fff; font-size: 0.8rem; font-weight: 900;
            display: inline-flex; align-items: center; justify-content: center;
        }
        .pub-module-lessons { list-style: none; }
        .pub-module-lessons li {
            display: flex; align-items: center; justify-content: space-between;
            gap: 0.75rem; padding: 0.7rem 1rem; border-top: 1px solid rgba(15,45,74,.06);
            font-size: 0.9rem; font-weight: 600; color: var(--navy-2);
        }
        .pub-module-lessons .dur { font-size: 0.78rem; color: #94a3b8; font-weight: 700; }
        .pub-lesson-idx {
            width: 24px; height: 24px; border-radius: 50%; background: var(--soft-blue);
            color: var(--blue); font-size: 0.7rem; font-weight: 800;
            display: inline-flex; align-items: center; justify-content: center; margin-left: 0.5rem;
        }
        .pub-side-card {
            background: #fff; border: 1px solid var(--line); border-radius: var(--radius);
            padding: 1.4rem; position: sticky; top: 90px; box-shadow: var(--shadow);
        }
        .pub-price { font-size: 1.85rem; font-weight: 900; color: var(--blue); }
        .pub-price small { font-size: 0.85rem; color: #64748b; font-weight: 700; }
        .pub-side-meta { display: grid; gap: 0.55rem; margin: 1.1rem 0; }
        .pub-side-meta div {
            display: flex; justify-content: space-between; font-size: 0.88rem;
            font-weight: 700; color: var(--navy-2);
            padding: 0.45rem 0; border-bottom: 1px dashed var(--line);
        }
        .pub-side-meta span { color: #64748b; }
        .pub-instructor {
            display: flex; gap: 0.75rem; align-items: center;
            background: var(--soft-blue); border-radius: 14px; padding: 0.9rem; margin-top: 1rem;
        }
        .pub-avatar {
            width: 48px; height: 48px; border-radius: 50%;
            background: linear-gradient(135deg, var(--blue), var(--teal));
            color: #fff; font-weight: 900; font-size: 1.1rem;
            display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .pub-instructor b { display: block; font-size: 0.95rem; }
        .pub-instructor small { color: #64748b; font-weight: 600; }

        /* ===== Tracks ===== */
        .pub-tracks { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1.25rem; }
        .pub-track {
            background: #fff; border: 1px solid var(--line); border-radius: 20px;
            padding: 1.6rem; display: flex; gap: 1.15rem; transition: all .2s;
            position: relative; overflow: hidden;
        }
        .pub-track::before {
            content: ''; position: absolute; inset: 0 0 auto 0; height: 5px;
            background: linear-gradient(90deg, var(--blue), var(--teal));
        }
        .pub-track:hover { transform: translateY(-4px); box-shadow: var(--shadow); }
        .pub-track-ico {
            width: 64px; height: 64px; border-radius: 18px; flex-shrink: 0;
            background: linear-gradient(135deg, var(--soft-blue), var(--soft-teal));
            display: flex; align-items: center; justify-content: center; font-size: 1.7rem;
        }
        .pub-track h3 { font-size: 1.15rem; font-weight: 900; }
        .pub-track p { color: #64748b; font-size: 0.9rem; line-height: 1.8; margin-top: 0.35rem; }
        .pub-track .count { margin-top: 0.65rem; font-weight: 800; color: var(--teal); font-size: 0.85rem; }

        /* ===== Empty ===== */
        .pub-empty {
            text-align: center; padding: 3.5rem 1rem;
            background: #fff; border: 1.5px dashed var(--line); border-radius: var(--radius);
            color: #64748b;
        }
        .pub-empty .heart { font-size: 2.4rem; margin-bottom: 0.5rem; }
        .pub-empty h3 { color: var(--navy); font-weight: 900; }

        /* ===== Pagination ===== */
        .pub-pagination { display: flex; justify-content: center; gap: 0.4rem; margin-top: 2rem; flex-wrap: wrap; }
        .pub-pagination a, .pub-pagination span {
            min-width: 40px; height: 40px; padding: 0 0.75rem;
            display: inline-flex; align-items: center; justify-content: center;
            border-radius: 10px; font-weight: 800; font-size: 0.88rem;
            background: #fff; border: 1.5px solid var(--line); color: var(--navy-2);
        }
        .pub-pagination .active, .pub-pagination a:hover {
            background: linear-gradient(135deg, var(--blue), var(--teal));
            color: #fff; border-color: transparent;
        }

        /* ===== Footer ===== */
        .pub-footer {
            margin-top: auto; background: linear-gradient(135deg, #0A1E38, var(--navy) 55%, #0E4A62);
            color: rgba(255,255,255,.8); padding-top: 3rem;
        }
        .pub-footer-grid {
            display: grid; grid-template-columns: 1.4fr 1fr 1fr 1fr;
            gap: 2rem; padding-bottom: 2.5rem;
        }
        .pub-footer h4 { color: #fff; font-weight: 900; margin-bottom: 0.9rem; font-size: 0.98rem; }
        .pub-footer a, .pub-footer span {
            display: block; font-size: 0.88rem; padding: 0.3rem 0;
            color: rgba(255,255,255,.72); font-weight: 600;
        }
        .pub-footer a:hover { color: #5EEAD4; }
        .pub-footer-brand p { font-size: 0.9rem; line-height: 1.9; margin: 0.9rem 0; max-width: 18rem; }
        .pub-footer .pub-logo-text strong {
            background: linear-gradient(90deg, #5EEAD4, #93C5FD);
            -webkit-background-clip: text; background-clip: text; color: transparent;
        }
        .pub-footer .pub-logo-text small { color: rgba(255,255,255,.55); }
        .pub-footer-links-inline { display: flex; gap: 0.85rem; flex-wrap: wrap; }
        .pub-footer-links-inline a { display: inline; color: #5EEAD4; }
        .pub-footer-bottom {
            border-top: 1px solid rgba(255,255,255,.1);
            padding: 1.15rem 0; display: flex; justify-content: space-between;
            flex-wrap: wrap; gap: 0.5rem; font-size: 0.8rem; color: rgba(255,255,255,.5);
        }

    
    /* ===== Page hero (instructors / health) ===== */
    .pub-page-hero {
        background: linear-gradient(135deg, #0F2D4A 0%, #163A55 55%, #0A5BD8 140%);
        color: #F5F7FA;
        padding: 3.2rem 0 2.8rem;
        position: relative;
        overflow: hidden;
    }
    .pub-page-hero::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 4px;
        background: linear-gradient(90deg, #0A5BD8, #00B3A6, #0A5BD8);
    }
    .pub-page-hero h1 { font-size: clamp(1.7rem, 4vw, 2.4rem); font-weight: 900; margin: .4rem 0 .6rem; }
    .pub-page-hero p { opacity: .88; max-width: 42rem; line-height: 1.9; }
    .pub-breadcrumb { font-size: .85rem; opacity: .75; margin-bottom: .4rem; }
    .pub-breadcrumb a { color: #5EEAD4; text-decoration: none; }

    /* Instructors grid */
    .pub-instructors-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 1.25rem;
    }
    .pub-instructor-card {
        background: #fff;
        border: 1px solid rgba(10,91,216,.14);
        border-radius: 18px;
        padding: 1.4rem;
        box-shadow: 0 14px 40px -24px rgba(15,45,74,.35);
        display: flex;
        flex-direction: column;
        gap: .9rem;
        transition: transform .2s ease, box-shadow .2s ease;
    }
    .pub-instructor-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 18px 44px -20px rgba(10,91,216,.35);
    }
    .pub-instructor-top { display: flex; align-items: center; gap: .9rem; }
    .pub-instructor-meta h3 { font-size: 1.05rem; font-weight: 900; color: #0F2D4A; margin-bottom: .35rem; }
    .pub-avatar {
        width: 52px; height: 52px;
        border-radius: 50%;
        background: linear-gradient(135deg, #0A5BD8, #00B3A6);
        color: #fff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 900;
        font-size: 1.2rem;
        flex-shrink: 0;
        overflow: hidden;
    }
    .pub-avatar-lg { width: 64px; height: 64px; font-size: 1.4rem; }
    .pub-instructor-stats {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: .6rem;
        background: #F5F7FA;
        border-radius: 12px;
        padding: .75rem .9rem;
    }
    .pub-instructor-stats div { text-align: center; }
    .pub-instructor-stats b { display: block; color: #0A5BD8; font-size: 1rem; font-weight: 900; }
    .pub-instructor-stats span { font-size: .75rem; color: #64748B; font-weight: 700; }
    .pub-instructor-courses { list-style: none; margin: 0; padding: 0; display: grid; gap: .45rem; }
    .pub-instructor-courses a {
        font-size: .88rem;
        font-weight: 700;
        color: #0F2D4A;
        text-decoration: none;
        display: block;
        padding: .45rem .6rem;
        background: rgba(10,91,216,.06);
        border-radius: 8px;
    }
    .pub-instructor-courses a:hover { color: #0A5BD8; background: rgba(10,91,216,.12); }
    .pub-btn-block { display: block; width: 100%; text-align: center; }
    .pub-muted { color: #94A3B8; }

    /* Health platform */
    .pub-health-hero-grid {
        display: grid;
        grid-template-columns: 1.4fr .8fr;
        gap: 1.5rem;
        align-items: center;
    }
    .pub-health-search {
        display: flex;
        gap: .6rem;
        margin-top: 1.2rem;
        background: rgba(255,255,255,.12);
        border: 1px solid rgba(255,255,255,.22);
        border-radius: 999px;
        padding: .35rem .35rem .35rem 1.1rem;
        max-width: 34rem;
    }
    .pub-health-search input[type="search"] {
        flex: 1;
        border: 0;
        background: transparent;
        color: #fff;
        font-size: .95rem;
        outline: none;
        min-width: 0;
    }
    .pub-health-search input::placeholder { color: rgba(245,247,250,.65); }
    .pub-health-badges { display: flex; flex-direction: column; gap: .75rem; align-items: flex-start; }
    .pub-float-badge {
        background: #fff;
        color: #0F2D4A;
        font-weight: 800;
        font-size: .88rem;
        padding: .7rem 1.1rem;
        border-radius: 14px;
        box-shadow: 0 12px 30px -16px rgba(0,0,0,.45);
    }
    .pub-cat-bar {
        display: flex;
        flex-wrap: wrap;
        gap: .55rem;
        margin-bottom: 1.5rem;
        background: #fff;
        border: 1px solid rgba(10,91,216,.12);
        border-radius: 16px;
        padding: .7rem;
    }
    .pub-cat-tab {
        padding: .55rem 1rem;
        border-radius: 999px;
        font-size: .86rem;
        font-weight: 800;
        color: #0F2D4A;
        text-decoration: none;
        background: #F5F7FA;
        transition: all .15s ease;
    }
    .pub-cat-tab:hover { background: rgba(10,91,216,.1); color: #0A5BD8; }
    .pub-cat-tab.is-active {
        background: linear-gradient(135deg, #0A5BD8, #073F9E);
        color: #fff;
        box-shadow: 0 8px 20px -10px rgba(10,91,216,.7);
    }
    .pub-health-layout {
        display: grid;
        grid-template-columns: 1fr 300px;
        gap: 1.5rem;
        align-items: start;
    }
    .pub-section-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1rem;
    }
    .pub-health-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
        gap: 1.1rem;
    }
    .pub-health-card {
        background: #fff;
        border: 1px solid rgba(10,91,216,.12);
        border-radius: 16px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        transition: transform .2s ease, box-shadow .2s ease;
    }
    .pub-health-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 16px 36px -22px rgba(10,91,216,.45);
    }
    .pub-health-cover {
        position: relative;
        aspect-ratio: 16/10;
        background: linear-gradient(135deg, #0F2D4A, #0A5BD8 70%, #00B3A6);
        overflow: hidden;
    }
    .pub-health-cover img { width: 100%; height: 100%; object-fit: cover; }
    .pub-health-cover-fallback {
        width: 100%; height: 100%;
        display: flex; align-items: center; justify-content: center;
        font-size: 2.4rem;
    }
    .pub-type-badge {
        position: absolute;
        top: .65rem; right: .65rem;
        background: rgba(255,255,255,.95);
        color: #0A5BD8;
        font-size: .75rem;
        font-weight: 900;
        padding: .3rem .65rem;
        border-radius: 999px;
    }
    .pub-health-body { padding: .95rem 1rem 1.1rem; display: flex; flex-direction: column; gap: .45rem; flex: 1; }
    .pub-health-body h3 { font-size: .98rem; font-weight: 900; color: #0F2D4A; line-height: 1.5; }
    .pub-health-body p { font-size: .84rem; color: #64748B; line-height: 1.7; flex: 1; }
    .pub-read-time { font-size: .75rem; color: #94A3B8; font-weight: 700; }
    .pub-health-side { display: grid; gap: 1.1rem; position: sticky; top: 5.5rem; }
    .pub-side-title { font-size: .95rem; font-weight: 900; color: #0F2D4A; margin-bottom: .85rem; }
    .pub-most-read { list-style: none; margin: 0; padding: 0; display: grid; gap: .75rem; }
    .pub-most-read li { display: flex; gap: .7rem; align-items: flex-start; }
    .pub-most-num {
        width: 26px; height: 26px;
        border-radius: 8px;
        background: rgba(10,91,216,.1);
        color: #0A5BD8;
        font-size: .78rem;
        font-weight: 900;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .pub-most-read b { display: block; font-size: .84rem; color: #0F2D4A; line-height: 1.5; }
    .pub-most-read small { font-size: .72rem; color: #94A3B8; font-weight: 700; }
    .pub-newsletter {
        background: linear-gradient(160deg, #0F2D4A, #0A5BD8 140%);
        color: #F5F7FA;
        border: 0;
        text-align: center;
    }
    .pub-newsletter-ico { font-size: 1.8rem; margin-bottom: .4rem; }
    .pub-newsletter h3 { color: #fff; font-weight: 900; margin-bottom: .4rem; }
    .pub-newsletter p { font-size: .84rem; opacity: .85; line-height: 1.7; margin-bottom: .9rem; }
    .pub-newsletter input[type="email"] {
        width: 100%;
        border: 1px solid rgba(255,255,255,.25);
        background: rgba(255,255,255,.12);
        color: #fff;
        border-radius: 10px;
        padding: .7rem .9rem;
        margin-bottom: .6rem;
        font-size: .9rem;
        outline: none;
    }
    .pub-newsletter input::placeholder { color: rgba(245,247,250,.6); }

    @media (max-width: 900px) {
        .pub-health-hero-grid { grid-template-columns: 1fr; }
        .pub-health-badges { flex-direction: row; flex-wrap: wrap; }
        .pub-health-layout { grid-template-columns: 1fr; }
        .pub-health-side { position: static; }
    }

    /* ===== Responsive ===== */
        @media (max-width: 1024px) {
            .pub-courses { grid-template-columns: repeat(2, 1fr); }
            .pub-cats { grid-template-columns: repeat(2, 1fr); }
            .pub-why { grid-template-columns: repeat(2, 1fr); }
            .pub-detail-grid { grid-template-columns: 1fr; }
            .pub-side-card { position: static; }
            .pub-hero-grid { grid-template-columns: 1fr; }
            .pub-footer-grid { grid-template-columns: 1fr 1fr; }
            .pub-tracks { grid-template-columns: 1fr; }
        }
        @media (max-width: 720px) {
            .pub-nav {
                display: none; position: absolute; top: 100%; left: 0; right: 0;
                background: #fff; flex-direction: column; padding: 0.75rem;
                border-bottom: 1px solid var(--line); box-shadow: var(--shadow);
            }
            .pub-nav.is-open { display: flex; }
            .pub-burger { display: block; }
            .pub-header { position: relative; }
            .pub-header-inner { position: relative; }
            .pub-courses, .pub-cats, .pub-why { grid-template-columns: 1fr; }
            .pub-hero-stats { grid-template-columns: 1fr; }
            .pub-footer-grid { grid-template-columns: 1fr; }
            .pub-header-actions .pub-btn-ghost { display: none; }
        }
    </style>
</head>
<body>
    @include('public.partials.header')

    <main style="flex:1">
        @yield('content')
    </main>

    @include('public.partials.footer')
</body>
</html>
