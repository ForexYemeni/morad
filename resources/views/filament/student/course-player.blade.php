<x-filament-panels::page>
    <div class="space-y-6" dir="rtl">
        {{-- معلومات الدورة ونسبة الإنجاز --}}
        <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl font-bold text-gray-900">{{ $course->title }}</h2>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ $course->specialty?->name }} ·
                        {{ $course->modules->count() }} وحدة ·
                        {{ $course->modules->sum(fn ($m) => $m->lessons->count()) }} درس
                    </p>
                </div>
                <div class="text-left">
                    <div class="text-3xl font-bold text-indigo-600">{{ $this->percent }}%</div>
                    <div class="text-sm text-gray-500">نسبة الإنجاز</div>
                </div>
            </div>
            <div class="mt-4 h-2.5 w-full overflow-hidden rounded-full bg-gray-100">
                <div class="h-full rounded-full bg-indigo-600 transition-all"
                     style="width: {{ $this->percent }}%"></div>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            {{-- قائمة الوحدات والدروس --}}
            <div class="lg:col-span-1 space-y-4">
                @foreach ($course->modules as $module)
                    <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 overflow-hidden">
                        <div class="bg-gray-50 px-4 py-3 font-semibold text-gray-800 border-b">
                            {{ $loop->iteration }}. {{ $module->title }}
                        </div>
                        <ul class="divide-y divide-gray-100">
                            @foreach ($module->lessons as $lesson)
                                <li>
                                    <button
                                        type="button"
                                        wire:click="selectLesson({{ $lesson->id }})"
                                        class="flex w-full items-center justify-between px-4 py-3 text-right transition
                                            {{ $currentLesson?->id === $lesson->id ? 'bg-indigo-50 border-r-4 border-indigo-600' : 'hover:bg-gray-50' }}">
                                        <span class="flex items-center gap-2 text-sm {{ $currentLesson?->id === $lesson->id ? 'font-bold text-indigo-700' : 'text-gray-700' }}">
                                            <x-filament::icon icon="heroicon-m-play" class="h-4 w-4 text-gray-400" />
                                            {{ $lesson->title }}
                                        </span>
                                        <span class="flex items-center gap-2">
                                            @if ($lesson->is_free)
                                                <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs text-green-700">مجاني</span>
                                            @endif
                                            <span class="text-xs text-gray-400">{{ $lesson->duration_minutes }} د</span>
                                        </span>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>

            {{-- محتوى الدرس الحالي --}}
            <div class="lg:col-span-2">
                @if ($currentLesson)
                    <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <h3 class="text-lg font-bold text-gray-900">{{ $currentLesson->title }}</h3>
                                <p class="mt-1 text-sm text-gray-500">
                                    المدة: {{ $currentLesson->duration_minutes }} دقيقة
                                </p>
                            </div>
                            <button
                                type="button"
                                wire:click="markComplete"
                                class="rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700 transition">
                                تعليم كمكتمل ✓
                            </button>
                        </div>

                        @if ($currentLesson->video_url)
                            <div class="mt-4 aspect-video w-full overflow-hidden rounded-lg bg-black">
                                @if (preg_match('#^https?://#i', $currentLesson->video_url))
                                    {{-- فيديو خارجي (يوتيوب…) --}}
                                    <iframe
                                        src="{{ $currentLesson->video_url }}"
                                        class="h-full w-full"
                                        referrerpolicy="no-referrer"
                                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                        allowfullscreen>
                                    </iframe>
                                @else
                                    {{-- ملف محلي محمي — رابط موقّع مؤقت --}}
                                    <video
                                        controls
                                        controlsList="nodownload"
                                        class="h-full w-full"
                                        src="{{ app(\App\Http\Controllers\VideoStreamController::class)->signedUrl($currentLesson) }}">
                                        متصفحك لا يدعم تشغيل الفيديو.
                                    </video>
                                @endif
                            </div>
                        @endif

                        @if ($currentLesson->content)
                            <div class="mt-4 prose prose-lg max-w-none text-gray-700" dir="rtl">
                                {!! nl2br(e($currentLesson->content)) !!}
                            </div>
                        @endif

                        @if ($currentLesson->attachments->count())
                            <div class="mt-6 border-t pt-4">
                                <h4 class="mb-3 font-semibold text-gray-800">الملفات التعليمية</h4>
                                <ul class="space-y-2">
                                    @foreach ($currentLesson->attachments as $attachment)
                                        <li>
                                            <a href="{{ route('attachments.show', $attachment) }}"
                                               class="flex items-center gap-3 rounded-lg border p-3 hover:bg-gray-50 transition">
                                                <x-filament::icon icon="heroicon-m-document" class="h-5 w-5 text-blue-600" />
                                                <span class="flex-1 text-sm font-medium text-gray-700">{{ $attachment->original_name }}</span>
                                                <span class="text-xs text-gray-400">{{ $attachment->humanSize() }}</span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                @else
                    <div class="rounded-xl bg-white p-12 text-center shadow-sm ring-1 ring-gray-950/5">
                        <p class="text-gray-500">اختر درساً من القائمة للبدء.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-filament-panels::page>
