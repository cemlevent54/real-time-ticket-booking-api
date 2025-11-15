<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * StoreEventRequest
 * 
 * SOLID - Single Responsibility Principle (SRP):
 * Bu sınıf sadece event oluşturma isteği validasyonundan sorumludur.
 */
class StoreEventRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i:s'],
            'end_time' => ['required', 'date_format:H:i:s', 'after:start_time'],
            'total_seats' => ['required', 'integer', 'min:1', 'max:10000'],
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
            'name.required' => 'Event adı zorunludur.',
            'name.max' => 'Event adı en fazla 255 karakter olabilir.',
            'date.required' => 'Tarih zorunludur.',
            'date.date' => 'Geçerli bir tarih giriniz.',
            'date.after_or_equal' => 'Tarih bugünden önce olamaz.',
            'start_time.required' => 'Başlangıç saati zorunludur.',
            'start_time.date_format' => 'Başlangıç saati formatı geçersiz (H:i:s).',
            'end_time.required' => 'Bitiş saati zorunludur.',
            'end_time.date_format' => 'Bitiş saati formatı geçersiz (H:i:s).',
            'end_time.after' => 'Bitiş saati başlangıç saatinden sonra olmalıdır.',
            'total_seats.required' => 'Toplam koltuk sayısı zorunludur.',
            'total_seats.integer' => 'Toplam koltuk sayısı bir tam sayı olmalıdır.',
            'total_seats.min' => 'Toplam koltuk sayısı en az 1 olmalıdır.',
            'total_seats.max' => 'Toplam koltuk sayısı en fazla 10000 olabilir.',
        ];
    }
}

