<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * CreateReservationRequest
 * 
 * SOLID - Single Responsibility Principle (SRP):
 * Bu sınıf sadece rezervasyon oluşturma isteği validasyonundan sorumludur.
 */
class CreateReservationRequest extends FormRequest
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
            'event_id' => ['required', 'uuid'],
            'seat_id' => ['required', 'uuid'],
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
            'event_id.required' => 'Event ID zorunludur.',
            'event_id.uuid' => 'Event ID geçerli bir UUID olmalıdır.',
            'seat_id.required' => 'Seat ID zorunludur.',
            'seat_id.uuid' => 'Seat ID geçerli bir UUID olmalıdır.',
        ];
    }
}

