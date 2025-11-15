<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * UpdateEventRequest
 * 
 * SOLID - Single Responsibility Principle (SRP):
 * Bu sınıf sadece event güncelleme isteği validasyonundan sorumludur.
 */
class UpdateEventRequest extends FormRequest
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
     * API istekleri için JSON response döndürür.
     *
     * @param  \Illuminate\Contracts\Validation\Validator  $validator
     * @return void
     *
     * @throws \Illuminate\Http\Exceptions\HttpResponseException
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
            'name' => ['sometimes', 'string', 'max:255'],
            'date' => ['sometimes', 'date', 'after_or_equal:today'],
            'start_time' => ['sometimes', 'date_format:H:i:s'],
            'end_time' => ['sometimes', 'date_format:H:i:s', 'after:start_time'],
            'total_seats' => ['sometimes', 'integer', 'min:1', 'max:10000'],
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
            'name.string' => 'Event adı bir metin olmalıdır.',
            'name.max' => 'Event adı en fazla 255 karakter olabilir.',
            'date.date' => 'Geçerli bir tarih giriniz.',
            'date.after_or_equal' => 'Tarih bugünden önce olamaz.',
            'start_time.date_format' => 'Başlangıç saati formatı geçersiz (H:i:s).',
            'end_time.date_format' => 'Bitiş saati formatı geçersiz (H:i:s).',
            'end_time.after' => 'Bitiş saati başlangıç saatinden sonra olmalıdır.',
            'total_seats.integer' => 'Toplam koltuk sayısı bir tam sayı olmalıdır.',
            'total_seats.min' => 'Toplam koltuk sayısı en az 1 olmalıdır.',
            'total_seats.max' => 'Toplam koltuk sayısı en fazla 10000 olabilir.',
        ];
    }
}

