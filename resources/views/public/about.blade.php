<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>عن المنصة — Medvion للتدريب الصحي</title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Tajawal', 'Segoe UI', Tahoma, sans-serif;
            background:
                radial-gradient(900px 500px at 90% -10%, rgba(37,99,235,.12), transparent 55%),
                #F5F7FA;
            color: #163A55;
            min-height: 100vh;
        }
        .hero {
            background: linear-gradient(135deg, #0F2D4A, #163A55);
            color: #F5F7FA;
            padding: 60px 20px 50px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        .hero::before {
            content: '';
            position: absolute; top: 0; left: 0; right: 0; height: 4px;
            background: linear-gradient(90deg, #0A5BD8, #00C2B4, #0A5BD8);
        }
        .hero .logo { color: #00C2B4; letter-spacing: 4px; font-size: 13px; font-weight: 800; }
        .hero h1 { font-size: 34px; font-weight: 900; margin-top: 10px; }
        .hero p { margin-top: 10px; opacity: .8; max-width: 600px; margin-inline: auto; }
        .container { max-width: 900px; margin: 0 auto; padding: 40px 20px 60px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-top: 30px; }
        .card {
            background: #fff;
            border: 1px solid rgba(37,99,235,.25);
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 12px 40px -18px rgba(15,42,92,.35);
        }
        .card .icon { font-size: 32px; }
        .card h3 { margin-top: 12px; color: #0F2D4A; font-size: 17px; }
        .card p { margin-top: 8px; color: #64748b; font-size: 14px; line-height: 1.8; }
        .section { margin-top: 44px; }
        .section h2 {
            color: #0F2D4A;
            border-right: 4px solid #0A5BD8;
            padding-right: 14px;
            font-size: 22px;
        }
        .section p { margin-top: 14px; line-height: 2; color: #475569; }
        .stats {
            display: flex; flex-wrap: wrap; gap: 16px; margin-top: 30px; justify-content: center;
        }
        .stat {
            background: #fff; border: 1px solid rgba(37,99,235,.3);
            border-radius: 14px; padding: 20px 30px; text-align: center; min-width: 150px;
        }
        .stat .num { font-size: 28px; font-weight: 900; color: #0A5BD8; }
        .stat .lbl { font-size: 13px; color: #64748b; margin-top: 4px; }
        footer {
            text-align: center; padding: 30px 20px; color: #94a3b8; font-size: 13px;
            border-top: 1px solid rgba(15,42,92,.08);
        }
        footer a { color: #0A5BD8; text-decoration: none; }
    </style>
</head>
<body>
    <div class="hero">
        <div class="logo">Medvion</div>
        <h1>Medvion للتدريب الصحي</h1>
        <p>منصة تعليمية وتدريبية متكاملة مبنية وفق معايير الأنظمة الرسمية — سجلات، هوية، اختبارات، وشهادات موثّقة.</p>
    </div>

    <div class="container">
        <div class="grid">
            <div class="card">
                <div class="icon">🎓</div>
                <h3>دورات احترافية</h3>
                <p>محتوى منظّم في وحدات ودروس مع ملفات وفيديوهات محمية ومسارات تقدم واضحة لكل متدرب.</p>
            </div>
            <div class="card">
                <div class="icon">📝</div>
                <h3>اختبارات إلكترونية</h3>
                <p>بنك أسئلة، توقيت محدد، تصحيح تلقائي فوري، وسجل درجات قابل للتدقيق والتصدير.</p>
            </div>
            <div class="card">
                <div class="icon">📜</div>
                <h3>شهادات موثّقة</h3>
                <p>شهادات PDF برقم مرجعي ورمز QR يمكن التحقق منها علناً عبر الموقع من أي جهة رسمية.</p>
            </div>
            <div class="card">
                <div class="icon">🔐</div>
                <h3>أمان وخصوصية</h3>
                <p>تخزين خاص للملفات، فحص صلاحيات على كل مورد، وسجل نشاط كامل للأفعال الحساسة.</p>
            </div>
            <div class="card">
                <div class="icon">✈️</div>
                <h3>ربط تيليجرام</h3>
                <p>إشعارات سريعة وتفاعل مع الدورات عبر بوت تيليجرام مربوط بحساب المتدرب بشكل آمن.</p>
            </div>
            <div class="card">
                <div class="icon">📊</div>
                <h3>تقارير رسمية</h3>
                <p>تصدير سجلات المتدربين والدرجات بصيغ PDF و Excel جاهز للتدقيق من الجهات المختصة.</p>
            </div>
        </div>

        <div class="section">
            <h2>لماذا Medvion؟</h2>
            <p>
                صُممت المنصة لتكون الأساس الرسمي للدورات التدريبية: هوية موحّدة للمتدرب، سجل التحاق واضح،
                اختبار نهائي موثّق، وشهادة يمكن لأي جهة التحقق منها برقمها المرجعي.
                جميع العمليات مختبرة آلياً (اختبارات برمجية شاملة) لضمان الموثوقية.
            </p>
        </div>
    </div>

    <footer>
        Medvion للتدريب الصحي ·
        <a href="/terms">شروط الاستخدام</a> ·
        <a href="/privacy">سياسة الخصوصية</a> ·
        <a href="#" onclick="event.preventDefault();promptSerial();return false;">التحقق من الشهادات</a>
    </footer>

<script>
function promptSerial(){
    var s = window.prompt('أدخل رقم الشهادة المرجعي للتحقق:');
    if (s) window.location.href = '/verify/' + encodeURIComponent(s.trim());
}
</script>
</body>
</html>
