<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>سياسة الخصوصية — Medvion</title>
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
        <h1>سياسة الخصوصية</h1>
        <p>Medvion للتدريب الصحي — آخر تحديث: ديسمبر 2026</p>
    </div>

    <div class="doc">
        <h2>1. البيانات التي نجمعها</h2>
        <ul>
            <li>الاسم، البريد الإلكتروني، رقم الهاتف.</li>
            <li>رقم الهوية وجهة التدريب (اختياري — للسجلات الرسمية).</li>
            <li>سجل الالتحاق بالدورات، نتائج الاختبارات، والتقدم التعليمي.</li>
            <li>معرف حساب تيليجرام عند ربطه طوعاً (لإشعارات الدورات فقط).</li>
        </ul>

        <h2>2. كيف نستخدم البيانات</h2>
        <ul>
            <li>تشغيل المنصة وإدارة الحسابات والالتحاق.</li>
            <li>تصحيح الاختبارات وإصدار الشهادات.</li>
            <li>إنتاج تقارير تدريبية قابلة للتصدير للجهات المختصة.</li>
            <li>إرسال إشعارات متعلقة بالدورات (عبر البريد أو تيليجرام عند الربط).</li>
        </ul>

        <h2>3. حماية الملفات</h2>
        <p>جميع ملفات الدروس والمرفقات مخزّنة في تخزين خاص ويُشترط فحص الصلاحيات قبل أي وصول — لا توجد روابط عامة مباشرة للمحتوى التعليمي.</p>

        <h2>4. مشاركة البيانات</h2>
        <ul>
            <li>لا نبيع بيانات المستخدمين لأي طرف ثالث.</li>
            <li>قد تُشارك النتائج الإجمالية (أرقام فقط) مع الجهة الراعية للدورات.</li>
            <li>لا نفصح عن بيانات فردية إلا بأمر نظامي أو بموافقة صاحب البيانات.</li>
        </ul>

        <h2>5. حقوقك</h2>
        <ul>
            <li>الاطلاع على بياناتك وتصحيحها.</li>
            <li>طلب حذف حسابك (مع الاحتفاظ بالسجلات المطلوبة نظامياً للشهادات الصادرة).</li>
            <li>إلغاء ربط تيليجرام في أي وقت من إعدادات الحساب.</li>
        </ul>

        <h2>6. ملفات تعريف الارتباط</h2>
        <p>تُستخدم ملفات تعريف الارتباط الضرورية لتسجيل الدخول وجلسة العمل فقط. لا نستخدم تتبعاً إعلانياً.</p>

        <h2>7. التواصل</h2>
        <p>لأي استفسار حول الخصوصية، تواصل مع إدارة المنصة عبر القنوات الرسمية المعلنة.</p>

        <a class="back" href="/about">→ العودة للمنصة</a>
        <p class="meta">Medvion للتدريب الصحي · سياسة خصوصية رسمية</p>
    </div>

<script>
function promptSerial(){
    var s = window.prompt('أدخل رقم الشهادة المرجعي للتحقق:');
    if (s) window.location.href = '/verify/' + encodeURIComponent(s.trim());
}
</script>
</body>
</html>
