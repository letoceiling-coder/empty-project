<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTypeOfWorkRequest extends FormRequest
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
            'name' => 'required|string|max:255',
            'group_id' => [
                'nullable',
                'integer',
                Rule::exists('groups', 'id')->where(function ($query) use ($userId) {
                    $query->where(function($q) use ($userId) {
                        $q->where('user_id', $userId)->orWhereNull('user_id');
                    });
                }),
            ],
            'kind_id' => 'required|integer|exists:kinds,id',
            'unit_id' => 'required|integer|exists:units,id',
            'price' => 'required|numeric|min:0',
            'price_dealer' => 'nullable|numeric|min:0',
            'price_montage' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
            'order' => 'nullable|integer|min:0',
            'active' => 'nullable|boolean',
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
            'name.required' => 'Название работы обязательно для заполнения',
            'kind_id.required' => 'Вид работы обязателен для заполнения',
            'kind_id.exists' => 'Выбранный вид работы не найден',
            'unit_id.required' => 'Единица измерения обязательна для заполнения',
            'unit_id.exists' => 'Выбранная единица измерения не найдена',
            'group_id.exists' => 'Выбранная группа недоступна',
            'price.required' => 'Цена обязательна для заполнения',
            'price.min' => 'Цена не может быть отрицательной',
        ];
    }
}

