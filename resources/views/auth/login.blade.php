<x-guest-layout>
    <div class="min-h-screen flex items-center justify-center px-4 py-10 relative z-10">
        <div class="w-full max-w-md fade-in">

            <!-- الشعار والعنوان -->
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-20 h-20 rounded-3xl mb-5"
                     style="background: linear-gradient(135deg, #6366f1, #a855f7); box-shadow: 0 12px 32px -8px rgba(99,102,241,0.6);">
                    <span class="text-4xl">🎓</span>
                </div>
                <h1 class="text-3xl font-extrabold text-white mb-2">منصة مهارة</h1>
                <p class="text-slate-400 text-[15px]">سجّل الدخول للمتابعة إلى حسابك</p>
            </div>

            <!-- البطاقة -->
            <div class="glass-card rounded-3xl p-8">
                @if ($errors->any())
                    <div class="mb-5 p-4 rounded-xl text-sm font-medium"
                         style="background: rgba(239,68,68,0.12); border: 1px solid rgba(239,68,68,0.3); color: #fca5a5;">
                        ⚠️ {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    <div class="mb-5">
                        <label class="lux-label" for="email">البريد الإلكتروني</label>
                        <input id="email" class="lux-input" type="email" name="email"
                               value="{{ old('email') }}" required autofocus
                               autocomplete="username" placeholder="example@mail.com">
                    </div>

                    <div class="mb-5">
                        <label class="lux-label" for="password">كلمة المرور</label>
                        <input id="password" class="lux-input" type="password" name="password"
                               required autocomplete="current-password" placeholder="••••••••">
                    </div>

                    <div class="flex items-center justify-between mb-6">
                        <label class="flex items-center gap-2 cursor-pointer" style="color: #94a3b8; font-size: 14px;">
                            <input type="checkbox" name="remember"
                                   class="w-4 h-4 rounded accent-indigo-500 cursor-pointer">
                            تذكرني
                        </label>

                        @if (Route::has('password.request'))
                            <a href="{{ route('password.request') }}" class="lux-link text-sm">
                                نسيت كلمة المرور؟
                            </a>
                        @endif
                    </div>

                    <button type="submit" class="lux-btn">
                        تسجيل الدخول ←
                    </button>
                </form>

                <div class="mt-6 pt-5 text-center" style="border-top: 1px solid rgba(255,255,255,0.08);">
                    <span class="text-slate-400 text-sm">ليس لديك حساب؟</span>
                    <a href="{{ route('register') }}" class="lux-link text-sm mr-2">
                        إنشاء حساب جديد ✨
                    </a>
                </div>
            </div>

            <!-- روابط الأدوار -->
            <div class="mt-6 text-center text-xs" style="color: #64748b;">
                <span>دخول مباشر:</span>
                <a href="/admin/login" class="lux-link mx-2 text-xs">المدير</a>·
                <a href="/instructor/login" class="lux-link mx-2 text-xs">المدرب</a>·
                <a href="/student/login" class="lux-link mx-2 text-xs">الطالب</a>
            </div>
        </div>
    </div>
</x-guest-layout>
