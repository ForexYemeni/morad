<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>شروط الاستخدام — Medvion</title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Tajawal', Tahoma, sans-serif; background: #F5F7FA; color: #163A55; }
        .hero { background: linear-gradient(135deg,#0F2D4A,#163A55); color: #F5F7FA; padding: 44px 20px; text-align: center; position: relative; }
        .hero::before { content:''; position:absolute; top:0; left:0; right:0; height:4px; background: linear-gradient(90deg,#0A5BD8,#00C2B4,#0A5BD8); }
        .hero h1 { font-size: 28px; font-weight: 900; }
        .hero p { opacity: .75; margin-top: 6px; font-size: 14px; }
        .doc { max-width: 800px; margin: 36px auto; padding: 0 20px 60px; }
        .doc h2 { color: #0F2D4A; font-size: 18px; margin-top: 30px; border-right: 4px solid #0A5BD8; padding-right: 12px; }
        .doc p, .doc li { line-height: 2; color: #475569; margin-top: 10px; font-size: 15px; }
        .doc ul { padding-right: 22px; }
        .back { display: inline-block; margin-top: 36px; color: #0A5BD8; font-weight: 700; text-decoration: none; }
        .meta { text-align: center; color: #94a3b8; font-size: 13px; margin-top: 8px; }
    </style>
</head>
<body>
    <div class="hero">
        <h1>شروط الاستخدام</h1>
        <p>Medvion للتدريب الصحي — آخر تحديث: ديسمبر 2026</p>
    </div>

    <div class="doc">
        <h2>1. قبول الشروط</h2>
        <p>باستخدامك Medvion للتدريب الصحي فإنك توافق على هذه الشروط. إذا كنت لا توافق على أي بند، يُرجى عدم استخدام المنصة.</p>

        <h2>2. الحساب والهوية</h2>
        <ul>
            <li>يجب تقديم بيانات صحيحة ورقم هوية صحيح عند التسجيل.</li>
            <li>أنت مسؤول عن سرّية بيانات الدخول الخاصة بك.</li>
            <li>حسابات المدربين تُفعَّل من إدارة المنصة بعد التحقق من صلاحياتهم.</li>
            <li>يُمنع إنشاء حسابات وهمية أو مشاركة الحساب مع أشخاص آخرين.</li>
        </ul>

        <h2>3. التحاق بالدورات</h2>
        <ul>
            <li>الالتحاق بدورات معينة قد يتطلب موافقة الإدارة أو دفع الرسوم المعلنة.</li>
            <li>الدروس المجانية متاحة للمسجلين في المنصة دون رسوم.</li>
            <li>الدروس المدفوعة تتطلب اعتماد التحاق ناجح.</li>
        </ul>

        <h2>4. الاختبارات والشهادات</h2>
        <ul>
            <li>الاختبار النهائي محدود بعدد محاولات ووقت معلن.</li>
            <li>تُصدر الشهادة فقط بعد اجتياز متطلبات الدورة والاختبار النهائي.</li>
            <li>يحق للإدارة إلغاء شهادة صادرة بسبب مخالفة الشروط مع توثيق السبب.</li>
            <li>كل شهادة تحمل رقماً مرجعياً قابلاً للتحقق العلني.</li>
        </ul>

        <h2>5. الاستخدام المقبول</h2>
        <ul>
            <li>يُمنع نسخ أو إعادة نشر المحتوى التعليمي دون إذن خطي.</li>
            <li>يُمنع مشاركة روابط الفيديو المحمية أو محاولة التحاكم على حماية المحتوى.</li>
            <li>يُمنع أي استخدام يخالف القوانين المحلية أو الدولية.</li>
        </ul>

        <h2>6. حدود المسؤولية</h2>
        <p>تُقدَّم المنصة "كما هي". لا تتحمل المنصة مسؤولية انقطاع الخدمة المؤقت أو قوة قاهرة، مع بذل العناية المعقولة في التشغيل والصيانة.</p>

        <h2>7. تعديل الشروط</h2>
        <p>يحق للمنصة تحديث هذه الشروط في أي وقت، ويسري التعديل من تاريخ النشر مع إشعار المستخدمين بالتغييرات الجوهرية.</p>

        <a class="back" href="/about">→ العودة للمنصة</a>
        <p class="meta">Medvion للتدريب الصحي · شروط استخدام رسمية</p>
    </div>

<script>
function promptSerial(){
    var s = window.prompt('أدخل رقم الشهادة المرجعي للتحقق:');
    if (s) window.location.href = '/verify/' + encodeURIComponent(s.trim());
}
</script>
</body>
</html>
