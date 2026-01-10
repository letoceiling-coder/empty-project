<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMaterialRequest extends FormRequest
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
            'texture_id' => [
                'required',
                'integer',
                Rule::exists('textures', 'id')->where(function ($query) use ($userId) {
                    $query->where(function($q) use ($userId) {
                        $q->where('user_id', $userId)->orWhereNull('user_id');
                    });
                }),
            ],
            'manufacturer_id' => [
                'required',
                'integer',
                Rule::exists('manufacturers', 'id')->where(function ($query) use ($userId) {
                    $query->where(function($q) use ($userId) {
                        $q->where('user_id', $userId)->orWhereNull('user_id');
                    });
                }),
            ],
            'color_id' => [
                'required',
                'integer',
                Rule::exists('colors', 'id')->where(function ($query) use ($userId) {
                    $query->where(function($q) use ($userId) {
                        $q->where('user_id', $userId)->orWhereNull('user_id');
                    });
                }),
            ],
            'width' => 'required|integer|min:1|max:1000',
            'name' => 'nullable|string|max:255',
            'price' => 'required|numeric|min:0',
            'price_dealer' => 'nullable|numeric|min:0',
            'price_montage' => 'nullable|numeric|min:0',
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
            'texture_id.required' => 'Текстура обязательна для заполнения',
            'texture_id.exists' => 'Выбранная текстура недоступна',
            'manufacturer_id.required' => 'Производитель обязателен для заполнения',
            'manufacturer_id.exists' => 'Выбранный производитель недоступен',
            'color_id.required' => 'Цвет обязателен для заполнения',
            'color_id.exists' => 'Выбранный цвет недоступен',
            'width.required' => 'Ширина обязательна для заполнения',
            'width.min' => 'Ширина должна быть не менее 1 см',
            'width.max' => 'Ширина не должна превышать 1000 см',
            'price.required' => 'Цена обязательна для заполнения',
            'price.min' => 'Цена не может быть отрицательной',
        ];
    }
}

