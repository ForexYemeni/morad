<?php

namespace App\Filament\Resources\Courses\Schemas;

use App\Enums\CourseStatus;
use App\Enums\CourseType;
use App\Models\CourseLevel;
use App\Models\Specialty;
use App\Models\User;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CourseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات الدورة الأساسية')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('عنوان الدورة')
                            ->required()
                            ->maxLength(255),

                        Select::make('specialty_id')
                            ->label('التخصص')
                            ->options(fn () => Specialty::where('status', 'active')
                                ->pluck('name', 'id')
                                ->mapWithKeys(fn ($name, $id) => [(string) $id => $name])
                                ->all())
                            ->required()
                            ->native(true)
                            ->live(),

                        Select::make('level_id')
                            ->label('المستوى')
                            ->options(fn () => CourseLevel::orderBy('position')
                                ->pluck('name', 'id')
                                ->mapWithKeys(fn ($name, $id) => [(string) $id => $name])
                                ->all())
                            ->required()
                            ->native(true)
                            ->live(),

                        Select::make('instructor_id')
                            ->label('المدرب المسؤول')
                            ->options(fn () => User::whereHas('role', fn ($q) => $q->where('slug', 'instructor'))
                                ->where('is_active', true)
                                ->pluck('name', 'id')
                                ->mapWithKeys(fn ($name, $id) => [(string) $id => $name])
                                ->all())
                            ->required()
                            ->native(true)
                            ->live()
                            ->helperText('يجب إنشاء حساب المدرب أولاً من قائمة المستخدمين'),

                        TextInput::make('hours')
                            ->label('عدد الساعات التدريبية')
                            ->numeric()
                            ->minValue(1)
                            ->required()
                            ->default(10),

                        TextInput::make('slug')
                            ->label('المعرف (slug)')
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->helperText('يُترك فارغاً لتوليده تلقائياً من العنوان'),
                    ]),

                Section::make('الأوصاف')
                    ->schema([
                        TextInput::make('short_description')
                            ->label('وصف مختصر')
                            ->required()
                            ->maxLength(500)
                            ->columnSpanFull(),

                        MarkdownEditor::make('detailed_description')
                            ->label('وصف تفصيلي')
                            ->required()
                            ->default('')
                            ->live()
                            ->columnSpanFull(),
                    ]),

                Section::make('النوع والرسوم')
                    ->columns(2)
                    ->schema([
                        Select::make('type')
                            ->label('نوع الدورة')
                            ->options(collect(CourseType::cases())
                                ->mapWithKeys(fn (CourseType $t) => [$t->value => $t->label()])
                                ->toArray())
                            ->required()
                            ->default(CourseType::Free->value)
                            ->native(true)
                            ->live(),

                        TextInput::make('price')
                            ->label('رسوم الدورة')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->visible(fn (callable $get) => ($get('type') ?? 'free') === 'paid')
                            ->required(fn (callable $get) => ($get('type') ?? 'free') === 'paid')
                            ->suffix('ر.س')
                            ->helperText('تظهر فقط للدورات المدفوعة'),
                    ]),

                Section::make('المتطلبات والأهداف')
                    ->schema([
                        CheckboxList::make('requirements')
                            ->label('متطلبات الالتحاق')
                            ->options([
                                'لا توجد متطلبات سابقة' => 'لا توجد متطلبات سابقة',
                                'إجادة استخدام الحاسوب' => 'إجادة استخدام الحاسوب',
                                'إجادة اللغة الإنجليزية' => 'إجادة اللغة الإنجليزية',
                                'خبرة سابقة في المجال' => 'خبرة سابقة في المجال',
                                'إنجاز دورة المستوى السابق' => 'إنجاز دورة المستوى السابق',
                            ])
                            ->columns(1)
                            ->columnSpanFull(),

                        CheckboxList::make('objectives')
                            ->label('الأهداف التعليمية')
                            ->options([
                                'اكتساب معرفة عملية بالموضوع' => 'اكتساب معرفة عملية بالموضوع',
                                'تطبيق ما تعلم في مشاريع حقيقية' => 'تطبيق ما تعلم في مشاريع حقيقية',
                                'الحصول على شهادة إتمام' => 'الحصول على شهادة إتمام',
                                'تطوير مهارات قابلة للتوظيف' => 'تطوير مهارات قابلة للتوظيف',
                                'فهم المفاهيم الأساسية' => 'فهم المفاهيم الأساسية',
                            ])
                            ->columns(1)
                            ->columnSpanFull(),

                        CheckboxList::make('outcomes')
                            ->label('مخرجات التعلم')
                            ->options([
                                'قدرة على التنفيذ المستقل' => 'قدرة على التنفيذ المستقل',
                                'فهم أفضل للممارسات الحديثة' => 'فهم أفضل للممارسات الحديثة',
                                'ملف أعمال عملي' => 'ملف أعمال عملي',
                                'استعداد للامتحان الاحترافي' => 'استعداد للامتحان الاحترافي',
                            ])
                            ->columns(1)
                            ->columnSpanFull(),
                    ]),

                Section::make('الحالة والنشر')
                    ->columns(2)
                    ->schema([
                        Select::make('status')
                            ->label('حالة الدورة')
                            ->options(
                                collect(CourseStatus::cases())
                                    ->mapWithKeys(fn (CourseStatus $s) => [$s->value => $s->label()])
                                    ->toArray()
                            )
                            ->required()
                            ->default(CourseStatus::Draft->value)
                            ->native(false)
                            ->helperText('النشر يتطلب اكتمال البيانات الأساسية'),

                        Toggle::make('enrollment_open')
                            ->label('فتح التسجيل')
                            ->default(true),
                    ]),
            ]);
    }
}
