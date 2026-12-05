<?php

namespace App\Filament\Student\Pages;

use App\Models\Certificate;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * شهاداتي — الشهادات الصادرة للطالب.
 */
class MyCertificates extends Page
{
    protected static \BackedEnum|string|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?string $navigationLabel = 'شهاداتي';

    protected static ?string $title = 'الشهادات الصادرة';

    protected static ?int $navigationSort = 7;

    protected string $view = 'filament.student.my-certificates';

    /** @var \Illuminate\Database\Eloquent\Collection<int, Certificate> */
    public $certificates;

    public function mount(): void
    {
        abort_unless(auth()->user()?->isStudent(), 403);

        $this->certificates = Certificate::where('user_id', Auth::id())
            ->orderByDesc('issued_at')
            ->get();
    }
}
