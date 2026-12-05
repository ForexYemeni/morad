<x-filament-panels::page>
    {{-- نموذج إنشاء/تعديل اختبار --}}
    <div class="mb-8 rounded-2xl border border-amber-200/60 bg-gradient-to-b from-amber-50/70 to-white p-5 shadow-sm">
        <form wire:submit="saveExam">
            {{ $this->form }}
            <div class="mt-4 flex gap-3">
                <x-filament::button type="submit" color="warning" icon="heroicon-o-check">
                    حفظ الاختبار
                </x-filament::button>
                @if ($editingExamId)
                    <x-filament::button type="button" color="gray" wire:click="cancelEdit">
                        إلغاء التعديل
                    </x-filament::button>
                @endif
            </div>
        </form>
    </div>

    {{-- جدول الاختبارات --}}
    <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
        {{ $this->table }}
    </div>
</x-filament-panels::page>
