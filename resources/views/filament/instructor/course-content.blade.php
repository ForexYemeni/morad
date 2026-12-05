<x-filament-panels::page>
    <form wire:submit="addModule">
        {{ $this->form }}
        <div class="mt-4">
            <x-filament::button type="submit">
                إضافة الوحدة
            </x-filament::button>
        </div>
    </form>

    <div class="mt-8">
        <h3 class="mb-4 text-lg font-bold">الوحدات والدروس</h3>
        {{ $this->table }}
    </div>
</x-filament-panels::page>
