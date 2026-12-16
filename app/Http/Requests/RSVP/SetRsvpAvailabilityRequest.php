<?php

declare(strict_types=1);

namespace App\Http\Requests\RSVP;

use App\Domains\Events\Models\Event;
use Illuminate\Foundation\Http\FormRequest;

final class SetRsvpAvailabilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $event = $this->route('event');

        return $event instanceof Event && $this->user()?->can('update', $event) === true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['enabled' => ['required', 'boolean']];
    }
}
