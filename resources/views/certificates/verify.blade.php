<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التحقق من الشهادة — Medvion</title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Tajawal', 'Segoe UI', Tahoma, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background:
                radial-gradient(900px 500px at 80% -10%, rgba(37,99,235,.14), transparent 55%),
                radial-gradient(700px 480px at 0% 110%, rgba(15,42,92,.12), transparent 50%),
                #f4f8fd;
            padding: 20px;
        }
        .card {
            background: rgba(255,255,255,.94);
            border: 1px solid rgba(37,99,235,.35);
            border-radius: 22px;
            box-shadow: 0 30px 80px -24px rgba(15,42,92,.45);
            max-width: 560px;
            width: 100%;
            overflow: hidden;
        }
        .head {
            background: linear-gradient(135deg, #0f2a5c, #16336b);
            color: #f4f8fd;
            padding: 28px 32px;
            text-align: center;
            position: relative;
        }
        .head::before {
            content: '';
            position: absolute; top: 0; left: 0; right: 0; height: 4px;
            background: linear-gradient(90deg, #2563eb, #14b8a6, #2563eb);
        }
        .head .logo { font-size: 14px; letter-spacing: 3px; color: #14b8a6; font-weight: 700; }
        .head h1 { font-size: 24px; font-weight: 800; margin-top: 6px; }
        .body { padding: 32px; }
        .status {
            display: flex; align-items: center; justify-content: center; gap: 10px;
            padding: 14px; border-radius: 14px; font-weight: 800; font-size: 17px; margin-bottom: 22px;
        }
        .valid { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
        .invalid { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
        .row {
            display: flex; justify-content: space-between; align-items: center;
            padding: 13px 0; border-bottom: 1px dashed rgba(15,42,92,.12);
        }
        .row:last-child { border-bottom: none; }
        .label { color: #64748b; font-size: 14px; }
        .value { font-weight: 700; color: #0f2a5c; text-align: left; }
        .serial { font-family: monospace; letter-spacing: 1px; color: #2563eb !important; }
        .actions { margin-top: 24px; display: flex; gap: 10px; }
        .btn {
            flex: 1; text-align: center; text-decoration: none; padding: 13px;
            border-radius: 12px; font-weight: 800; font-size: 15px; transition: .15s;
        }
        .btn-gold { background: linear-gradient(135deg, #2563eb, #1d4ed8); color: #14100a; }
        .btn-gold:hover { filter: brightness(1.06); transform: translateY(-1px); }
        .btn-ghost { background: #f1f5f9; color: #334155; border: 1px solid #e2e8f0; }
        .foot { text-align: center; padding: 0 32px 28px; color: #94a3b8; font-size: 12px; }
    </style>
</head>
<body>
    <div class="card">
        <div class="head">
            <div class="logo">Medvion · التدريب الصحي الرقمي</div>
            <h1>التحقق من صحة الشهادة</h1>
        </div>

        <div class="body">
            @if ($certificate && $certificate->isValid())
                <div class="status valid">✔ شهادة صحيحة وسارية</div>

                <div class="row">
                    <span class="label">اسم الطالب</span>
                    <span class="value">{{ $certificate->student_name }}</span>
                </div>
                <div class="row">
                    <span class="label">الدورة</span>
                    <span class="value">{{ $certificate->course_title }}</span>
                </div>
                <div class="row">
                    <span class="label">الدرجة المحصلة</span>
                    <span class="value">{{ rtrim(rtrim(number_format($certificate->final_score, 2), '0'), '.') }}%</span>
                </div>
                <div class="row">
                    <span class="label">تاريخ الإصدار</span>
                    <span class="value">{{ $certificate->issued_at->locale('ar')->isoFormat('D MMMM YYYY') }}</span>
                </div>
                <div class="row">
                    <span class="label">الرقم المرجعي</span>
                    <span class="value serial">{{ $certificate->serial }}</span>
                </div>

                <div class="actions">
                    <a class="btn btn-gold" href="{{ route('certificates.download', $certificate->serial) }}">
                        ⬇ تنزيل ملف PDF
                    </a>
                </div>

            @elseif ($certificate)
                <div class="status invalid">✘ هذه الشهادة ملغاة</div>
                <div class="row">
                    <span class="label">الرقم المرجعي</span>
                    <span class="value serial">{{ $certificate->serial }}</span>
                </div>
                @if ($certificate->revocation_reason)
                    <div class="row">
                        <span class="label">سبب الإلغاء</span>
                        <span class="value">{{ $certificate->revocation_reason }}</span>
                    </div>
                @endif
                <div class="row">
                    <span class="label">أُلغيت في</span>
                    <span class="value">{{ $certificate->revoked_at?->locale('ar')->isoFormat('D MMMM YYYY') }}</span>
                </div>

            @else
                <div class="status invalid">✘ لا توجد شهادة بهذا الرقم</div>
                <div class="row">
                    <span class="label">الرقم المُدخل</span>
                    <span class="value serial">{{ $serial }}</span>
                </div>
                <p style="margin-top:16px;color:#64748b;font-size:14px;text-align:center">
                    تأكد من الرقم المرجعي المكتوب في الشهادة، أو تواصل مع الجهة المُصدرة.
                </p>
            @endif
        </div>

        <div class="foot">
            Medvion للتدريب الصحي · نظام شهادات إلكترونية موثّق
        </div>
    </div>
</body>
</html>
