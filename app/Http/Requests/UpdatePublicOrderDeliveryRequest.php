<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Concerns\LocationValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Sent by the customer from the public order page; holding the order link is the authorisation.
 */
final class UpdatePublicOrderDeliveryRequest extends FormRequest
{
    use LocationValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...self::locationRules('delivery_', required: true),
            'delivery_landmark' => ['nullable', 'string', 'max:255'],
        ];
    }
}
