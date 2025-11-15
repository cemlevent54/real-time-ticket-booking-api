<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * PurchaseReservationRequest
 * 
 * SOLID - Single Responsibility Principle (SRP):
 * Bu sınıf sadece rezervasyon satın alma isteği validasyonundan sorumludur.
 */
class PurchaseReservationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // JWT middleware ile korunacak
    }

    /**
     * Handle a failed validation attempt.
     */
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Validasyon hatası.',
                'errors' => $validator->errors(),
            ], 422)
        );
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'reservation_id' => ['required', 'uuid'],
            'price' => ['required', 'numeric', 'min:0'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reservation_id.required' => 'Rezervasyon ID zorunludur.',
            'reservation_id.uuid' => 'Rezervasyon ID geçerli bir UUID olmalıdır.',
            'price.required' => 'Fiyat zorunludur.',
            'price.numeric' => 'Fiyat bir sayı olmalıdır.',
            'price.min' => 'Fiyat 0 veya daha büyük olmalıdır.',
        ];
    }
}

