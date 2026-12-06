{{-- ترويسة الموقع العام — Medvion --}}
<header class="pub-header">
    <div class="pub-container pub-header-inner">
        <a href="/" class="pub-logo" aria-label="Medvion">
            <span class="pub-logo-mark">M<span class="pub-logo-plus">+</span></span>
            <span class="pub-logo-text">
                <strong>Medvion</strong>
                <small>رؤية طبية لمستقبل أفضل</small>
            </span>
        </a>

        <nav class="pub-nav" id="pubNav">
            <a href="/" class="{{ request()->is('/') ? 'is-active' : '' }}">الرئيسية</a>
            <a href="/courses" class="{{ request()->is('courses*') ? 'is-active' : '' }}">الدورات</a>
            <a href="/tracks" class="{{ request()->is('tracks*') ? 'is-active' : '' }}">المسارات المهنية</a>
            <a href="/health" class="{{ request()->is('health*') ? 'is-active' : '' }}">منصة التثقيف الصحي</a>
            <a href="/instructors" class="{{ request()->is('instructors*') ? 'is-active' : '' }}">المدربون</a>
            <a href="/about" class="{{ request()->is('about*') ? 'is-active' : '' }}">عن ميديفين</a>
            <a href="#" onclick="event.preventDefault();promptSerial();return false;">التحقق من الشهادات</a>
        </nav>

        <div class="pub-header-actions">
            @auth
                <a href="/dashboard" class="pub-btn pub-btn-primary">لوحتي</a>
            @else
                <a href="/login" class="pub-btn pub-btn-ghost">تسجيل الدخول</a>
                <a href="/register" class="pub-btn pub-btn-primary">إنشاء حساب</a>
            @endauth
            <button type="button" class="pub-burger" onclick="document.getElementById('pubNav').classList.toggle('is-open')" aria-label="القائمة">☰</button>
        </div>
    </div>
</header>
<script>
function promptSerial(){
    var s = prompt('أدخل الرقم التسلسلي للشهادة:');
    if (s) window.location.href = '/verify/' + encodeURIComponent(s.trim());
}
</script>
