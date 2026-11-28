<?php

declare(strict_types=1);

namespace App\Http\Requests\Payments;

use App\Domains\Events\Models\Event;
use App\Domains\Payments\Actions\CreateManualPaymentAction;
use App\Domains\Payments\Models\BankAccount;
use App\Domains\Payments\Services\LydAmount;
use App\Domains\Payments\Services\ManualPaymentEligibility;
use App\Domains\Payments\Services\TransferReference;
use App\Domains\Users\Models\User;
use App\Domains\Users\Services\CloudMsgSettings;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

final class SubmitPaymentReceiptRequest extends FormRequest
{
    /** Owners may state a transfer made up to this many days ago. */
    public const TRANSFER_WINDOW_DAYS = 30;

    public function authorize(): bool
    {
        $owner = $this->user();
        $event = $this->route('event');

        return $owner instanceof User && $event instanceof Event && $owner->can('update', $event);
    }

    /** @return array<string, list<string>|Closure|string> */
    public function rules(): array
    {
        $event = $this->route('event');
        $hasStoredAccounts = BankAccount::query()->visible()->exists();
        $zone = (string) config('methaq.invitation_timezone', 'Africa/Tripoli');

        return [
            'receipt' => ['required', 'file', 'mimes:'.implode(',', [...CreateManualPaymentAction::RECEIPT_EXTENSIONS, 'jpeg']), 'max:'.CreateManualPaymentAction::MAX_RECEIPT_KILOBYTES],
            'render' => [CloudMsgSettings::get('enabled') ? 'required' : 'nullable', 'file', 'mimetypes:image/png', 'max:6144'],
            'expectedRevision' => [CloudMsgSettings::get('enabled') ? 'required' : 'nullable', 'integer', 'min:1', 'max:4294967295'],
            'transfer_reference' => ['bail', 'required', 'string', 'max:32', function (string $attribute, mixed $value, Closure $fail) use ($event): void {
                if (! $event instanceof Event || ! is_string($value) || ! TransferReference::matches($value, $event)) {
                    $fail('رقم المرجع لا يطابق هذه المناسبة. يُرجى التحقق منه.');
                }
            }],
            'transfer_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.now($zone)->subDays(self::TRANSFER_WINDOW_DAYS)->toDateString(), 'before_or_equal:'.now($zone)->toDateString()],
            'transferred_amount' => ['bail', 'required', 'integer', function (string $attribute, mixed $value, Closure $fail) use ($event): void {
                if (! $event instanceof Event) {
                    $fail('المبلغ المحوَّل يجب أن يساوي قيمة الطلب.');

                    return;
                }
                $priceMinor = app(ManualPaymentEligibility::class)->priceMinor($event);
                if ((int) $value * LydAmount::MINOR_UNITS_PER_DINAR !== $priceMinor) {
                    $fail('المبلغ المحوَّل يجب أن يساوي قيمة الطلب.');
                }
            }],
            'bank_account_id' => [
                $hasStoredAccounts ? 'required' : 'nullable',
                'integer',
                Rule::exists('bank_accounts', 'id')->where('is_active', true),
            ],
            'amount' => ['prohibited'],
            'currency' => ['prohibited'],
            'gateway' => ['prohibited'],
            'status' => ['prohibited'],
            'entitlements' => ['prohibited'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'receipt.required' => 'اختاري صورة القسيمة أو ملف PDF.',
            'receipt.file' => 'تعذّر رفع الملف. حاولي مرة أخرى.',
            'receipt.uploaded' => 'تعذّر رفع الملف. تأكدي أن حجمه لا يتجاوز 5 ميغابايت.',
            'receipt.mimes' => 'الملف يجب أن يكون صورة JPG أو PNG أو WEBP، أو ملف PDF.',
            'receipt.max' => 'حجم الملف يجب ألا يتجاوز 5 ميغابايت.',
            'transfer_reference.required' => 'يُرجى إدخال رقم المرجع الذي استُخدم في التحويل.',
            'transfer_reference.max' => 'رقم المرجع طويل جداً.',
            'transfer_date.required' => 'يُرجى تحديد تاريخ التحويل.',
            'transfer_date.date_format' => 'تاريخ التحويل غير صحيح.',
            'transfer_date.after_or_equal' => 'يُقبل تاريخ تحويل خلال الثلاثين يوماً الأخيرة فقط.',
            'transfer_date.before_or_equal' => 'تاريخ التحويل لا يمكن أن يكون في المستقبل.',
            'transferred_amount.required' => 'يُرجى إدخال المبلغ المحوَّل بالدينار.',
            'transferred_amount.integer' => 'المبلغ يجب أن يكون رقماً صحيحاً بالدينار.',
            'bank_account_id.required' => 'يُرجى اختيار الحساب الذي تم التحويل إليه.',
            'bank_account_id.integer' => 'الحساب المختار غير صحيح.',
            'bank_account_id.exists' => 'الحساب المختار غير متاح. يُرجى اختيار حساب آخر.',
        ];
    }

    public function receipt(): UploadedFile
    {
        $receipt = $this->file('receipt');
        abort_unless($receipt instanceof UploadedFile, 422);

        return $receipt;
    }

    public function transferReference(): string
    {
        return (string) $this->validated('transfer_reference');
    }

    public function transferDate(): string
    {
        return (string) $this->validated('transfer_date');
    }

    public function transferredAmountLyd(): int
    {
        return (int) $this->validated('transferred_amount');
    }

    public function bankAccountId(): ?int
    {
        $id = $this->validated('bank_account_id');

        return $id === null || $id === '' ? null : (int) $id;
    }
}
