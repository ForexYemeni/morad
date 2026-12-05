<x-guest-layout>
    <div class="min-h-screen flex items-center justify-center px-4 py-10 relative z-10">
        <div class="w-full max-w-lg fade-in">

            <!-- الشعار والعنوان -->
            <div class="text-center mb-7">
                <div class="inline-flex items-center justify-center w-20 h-20 rounded-3xl mb-5"
                     style="background: linear-gradient(135deg, #6366f1, #a855f7); box-shadow: 0 12px 32px -8px rgba(99,102,241,0.6);">
                    <span class="text-4xl">✨</span>
                </div>
                <h1 class="text-3xl font-extrabold text-white mb-2">إنشاء حساب جديد</h1>
                <p class="text-slate-400 text-[15px]">انضم إلى منصة مهارة التعليمية</p>
            </div>

            <!-- البطاقة -->
            <div class="glass-card rounded-3xl p-8">
                @if ($errors->any())
                    <div class="mb-5 p-4 rounded-xl text-sm font-medium"
                         style="background: rgba(239,68,68,0.12); border: 1px solid rgba(239,68,68,0.3); color: #fca5a5;">
                        ⚠️ {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('register') }}">
                    @csrf

                    <!-- اختيار الدور -->
                    <div class="mb-6">
                        <label class="lux-label">اختر نوع الحساب</label>
                        <input type="hidden" name="role" id="role-input" value="{{ old('role', 'student') }}">

                        <div class="grid grid-cols-2 gap-3">
                            <div id="card-student"
                                 class="role-card {{ old('role', 'student') === 'student' ? 'active' : '' }}"
                                 onclick="selectRole('student')">
                                <span class="role-icon">🎓</span>
                                <div class="role-title">طالب</div>
                                <div class="role-desc">أتابع الدورات وأنجز الدروس</div>
                            </div>

                            <div id="card-instructor"
                                 class="role-card {{ old('role') === 'instructor' ? 'active' : '' }}"
                                 onclick="selectRole('instructor')">
                                <span class="role-icon">👨‍🏫</span>
                                <div class="role-title">مدرب</div>
                                <div class="role-desc">أنشئ دوراتي وأدر طلابي</div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="lux-label" for="name">الاسم الكامل</label>
                        <input id="name" class="lux-input" type="text" name="name"
                               value="{{ old('name') }}" required autofocus
                               placeholder="مثال: أحمد محمد">
                    </div>

                    <div class="mb-4">
                        <label class="lux-label" for="email">البريد الإلكتروني</label>
                        <input id="email" class="lux-input" type="email" name="email"
                               value="{{ old('email') }}" required
                               placeholder="example@mail.com">
                    </div>

                    <div class="mb-4">
                        <label class="lux-label" for="password">كلمة المرور</label>
                        <input id="password" class="lux-input" type="password" name="password"
                               required placeholder="8 أحرف على الأقل">
                    </div>

                    <div class="mb-6">
                        <label class="lux-label" for="password_confirmation">تأكيد كلمة المرور</label>
                        <input id="password_confirmation" class="lux-input" type="password"
                               name="password_confirmation" required placeholder="أعد كتابة كلمة المرور">
                    </div>

                    <button type="submit" class="lux-btn">
                        إنشاء الحساب ✨
                    </button>
                </form>

                <div class="mt-6 pt-5 text-center" style="border-top: 1px solid rgba(255,255,255,0.08);">
                    <span class="text-slate-400 text-sm">لديك حساب بالفعل؟</span>
                    <a href="{{ route('login') }}" class="lux-link text-sm mr-2">
                        تسجيل الدخول ←
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-guest-layout>
