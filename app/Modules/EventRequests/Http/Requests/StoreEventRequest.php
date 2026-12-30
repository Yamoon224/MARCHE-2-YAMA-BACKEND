<?php

declare(strict_types=1);

namespace App\Modules\EventRequests\Http\Requests;

use App\Modules\EventRequests\Models\EventRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEventRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9 ().-]{8,}$/'],
            'event_type' => ['required', Rule::in(EventRequest::TYPES)],
            'event_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'guests' => ['required', 'integer', 'min:1', 'max:10000'],
            'budget_eur' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'details' => ['nullable', 'string', 'max:2000'],
            // Champ piège invisible : un humain le laisse vide, un robot le remplit.
            'website' => ['prohibited'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Indiquez votre nom.',
            'name.min' => 'Indiquez votre nom.',
            'phone.required' => 'Indiquez votre numéro de téléphone.',
            'phone.regex' => 'Numéro de téléphone invalide.',
            'event_type.required' => "Choisissez le type d'événement.",
            'event_date.required' => "Indiquez la date de l'événement.",
            'event_date.after_or_equal' => 'La date doit être à venir.',
            'guests.required' => 'Indiquez le nombre de personnes.',
            'guests.min' => 'Indiquez au moins une personne.',
        ];
    }
}
