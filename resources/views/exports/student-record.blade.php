<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>السجل الأكاديمي — {{ $student->name }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', Tahoma, sans-serif; direction: rtl; padding: 15mm; color: #16336b; font-size: 11pt; }
        .header {
            border-bottom: 3px solid #2563eb;
            padding-bottom: 8mm;
            margin-bottom: 8mm;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header h1 { font-size: 18pt; color: #0f2a5c; }
        .header .meta { font-size: 9pt; color: #666; text-align: left; }
        .section { margin-bottom: 7mm; }
        .section h2 {
            font-size: 13pt;
            color: #0f2a5c;
            background: #eef4fd;
            border-right: 4px solid #2563eb;
            padding: 3mm 4mm;
            margin-bottom: 3mm;
        }
        table { width: 100%; border-collapse: collapse; font-size: 9.5pt; }
        th { background: #0f2a5c; color: #f4f8fd; padding: 2.5mm; text-align: right; }
        td { padding: 2.2mm; border-bottom: 1px solid #e5e0d0; }
        tr:nth-child(even) td { background: #faf8f2; }
        .badge { display: inline-block; padding: 0.5mm 2.5mm; border-radius: 8px; font-size: 8.5pt; font-weight: bold; }
        .ok { background: #d1fae5; color: #047857; }
        .no { background: #fee2e2; color: #b91c1c; }
        .info { background: #e0e7ff; color: #3730a3; }
        .footer { margin-top: 10mm; font-size: 8pt; color: #999; text-align: center; border-top: 1px solid #ddd; padding-top: 4mm; }
        .empty { color: #999; font-style: italic; padding: 3mm; text-align: center; background: #f9f9f9; border-radius: 6px; }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <h1>السجل الأكاديمي الكامل</h1>
            <div style="color:#2563eb;font-weight:bold;font-size:10pt;margin-top:2mm">Medvion · التدريب والتأهيل الصحي الرقمي</div>
        </div>
        <div class="meta">
            تاريخ التصدير: {{ $exported_at->locale('ar')->isoFormat('D MMMM YYYY HH:mm') }}<br>
            الرقم المرجعي: EXP-{{ $student->id }}-{{ $exported_at->format('YmdHis') }}
        </div>
    </div>

    <div class="section">
        <h2>بيانات المتدرب</h2>
        <table>
            <tr><td style="width:30%"><b>الاسم</b></td><td>{{ $student->name }}</td></tr>
            <tr><td><b>البريد الإلكتروني</b></td><td>{{ $student->email }}</td></tr>
            <tr><td><b>الهوية الرسمية</b></td><td>{{ $student->national_id ?: '—' }}</td></tr>
            <tr><td><b>جهة التدريب</b></td><td>{{ $student->training_entity ?: '—' }}</td></tr>
            <tr><td><b>رقم الهاتف</b></td><td>{{ $student->phone ?: '—' }}</td></tr>
            <tr><td><b>تاريخ التسجيل</b></td><td>{{ $student->created_at->locale('ar')->isoFormat('D MMMM YYYY') }}</td></tr>
        </table>
    </div>

    <div class="section">
        <h2>الالتحاق بالدورات ({{ $enrollments->count() }})</h2>
        @if ($enrollments->isEmpty())
            <div class="empty">لا يوجد التحاق مسجّل</div>
        @else
            <table>
                <thead>
                    <tr><th>الدورة</th><th>التخصص</th><th>المدرب</th><th>الحالة</th><th>التاريخ</th></tr>
                </thead>
                <tbody>
                    @foreach ($enrollments as $e)
                        <tr>
                            <td>{{ $e->course?->title ?? '—' }}</td>
                            <td>{{ $e->course?->specialty?->name ?? '—' }}</td>
                            <td>{{ $e->course?->instructor?->name ?? '—' }}</td>
                            <td>
                                <span class="badge {{ $e->status->value === 'approved' || $e->status->value === 'completed' ? 'ok' : ($e->status->value === 'rejected' ? 'no' : 'info') }}">
                                    {{ $e->status->label() }}
                                </span>
                            </td>
                            <td>{{ $e->created_at->format('Y-m-d') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="section">
        <h2>نتائج الاختبارات ({{ $attempts->count() }})</h2>
        @if ($attempts->isEmpty())
            <div class="empty">لا توجد اختبارات مصحّحة</div>
        @else
            <table>
                <thead>
                    <tr><th>الاختبار</th><th>الدورة</th><th>الدرجة</th><th>النتيجة</th><th>التاريخ</th></tr>
                </thead>
                <tbody>
                    @foreach ($attempts as $a)
                        <tr>
                            <td>{{ $a->exam?->title ?? '—' }}</td>
                            <td>{{ $a->exam?->course?->title ?? '—' }}</td>
                            <td><b>{{ $a->percentage }}%</b></td>
                            <td>
                                <span class="badge {{ $a->passed ? 'ok' : 'no' }}">
                                    {{ $a->passed ? 'ناجح' : 'راسب' }}
                                </span>
                            </td>
                            <td>{{ $a->submitted_at?->format('Y-m-d') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="section">
        <h2>الشهادات ({{ $certificates->count() }})</h2>
        @if ($certificates->isEmpty())
            <div class="empty">لا توجد شهادات</div>
        @else
            <table>
                <thead>
                    <tr><th>الدورة</th><th>الرقم المرجعي</th><th>الدرجة</th><th>الحالة</th><th>الإصدار</th></tr>
                </thead>
                <tbody>
                    @foreach ($certificates as $c)
                        <tr>
                            <td>{{ $c->course_title }}</td>
                            <td style="font-family:monospace">{{ $c->serial }}</td>
                            <td>{{ $c->final_score }}%</td>
                            <td>
                                <span class="badge {{ $c->isValid() ? 'ok' : 'no' }}">
                                    {{ $c->isValid() ? 'سارية' : 'ملغاة' }}
                                </span>
                            </td>
                            <td>{{ $c->issued_at->format('Y-m-d') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="footer">
        وثيقة صادرة إلكترونياً من Medvion للتدريب الصحي · للتحقق من الشهادات: /verify/{الرقم المرجعي}
    </div>
</body>
</html>
