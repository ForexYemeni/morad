<?php

namespace App\Filament\Student\Pages;

use App\Models\Course;
use App\Models\Payment;
use App\Models\PaymentWallet;
use App\Services\PaymentService;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * صفحة دفع دورة مدفوعة — بدون courseId تعرض قائمة الدورات المتاحة للدفع.
 */
class PayCourse extends Page
{
    protected static \BackedEnum|string|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?string $navigationLabel = 'الدفعات';

    protected static ?string $title = 'الدفع والالتحاق';

    protected static ?int $navigationSort = 9;

    protected string $view = 'filament.student.pay-course';

    public ?Course $course = null;

    public ?Payment $existingPayment = null;

    public ?array $data = [];

    /** دورات مدفوعة متاحة للدفع (عند فتح الصفحة بدون courseId) */
    public array $payableCourses = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->isStudent(), 403);

        $courseId = (int) request()->query('courseId', 0);

        if ($courseId <= 0) {
            // قسم «الدفعات» من القائمة — بدون دورة محددة: نعرض المتاح للدفع
            $this->course = null;
            $this->existingPayment = null;
            $this->payableCourses = Course::where('status', 'published')
                ->where('type', 'paid')
                ->where('price', '>', 0)
                ->orderBy('title')
                ->get(['id', 'title', 'price', 'slug'])
                ->toArray();

            $this->form->fill();

            return;
        }

        $this->course = Course::where('status', 'published')->findOrFail($courseId);
        abort_unless($this->course->requiresPayment(), 403, 'هذه الدورة مجانية.');

        $this->existingPayment = Payment::where('user_id', Auth::id())
            ->where('course_id', $this->course->id)
            ->first();

        $this->payableCourses = [];
        $this->form->fill();
        $this->data['amount'] = $this->course->price;
    }

    /** المحافظ النشطة للدفع */
    public function getWalletsProperty()
    {
        return PaymentWallet::active()->get();
    }

    public function form(Schema $schema): Schema
    {
        $coursePrice = $this->course?->price;

        return $schema
            ->statePath('data')
            ->components([
                Section::make('بيانات الدفع')
                    ->columns(2)
                    ->schema([
                        TextInput::make('amount')
                            ->label('المبلغ')
                            ->default($coursePrice)
                            ->disabled()
                            ->dehydrated()
                            ->helperText('المبلغ ثابت وفق رسوم الدورة'),

                        Select::make('wallet_id')
                            ->label('محفظة التحويل')
                            ->options(fn () => PaymentWallet::active()
                                ->pluck('name', 'id')
                                ->mapWithKeys(fn ($name, $id) => [(string) $id => $name])
                                ->all())
                            ->required()
                            ->native(true)
                            ->live()
                            ->helperText('اختر المحفظة التي حوّلت إليها'),

                        Textarea::make('notes')
                            ->label('ملاحظات (اختياري)')
                            ->rows(2)
                            ->placeholder('رقم عملية التحويل أو أي تفاصيل إضافية')
                            ->columnSpanFull(),

                        FileUpload::make('receipt')
                            ->label('إيصال التحويل')
                            ->image()
                            ->directory('temp-receipts')
                            ->maxSize(4096)
                            ->required()
                            ->columnSpanFull()
                            ->helperText('صورة الإيصال (JPG/PNG) — بحد أقصى 4MB'),
                    ]),
            ]);
    }

    public function submitPayment(): void
    {
        $user = Auth::user();
        abort_unless($user?->isStudent(), 403);

        if (! $this->course) {
            Notification::make()->title('اختر دورة للدفع أولاً')->warning()->send();
            return;
        }

        $data = $this->form->getState();

        $wallet = PaymentWallet::active()->find($data['wallet_id'] ?? null);
        if (! $wallet) {
            Notification::make()->title('اختر محفظة دفع متاحة')->warning()->send();

            return;
        }

        $receiptFile = $this->getValue('receipt');
        if (! $receiptFile) {
            Notification::make()->title('أرفق إيصال التحويل')->warning()->send();

            return;
        }

        $uploaded = $this->temporaryUploadedFile($receiptFile);
        if (! $uploaded) {
            Notification::make()->title('ملف الإيصال غير صالح')->danger()->send();

            return;
        }

        try {
            $payment = app(PaymentService::class)->submit(
                $user,
                $this->course,
                $wallet,
                $uploaded,
                $data['notes'] ?? null
            );
        } catch (ValidationException $e) {
            Notification::make()
                ->title('تعذّر إرسال الدفعة')
                ->body(implode(' ', $e->errors()))
                ->danger()
                ->send();

            return;
        }

        Notification::make()
            ->title('تم استلام إيصالك')
            ->body('ستُراجع الإدارة الدفعة ويُفتح الوصول بعد الاعتماد.')
            ->success()
            ->send();

        $this->existingPayment = $payment;
        $this->data = [];

        redirect()->to('/student/my-enrollments');
    }

    private function temporaryUploadedFile(string $path)
    {
        if (class_exists(\Livewire\Features\SupportFileUploads\TemporaryUploadedFile::class)) {
            try {
                return \Livewire\Features\SupportFileUploads\TemporaryUploadedFile::createFromLivewire($path);
            } catch (\Throwable) {
                // fallthrough
            }
        }

        $full = storage_path('app/'.ltrim($path, '/'));
        if (is_file($full)) {
            return new \Illuminate\Http\UploadedFile($full, 'receipt.jpg', null, null, true);
        }

        $full2 = storage_path('app/livewire-tmp/'.basename($path));
        if (is_file($full2)) {
            return new \Illuminate\Http\UploadedFile($full2, 'receipt.jpg', null, null, true);
        }

        return null;
    }

    private function getValue(string $key)
    {
        return data_get($this->data, $key);
    }
}
