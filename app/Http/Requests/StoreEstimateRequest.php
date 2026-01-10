<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEstimateRequest extends FormRequest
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
            'sketch_id' => [
                'nullable',
                'integer',
                Rule::exists('sketches', 'id')->where('user_id', $userId),
            ],
            'client_id' => [
                'required',
                'integer',
                Rule::exists('clients', 'id')->where('user_id', $userId),
            ],
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|in:draft,approved,sent,paid,cancelled',
            'date' => 'nullable|date',
            'valid_until' => 'nullable|date|after_or_equal:date',
            'notes' => 'nullable|string',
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
            'sketch_id.exists' => 'Выбранный чертеж недоступен',
            'status.in' => 'Недопустимый статус сметы',
            'valid_until.after_or_equal' => 'Дата окончания действия должна быть не раньше даты создания',
        ];
    }
}

