<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreClientAddressRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $userId = auth()->id();
        
        return [
            'client_id' => [
                'required',
                'integer',
                'exists:clients,id,user_id,' . $userId,
            ],
            'address' => 'required|string|max:500',
            'city' => 'nullable|string|max:255',
            'postal_code' => 'nullable|string|max:20',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'notes' => 'nullable|string',
            'is_default' => 'nullable|boolean',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Автоматически устанавливаем user_id текущего пользователя
        $this->merge([
            'user_id' => auth()->id(),
        ]);
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'client_id.required' => 'Клиент обязателен для заполнения',
            'client_id.exists' => 'Выбранный клиент недоступен',
            'address.required' => 'Адрес обязателен для заполнения',
            'latitude.between' => 'Широта должна быть в диапазоне от -90 до 90',
            'longitude.between' => 'Долгота должна быть в диапазоне от -180 до 180',
        ];
    }
}

