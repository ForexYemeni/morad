<!DOCTYPE html>
<html lang="ar" dir="rtl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Medvion') }}</title>

        <!-- خط عربي فاخر -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            :root {
                --mv-blue: #2563eb;
                --mv-blue-deep: #1d4ed8;
                --mv-navy: #0f2a5c;
                --mv-teal: #0d9488;
                --mv-teal-bright: #14b8a6;
                --mv-ice: #f4f8fd;
            }

            * { font-family: 'Tajawal', 'Segoe UI', Tahoma, sans-serif !important; }

            body {
                min-height: 100vh;
                background: linear-gradient(145deg, #0b1f45 0%, #0f2a5c 38%, #143a75 68%, #0d5e63 100%);
                overflow-x: hidden;
            }

            /* شبكة نقاط طبية خفيفة */
            body::before {
                content: '';
                position: fixed;
                inset: 0;
                background-image: radial-gradient(rgba(255,255,255,0.05) 1px, transparent 1px);
                background-size: 32px 32px;
                pointer-events: none;
            }

            /* هالات متوهجة (أزرق + teal طبي) */
            .glow {
                position: fixed;
                width: 480px;
                height: 480px;
                border-radius: 50%;
                filter: blur(120px);
                opacity: 0.28;
                pointer-events: none;
            }
            .glow-1 { top: -120px; right: -120px; background: #3b82f6; }
            .glow-2 { bottom: -120px; left: -120px; background: #14b8a6; }

            /* بطاقة زجاجية */
            .glass-card {
                background: rgba(255, 255, 255, 0.07);
                backdrop-filter: blur(24px);
                -webkit-backdrop-filter: blur(24px);
                border: 1px solid rgba(255, 255, 255, 0.14);
                box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5),
                            inset 0 1px 0 rgba(255, 255, 255, 0.12);
            }

            /* شعار المنصة */
            .mv-brand {
                display: flex;
                align-items: center;
                gap: 10px;
                justify-content: center;
                margin-bottom: 6px;
            }
            .mv-brand .mv-mark {
                width: 44px;
                height: 44px;
                border-radius: 12px;
                background: linear-gradient(135deg, #2563eb, #0d9488);
                display: flex;
                align-items: center;
                justify-content: center;
                font-weight: 900;
                font-size: 22px;
                color: #fff;
                box-shadow: 0 8px 20px -6px rgba(37, 99, 235, 0.6);
                position: relative;
            }
            .mv-brand .mv-mark::after {
                content: '♥';
                position: absolute;
                bottom: -6px;
                left: -6px;
                font-size: 13px;
                color: #14b8a6;
                background: #0f2a5c;
                border-radius: 50%;
                width: 18px;
                height: 18px;
                display: flex;
                align-items: center;
                justify-content: center;
                border: 2px solid #0f2a5c;
            }
            .mv-brand .mv-name {
                font-size: 26px;
                font-weight: 900;
                letter-spacing: -0.5px;
                background: linear-gradient(90deg, #ffffff, #93c5fd 60%, #5eead4);
                -webkit-background-clip: text;
                background-clip: text;
                color: transparent;
            }
            .mv-tagline {
                text-align: center;
                color: rgba(203, 213, 225, 0.85);
                font-size: 13px;
                margin-bottom: 22px;
                letter-spacing: 0.3px;
            }

            /* حقول إدخال فاخرة */
            .lux-input {
                background: rgba(11, 31, 69, 0.55);
                border: 1.5px solid rgba(255, 255, 255, 0.14);
                border-radius: 14px;
                padding: 14px 18px;
                width: 100%;
                color: #f1f5f9;
                font-size: 15px;
                transition: all 0.25s ease;
                outline: none;
            }
            .lux-input::placeholder { color: #7d93b8; }
            .lux-input:focus {
                border-color: #14b8a6;
                box-shadow: 0 0 0 4px rgba(20, 184, 166, 0.18);
                background: rgba(11, 31, 69, 0.75);
            }

            .lux-label {
                display: block;
                color: #cbd5e1;
                font-size: 14px;
                font-weight: 500;
                margin-bottom: 8px;
            }

            /* زر رئيسي (أزرق ملكي → teal) */
            .lux-btn {
                width: 100%;
                padding: 15px;
                border-radius: 14px;
                font-size: 16px;
                font-weight: 700;
                color: #fff;
                background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 55%, #0d9488 130%);
                border: none;
                cursor: pointer;
                transition: all 0.3s ease;
                box-shadow: 0 8px 24px -6px rgba(37, 99, 235, 0.55);
                letter-spacing: 0.2px;
                position: relative;
                overflow: hidden;
            }
            .lux-btn::after {
                content: '';
                position: absolute;
                inset: 0;
                background: linear-gradient(135deg, transparent 30%, rgba(255,255,255,0.18) 50%, transparent 70%);
                transform: translateX(-120%);
                transition: transform 0.5s ease;
            }
            .lux-btn:hover::after { transform: translateX(120%); }
            .lux-btn:hover {
                transform: translateY(-2px);
                box-shadow: 0 12px 32px -6px rgba(37, 99, 235, 0.7);
            }
            .lux-btn:active { transform: translateY(0); }

            /* روابط */
            .lux-link {
                color: #5eead4;
                text-decoration: none;
                font-weight: 500;
                transition: color 0.2s;
            }
            .lux-link:hover { color: #99f6e4; text-decoration: underline; }

            /* بطاقة اختيار الدور */
            .role-card {
                background: rgba(11, 31, 69, 0.5);
                border: 1.5px solid rgba(255, 255, 255, 0.12);
                border-radius: 16px;
                padding: 20px 16px;
                cursor: pointer;
                transition: all 0.25s ease;
                text-align: center;
            }
            .role-card:hover {
                border-color: rgba(20, 184, 166, 0.55);
                background: rgba(13, 94, 99, 0.35);
                transform: translateY(-2px);
            }
            .role-card.active {
                border-color: #14b8a6;
                background: rgba(13, 148, 136, 0.18);
                box-shadow: 0 0 0 3px rgba(20, 184, 166, 0.25);
            }
            .role-card .role-icon {
                font-size: 36px;
                margin-bottom: 8px;
                display: block;
            }
            .role-card .role-title {
                color: #f1f5f9;
                font-weight: 700;
                font-size: 16px;
            }
            .role-card .role-desc {
                color: #94a3b8;
                font-size: 12.5px;
                margin-top: 4px;
            }

            /* شارة صغيرة أعلى البطاقة */
            .mv-badge {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                background: rgba(20, 184, 166, 0.16);
                border: 1px solid rgba(20, 184, 166, 0.4);
                color: #5eead4;
                font-size: 12px;
                font-weight: 700;
                padding: 5px 14px;
                border-radius: 999px;
                margin-bottom: 16px;
            }
            .mv-badge .dot {
                width: 7px;
                height: 7px;
                border-radius: 50%;
                background: #14b8a6;
                box-shadow: 0 0 8px #14b8a6;
            }


            /* ===== نبض القلب الطبي المتحرك (ECG) ===== */
            .ecg-wrap {
                width: 100%;
                max-width: 420px;
                margin: 18px auto 6px;
                opacity: 0.95;
                filter: drop-shadow(0 0 10px rgba(20, 184, 166, 0.35));
            }
            .ecg-svg {
                width: 100%;
                height: 64px;
                display: block;
                overflow: visible;
            }
            .ecg-dot {
                filter: drop-shadow(0 0 6px #14b8a6);
            }

            /* نبض الشعار (قلب ينبض) */
            .mv-mark {
                animation: mvHeartbeat 1.6s ease-in-out infinite;
                transform-origin: center center;
            }
            @keyframes mvHeartbeat {
                0%, 100% { transform: scale(1); }
                14% { transform: scale(1.08); }
                28% { transform: scale(1); }
                42% { transform: scale(1.06); }
                56% { transform: scale(1); }
            }

            /* النقطة المضيئة على الشعار */
            .mv-mark::after {
                animation: mvDotPulse 1.6s ease-in-out infinite;
            }
            @keyframes mvDotPulse {
                0%, 100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(20,184,166,0.6); }
                28% { transform: scale(1.25); box-shadow: 0 0 0 6px rgba(20,184,166,0); }
                56% { transform: scale(1); box-shadow: 0 0 0 0 rgba(20,184,166,0); }
            }

            .ecg-footer {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                pointer-events: none;
                opacity: 0.7;
                z-index: 0;
            }

            .fade-in {
                animation: fadeUp 0.6s ease both;
            }
            @keyframes fadeUp {
                from { opacity: 0; transform: translateY(24px); }
                to { opacity: 1; transform: translateY(0); }
            }
        </style>
    </head>
    <body class="antialiased">
        <div class="glow glow-1"></div>
        <div class="glow glow-2"></div>

        {{-- شريط نبض سفلي دائم (زخرفة طبية) --}}
        <div class="ecg-footer" aria-hidden="true">
            <svg viewBox="0 0 1200 60" preserveAspectRatio="none" width="100%" height="46">
                <path d="M0,30 H420 L440,30 L456,8 L472,52 L488,18 L498,30 H700 L720,30 L736,6 L752,54 L768,30 H1200"
                      fill="none" stroke="rgba(20,184,166,0.35)" stroke-width="2"
                      stroke-dasharray="1600" stroke-dashoffset="1600">
                    <animate attributeName="stroke-dashoffset" values="1600;0;0;-1600"
                             keyTimes="0;0.55;0.8;1" dur="5s" repeatCount="indefinite" />
                </path>
            </svg>
        </div>

        {{ $slot }}

        <script>
            // اختيار الدور في صفحة التسجيل
            function selectRole(role) {
                document.querySelectorAll('.role-card').forEach(c => c.classList.remove('active'));
                document.getElementById('card-' + role).classList.add('active');
                document.getElementById('role-input').value = role;
            }
        </script>
    </body>
</html>
