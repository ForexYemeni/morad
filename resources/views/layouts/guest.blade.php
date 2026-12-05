<!DOCTYPE html>
<html lang="ar" dir="rtl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'منصة مهارة') }}</title>

        <!-- خط عربي فاخر -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            * { font-family: 'Tajawal', 'Segoe UI', Tahoma, sans-serif !important; }

            body {
                min-height: 100vh;
                background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 40%, #312e81 70%, #4338ca 100%);
                overflow-x: hidden;
            }

            /* شبكة نقاط خفيفة */
            body::before {
                content: '';
                position: fixed;
                inset: 0;
                background-image: radial-gradient(rgba(255,255,255,0.05) 1px, transparent 1px);
                background-size: 32px 32px;
                pointer-events: none;
            }

            /* هالة متوهجة */
            .glow {
                position: fixed;
                width: 480px;
                height: 480px;
                border-radius: 50%;
                filter: blur(120px);
                opacity: 0.25;
                pointer-events: none;
            }
            .glow-1 { top: -120px; right: -120px; background: #818cf8; }
            .glow-2 { bottom: -120px; left: -120px; background: #c084fc; }

            /* بطاقة زجاجية */
            .glass-card {
                background: rgba(255, 255, 255, 0.06);
                backdrop-filter: blur(24px);
                -webkit-backdrop-filter: blur(24px);
                border: 1px solid rgba(255, 255, 255, 0.12);
                box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5),
                            inset 0 1px 0 rgba(255, 255, 255, 0.1);
            }

            /* حقول إدخال فاخرة */
            .lux-input {
                background: rgba(15, 23, 42, 0.5);
                border: 1.5px solid rgba(255, 255, 255, 0.12);
                border-radius: 14px;
                padding: 14px 18px;
                width: 100%;
                color: #f1f5f9;
                font-size: 15px;
                transition: all 0.25s ease;
                outline: none;
            }
            .lux-input::placeholder { color: #64748b; }
            .lux-input:focus {
                border-color: #818cf8;
                box-shadow: 0 0 0 4px rgba(129, 140, 248, 0.15);
                background: rgba(15, 23, 42, 0.7);
            }

            .lux-label {
                display: block;
                color: #cbd5e1;
                font-size: 14px;
                font-weight: 500;
                margin-bottom: 8px;
            }

            /* زر رئيسي */
            .lux-btn {
                width: 100%;
                padding: 15px;
                border-radius: 14px;
                font-size: 16px;
                font-weight: 700;
                color: #fff;
                background: linear-gradient(135deg, #6366f1, #8b5cf6);
                border: none;
                cursor: pointer;
                transition: all 0.3s ease;
                box-shadow: 0 8px 24px -6px rgba(99, 102, 241, 0.5);
                letter-spacing: 0.2px;
            }
            .lux-btn:hover {
                transform: translateY(-2px);
                box-shadow: 0 12px 32px -6px rgba(99, 102, 241, 0.65);
                background: linear-gradient(135deg, #4f46e5, #7c3aed);
            }
            .lux-btn:active { transform: translateY(0); }

            /* روابط */
            .lux-link {
                color: #a5b4fc;
                text-decoration: none;
                font-weight: 500;
                transition: color 0.2s;
            }
            .lux-link:hover { color: #c7d2fe; text-decoration: underline; }

            /* بطاقة اختيار الدور */
            .role-card {
                background: rgba(15, 23, 42, 0.45);
                border: 1.5px solid rgba(255, 255, 255, 0.1);
                border-radius: 16px;
                padding: 20px 16px;
                cursor: pointer;
                transition: all 0.25s ease;
                text-align: center;
            }
            .role-card:hover {
                border-color: rgba(129, 140, 248, 0.5);
                background: rgba(30, 27, 75, 0.5);
                transform: translateY(-2px);
            }
            .role-card.active {
                border-color: #818cf8;
                background: rgba(99, 102, 241, 0.15);
                box-shadow: 0 0 0 3px rgba(129, 140, 248, 0.2);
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
