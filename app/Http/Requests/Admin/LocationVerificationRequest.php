<?php

namespace App\Http\Requests\Admin;

use App\Models\Location;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Explicit owner confirmation before a location may be published or indexed.
 */
class LocationVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $location = $this->route('location');

        return $location instanceof Location && (bool) $this->user()?->can('update', $location);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'confirmed' => ['accepted'],
            'note' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    /**
     * A demo or incomplete location cannot be confirmed as real.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                /** @var Location $location */
                $location = $this->route('location');

                if ($location->is_demo) {
                    $validator->errors()->add('confirmed', 'Demo lokacija ne može biti verifikovana. Prvo uklonite oznaku demo i unesite stvarne podatke.');

                    return;
                }

                $missing = array_keys(array_filter([
                    'adresa' => blank($location->address_line),
                    'grad' => blank($location->city),
                    'telefon' => blank($location->phone),
                    'radno vreme' => ! $location->openingHours()->exists(),
                ]));

                if ($missing !== []) {
                    $validator->errors()->add('confirmed', 'Pre verifikacije unesite: '.implode(', ', $missing).'.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'confirmed.accepted' => 'Potvrdite da je vlasnik potvrdio adresu, telefon, radno vreme i cene.',
            'note.required' => 'Upišite ko je i kada potvrdio podatke.',
            'note.min' => 'Napomena mora imati bar :min karaktera (ko je i kada potvrdio podatke).',
        ];
    }
}
