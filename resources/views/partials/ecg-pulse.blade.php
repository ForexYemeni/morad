{{--
    خط نبض القلب الطبي المتحرك (ECG) — Medvion
    يُدرج في صفحة الدخول والتسجيل: يُرسم باستمرار مع توهج متحرك.
--}}
<div class="ecg-wrap" aria-hidden="true">
    <svg class="ecg-svg" viewBox="0 0 600 80" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <linearGradient id="ecgGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                <stop offset="0%" stop-color="#2563eb" stop-opacity="0.15" />
                <stop offset="35%" stop-color="#2563eb" />
                <stop offset="65%" stop-color="#14b8a6" />
                <stop offset="100%" stop-color="#14b8a6" stop-opacity="0.15" />
            </linearGradient>
            <filter id="ecgGlow" x="-20%" y="-20%" width="140%" height="140%">
                <feGaussianBlur stdDeviation="2.5" result="blur" />
                <feMerge>
                    <feMergeNode in="blur" />
                    <feMergeNode in="SourceGraphic" />
                </feMerge>
            </filter>
        </defs>

        <!-- المسار الأساسي الخافت -->
        <path class="ecg-base"
              d="M0,40 H150 L168,40 L182,14 L196,66 L210,26 L220,40 H300 L318,40 L332,8 L346,72 L360,40 H600"
              fill="none" stroke="rgba(148,163,184,0.25)" stroke-width="2" />

        <!-- الخط المتحرك (رسم متكرر) -->
        <path class="ecg-draw"
              d="M0,40 H150 L168,40 L182,14 L196,66 L210,26 L220,40 H300 L318,40 L332,8 L346,72 L360,40 H600"
              fill="none" stroke="url(#ecgGrad)" stroke-width="3"
              stroke-linecap="round" stroke-linejoin="round"
              filter="url(#ecgGlow)"
              stroke-dasharray="900" stroke-dashoffset="900">
            <animate attributeName="stroke-dashoffset"
                     values="900;0;0;-900"
                     keyTimes="0;0.55;0.75;1"
                     dur="3.2s"
                     repeatCount="indefinite" />
        </path>

        <!-- نقطة نابضة تتبع الموجة -->
        <circle class="ecg-dot" r="4" fill="#5eead4">
            <animateMotion dur="3.2s" repeatCount="indefinite" keyPoints="0;1;1;0" keyTimes="0;0.55;0.75;1"
                           calcMode="linear"
                           path="M0,40 H150 L168,40 L182,14 L196,66 L210,26 L220,40 H300 L318,40 L332,8 L346,72 L360,40 H600" />
            <animate attributeName="opacity" values="0;1;1;0" keyTimes="0;0.05;0.9;1" dur="3.2s" repeatCount="indefinite" />
        </circle>
    </svg>
</div>
