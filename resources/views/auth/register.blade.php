<x-guest-layout>
    <div dir="rtl" class="text-right">
        <h1 class="text-2xl font-bold text-gray-900 mb-1">إنشاء حساب جديد</h1>
        <p class="text-sm text-gray-500 mb-6">سجّل كطالب وابدأ التعلّم فوراً</p>
    </div>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <!-- الاسم -->
        <div dir="rtl" class="text-right">
            <x-input-label for="name" value="الاسم الكامل" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" placeholder="مثال: أحمد محمد" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- البريد -->
        <div dir="rtl" class="text-right mt-4">
            <x-input-label for="email" value="البريد الإلكتروني" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" placeholder="example@mail.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- كلمة المرور -->
        <div dir="rtl" class="text-right mt-4">
            <x-input-label for="password" value="كلمة المرور" />
            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password"
                            placeholder="8 أحرف على الأقل" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- تأكيد كلمة المرور -->
        <div dir="rtl" class="text-right mt-4">
            <x-input-label for="password_confirmation" value="تأكيد كلمة المرور" />
            <x-text-input id="password_confirmation" class="block mt-1 w-full"
                            type="password"
                            name="password_confirmation"
                            required autocomplete="new-password"
                            placeholder="أعد كتابة كلمة المرور" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between mt-6" dir="rtl">
            <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
               href="{{ route('login') }}">
                لديك حساب بالفعل؟ تسجيل الدخول
            </a>

            <x-primary-button class="ms-4">
                إنشاء الحساب
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
