<?php

declare(strict_types=1);

namespace App\Http\Requests\Events;

use App\Domains\Events\Models\Event;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Throwable;

final class UpdateEventDetailsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $event = $this->route('event');

        return $event instanceof Event && $this->user()?->can('updateDetails', $event) === true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['title' => trim((string) $this->input('title'))]);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'event_date' => ['required', 'string', 'date_format:Y-m-d\TH:i'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'title.max' => 'يجب ألا يزيد عنوان المناسبة على 200 حرف.',
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->has('event_date')) {
                return;
            }

            try {
                $eventDate = $this->localEventDate();
            } catch (Throwable) {
                $validator->errors()->add('event_date', 'موعد المناسبة غير صالح لهذه المنطقة الزمنية.');

                return;
            }

            if ($eventDate->format('Y-m-d\TH:i') !== $this->input('event_date') || $eventDate->lessThanOrEqualTo(CarbonImmutable::now($eventDate->getTimezone()))) {
                $validator->errors()->add('event_date', 'يُرجى اختيار موعد مستقبلي صالح للمناسبة.');

                return;
            }

            $years = (int) config('methaq.limits.max_event_years_ahead');
            if ($eventDate->greaterThan(CarbonImmutable::now($eventDate->getTimezone())->addYears($years))) {
                $validator->errors()->add('event_date', "يُرجى اختيار موعد خلال {$years} سنوات من اليوم.");
            }
        }];
    }

    /** The owner's date, read in the invitation timezone (the only zone the platform uses). */
    public function eventDate(): CarbonImmutable
    {
        return $this->localEventDate();
    }

    private function localEventDate(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat(
            'Y-m-d\TH:i',
            (string) $this->input('event_date'),
            (string) config('methaq.invitation_timezone'),
        );
    }
}
