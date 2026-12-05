<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تقرير جاهزية الاعتماد — Medvion</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', Tahoma, sans-serif; direction: rtl; padding: 14mm; color: #163A55; font-size: 11pt; }
        .header {
            background: #0F2D4A;
            color: #F5F7FA;
            padding: 8mm;
            border-radius: 6px;
            text-align: center;
            position: relative;
        }
        .header::after {
            content: '';
            position: absolute; bottom: 0; left: 0; right: 0; height: 4px;
            background: linear-gradient(90deg, #0A5BD8, #00C2B4, #0A5BD8);
        }
        .header h1 { font-size: 18pt; }
        .header .sub { color: #00C2B4; font-size: 10pt; margin-top: 2mm; }
        .header .date { font-size: 8.5pt; opacity: .7; margin-top: 2mm; }

        h2 {
            font-size: 13pt; color: #0F2D4A; margin-top: 8mm;
            border-right: 4px solid #0A5BD8; padding-right: 3mm;
        }

        .stats { display: flex; flex-wrap: wrap; gap: 3mm; margin-top: 4mm; }
        .stat {
            flex: 1; min-width: 38mm;
            border: 1px solid #e5e0d0; border-radius: 6px;
            padding: 4mm; text-align: center; background: #f7fafd;
        }
        .stat .num { font-size: 18pt; font-weight: 900; color: #0A5BD8; }
        .stat .lbl { font-size: 8.5pt; color: #64748b; margin-top: 1mm; }

        table { width: 100%; border-collapse: collapse; margin-top: 4mm; font-size: 9.5pt; }
        th { background: #0F2D4A; color: #F5F7FA; padding: 2.5mm; text-align: right; }
        td { padding: 2.5mm; border-bottom: 1px solid #e5e0d0; }
        tr:nth-child(even) td { background: #faf8f2; }
        .yes { color: #007A70; font-weight: bold; }

        .note {
            margin-top: 8mm; padding: 4mm;
            background: #EAF6FF; border-right: 4px solid #0A5BD8;
            font-size: 9pt; color: #555; line-height: 1.9;
        }

        .footer { margin-top: 10mm; text-align: center; font-size: 8pt; color: #999; border-top: 1px solid #ddd; padding-top: 4mm; }
    </style>
</head>
<body>
    <div class="header">
        <h1>تقرير جاهزية الاعتماد النظامي</h1>
        <div class="sub">Medvion · التدريب والتأهيل الصحي الرقمي</div>
        <div class="date">تاريخ الإصدار: {{ $stats['generated_at']->locale('ar')->isoFormat('D MMMM YYYY HH:mm') }}</div>
    </div>

    <h2>أولاً: المؤشرات الكمية</h2>
    <div class="stats">
        <div class="stat"><div class="num">{{ $stats['students'] }}</div><div class="lbl">متدرب مسجّل</div></div>
        <div class="stat"><div class="num">{{ $stats['instructors'] }}</div><div class="lbl">مدرب</div></div>
        <div class="stat"><div class="num">{{ $stats['courses_published'] }}</div><div class="lbl">دورة منشورة</div></div>
        <div class="stat"><div class="num">{{ $stats['enrollments'] }}</div><div class="lbl">التحاق نشط</div></div>
        <div class="stat"><div class="num">{{ $stats['exams'] }}</div><div class="lbl">اختبار منشور</div></div>
        <div class="stat"><div class="num">{{ $stats['exam_attempts'] }}</div><div class="lbl">محاولة مصحّحة</div></div>
        <div class="stat"><div class="num">{{ $stats['certificates_valid'] }}</div><div class="lbl">شهادة سارية</div></div>
        <div class="stat"><div class="num">{{ $stats['certificates_revoked'] }}</div><div class="lbl">شهادة ملغاة</div></div>
    </div>

    <h2>ثانياً: المتطلبات النظامية المُحققة</h2>
    <table>
        <thead>
            <tr><th style="width:30%">المتطلب</th><th>الوصف</th><th style="width:15%">الحالة</th></tr>
        </thead>
        <tbody>
            @foreach ($features as [$name, $desc, $ok])
                <tr>
                    <td><b>{{ $name }}</b></td>
                    <td>{{ $desc }}</td>
                    <td class="{{ $ok ? 'yes' : '' }}">{{ $ok ? '✓ مُحقق' : 'قيد الإنجاز' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>ثالثاً: الضوابط المطبّقة</h2>
    <table>
        <tbody>
            <tr><td style="width:35%"><b>الهوية الرسمية</b></td><td>رقم هوية + جهة تدريب لكل متدرب في السجل</td></tr>
            <tr><td><b>فصل الصلاحيات</b></td><td>ثلاث لوحات منفصلة (إدارة / مدرب / متدرب) مع فحص على كل مسار</td></tr>
            <tr><td><b>أمان المحتوى</b></td><td>تخزين خاص + روابط موقّعة مؤقتة + منع الوصول المباشر</td></tr>
            <tr><td><b>قابلية التحقق</b></td><td>كل شهادة برقم مرجعي ورمز QR يُتحقق عبر صفحة عامة</td></tr>
            <tr><td><b>سجل التدقيق</b></td><td>توثيق الأفعال الحساسة بالمستخدم والوقت وعنوان IP</td></tr>
            <tr><td><b>الاختبارات الآلية</b></td><td>مجموعة اختبارات برمجية شاملة تغطي جميع الوظائف الأساسية</td></tr>
        </tbody>
    </table>

    <div class="note">
        <b>ملاحظة:</b> هذا تقرير آلي يُولَّد من بيانات المنصة الحيّة. يمكن للجهة المختصة التحقق من أي شهادة
        عبر زيارة صفحة التحقق العامة وإدخال الرقم المرجعي للشهادة.
    </div>

    <div class="footer">
        وثيقة صادرة إلكترونياً من Medvion للتدريب الصحي · تقرير جاهزية اعتماد
    </div>
</body>
</html>
