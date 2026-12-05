<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>شهادة {{ $certificate->student_name }}</title>
    <style>
        @page { size: A4 landscape; margin: 0; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', 'Segoe UI', Tahoma, sans-serif;
            direction: rtl;
            width: 297mm;
            height: 210mm;
            position: relative;
            background: #f7fafd;
        }
        .frame {
            position: absolute;
            inset: 8mm;
            border: 3px solid #2563eb;
            outline: 1px solid #2563eb;
            outline-offset: 3px;
        }
        .inner {
            position: absolute;
            inset: 14mm;
            text-align: center;
            padding: 10mm;
        }
        .brand {
            font-size: 13pt;
            color: #8a6d1a;
            letter-spacing: 2px;
            font-weight: bold;
        }
        .title {
            font-size: 30pt;
            font-weight: 900;
            color: #0f2a5c;
            margin-top: 6mm;
            letter-spacing: 4px;
        }
        .subtitle {
            font-size: 12pt;
            color: #555;
            margin-top: 2mm;
        }
        .line {
            width: 60mm;
            height: 2px;
            background: linear-gradient(90deg, transparent, #2563eb, transparent);
            margin: 5mm auto;
        }
        .presented {
            font-size: 12pt;
            color: #444;
            margin-top: 4mm;
        }
        .student {
            font-size: 26pt;
            font-weight: 900;
            color: #0f2a5c;
            margin-top: 3mm;
            border-bottom: 2px solid #2563eb;
            display: inline-block;
            padding: 0 10mm 2mm;
        }
        .course {
            font-size: 15pt;
            color: #16336b;
            margin-top: 6mm;
            font-weight: bold;
        }
        .meta {
            font-size: 11pt;
            color: #555;
            margin-top: 4mm;
            line-height: 1.9;
        }
        .score {
            display: inline-block;
            background: #0f2a5c;
            color: #14b8a6;
            font-weight: bold;
            padding: 2mm 8mm;
            border-radius: 20px;
            font-size: 12pt;
            margin-top: 3mm;
        }
        .footer {
            position: absolute;
            bottom: 6mm;
            left: 0;
            right: 0;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            padding: 0 22mm;
            font-size: 9pt;
            color: #666;
        }
        .serial-box {
            text-align: center;
        }
        .serial-box .serial {
            font-family: monospace;
            font-size: 11pt;
            font-weight: bold;
            color: #0f2a5c;
            letter-spacing: 1px;
        }
        .qr {
            width: 22mm;
            height: 22mm;
        }
        .verify-note {
            font-size: 8pt;
            color: #888;
            max-width: 60mm;
            text-align: center;
            direction: rtl;
        }
        .gold-corner {
            position: absolute;
            width: 30mm;
            height: 30mm;
            border-color: #2563eb;
            border-style: solid;
        }
        .c1 { top: 10mm; right: 10mm; border-width: 4px 0 0 4px; }
        .c2 { top: 10mm; left: 10mm; border-width: 4px 4px 0 0; }
        .c3 { bottom: 10mm; right: 10mm; border-width: 0 0 4px 4px; }
        .c4 { bottom: 10mm; left: 10mm; border-width: 0 4px 4px 0; }
    </style>
</head>
<body>
    <div class="frame"></div>
    <div class="gold-corner c1"></div>
    <div class="gold-corner c2"></div>
    <div class="gold-corner c3"></div>
    <div class="gold-corner c4"></div>

    <div class="inner">
        <div class="brand">Medvion · التدريب والتأهيل الصحي الرقمي</div>
        <div class="title">شهادة إتمام</div>
        <div class="subtitle">Certificate of Completion</div>
        <div class="line"></div>

        <div class="presented">تشهد المنصة بأن</div>
        <div class="student">{{ $certificate->student_name }}</div>
        <div class="presented">قد أتمّ بنجاح متطلبات دورة</div>
        <div class="course">«{{ $certificate->course_title }}»</div>

        <div class="meta">
            تاريخ الإصدار: {{ $issuedDate }}<br>
            الدرجة المحصلة: {{ rtrim(rtrim(number_format($certificate->final_score, 2), '0'), '.') }}%
        </div>
        <div class="score">
            {{ $certificate->final_score >= 60 ? 'ناجح — مُعتمد' : 'مُعتمد' }}
        </div>
    </div>

    <div class="footer">
        <div class="serial-box">
            <div>الرقم المرجعي للشهادة</div>
            <div class="serial">{{ $certificate->serial }}</div>
            <div style="margin-top:2mm">التحقق: {{ $verifyUrl }}</div>
        </div>

        <div class="verify-note">
            يُتحقق من صحة هذه الشهادة عبر مسح رمز QR أو زيارة الرابط أعلاه.
            هذه الشهادة صادرة إلكترونياً ولا تحتاج توقيعاً يدوياً.
        </div>

        <div style="text-align:center">
            <img class="qr" src="{{ $qrBase64 }}" alt="QR">
            <div style="margin-top:1mm">رمز التحقق</div>
        </div>
    </div>
</body>
</html>
