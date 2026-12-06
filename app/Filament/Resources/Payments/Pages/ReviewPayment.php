<?php

namespace App\Filament\Resources\Payments\Pages;

use App\Filament\Resources\Payments\PaymentResource;
use App\Services\PaymentService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * مراجعة دفعة — عرض الإيصال + اعتماد/رفض.
 */
class ReviewPayment extends Page
{
    protected static string $resource = PaymentResource::class;

    protected static ?string $title = 'مراجعة الدفعة';

    protected string $view = 'filament.resources.payments.review';

    public ?\App\Models\Payment $record = null;

    public ?string $reviewNote = null;

    public function mount(int $record): void
    {
        abort_unless(Auth::user()?->isAdmin() || Auth::user()?->isInstructor(), 403);

        $this->record = \App\Models\Payment::with(['user', 'course', 'wallet'])->findOrFail($record);

        $isOwner = $this->record->course?->instructor_id === Auth::id();
        abort_unless(Auth::user()->isAdmin() || $isOwner, 403);
    }

    public function receiptUrl(): ?string
    {
        if (! $this->record) {
            return null;
        }

        // ملف خاص — يُخدم عبر المسار الموقّع المؤقت أو مسار محمي
        $path = $this->record->receipt_path;

        if (! Storage::disk('local')->exists($path)) {
            return null;
        }

        // نُنشئ رابط تحميل محميّاً عبر controller يتحقق من الصلاحية
        return '/admin/payments/'.$this->record->id.'/receipt';
    }

    public function approve(): void
    {
        try {
            app(PaymentService::class)->approve($this->record, Auth::user(), $this->reviewNote);
        } catch (ValidationException $e) {
            Notification::make()
                ->title('تعذّر الاعتماد')
                ->body(implode(' ', $e->errors()))
                ->danger()
                ->send();

            return;
        }

        Notification::make()
            ->title('تم اعتماد الدفعة')
            ->body('فُتح التسجيل للطالب في هذه الدورة.')
            ->success()
            ->send();

        redirect()->to(PaymentResource::getUrl('index'));
    }

    public function reject(): void
    {
        try {
            app(PaymentService::class)->reject($this->record, Auth::user(), $this->reviewNote);
        } catch (ValidationException $e) {
            Notification::make()
                ->title('تعذّر الرفض')
                ->body(implode(' ', $e->errors()))
                ->danger()
                ->send();

            return;
        }

        Notification::make()
            ->title('تم رفض الدفعة')
            ->body('يمكن للطالب إعادة الإرسال بإيصال جديد.')
            ->warning()
            ->send();

        redirect()->to(PaymentResource::getUrl('index'));
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('رجوع')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(PaymentResource::getUrl('index'))
                ->button(),
        ];
    }
}
