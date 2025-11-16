<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * StoreEventRequest
 * 
 * SOLID - Single Responsibility Principle (SRP):
 * This class is only responsible for event creation request validation.
 */
class StoreEventRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Protected by JWT middleware
    }

    /**
     * Handle a failed validation attempt.
     * Returns JSON response for API requests.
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
                'message' => 'Validation error.',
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
            'name.required' => 'Event name is required.',
            'name.max' => 'Event name cannot exceed 255 characters.',
            'date.required' => 'Date is required.',
            'date.date' => 'Please enter a valid date.',
            'date.after_or_equal' => 'Date cannot be before today.',
            'start_time.required' => 'Start time is required.',
            'start_time.date_format' => 'Start time format is invalid (H:i:s).',
            'end_time.required' => 'End time is required.',
            'end_time.date_format' => 'End time format is invalid (H:i:s).',
            'end_time.after' => 'End time must be after start time.',
            'total_seats.required' => 'Total seats is required.',
            'total_seats.integer' => 'Total seats must be an integer.',
            'total_seats.min' => 'Total seats must be at least 1.',
            'total_seats.max' => 'Total seats cannot exceed 10000.',
        ];
    }
}

