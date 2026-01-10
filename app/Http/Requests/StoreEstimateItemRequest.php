<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEstimateItemRequest extends FormRequest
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
        return [
            'estimate_id' => 'required|integer|exists:estimates,id',
            'type_of_work_id' => [
                'nullable',
                'integer',
                'required_without:material_id',
                Rule::exists('types_of_work', 'id'),
            ],
            'material_id' => [
                'nullable',
                'integer',
                'required_without:type_of_work_id',
                Rule::exists('materials', 'id'),
            ],
            'kind_id' => 'required|integer|exists:kinds,id',
            'unit_id' => 'required|integer|exists:units,id',
            'name' => 'required|string|max:255',
            'quantity' => 'required|numeric|min:0',
            'price_client' => 'required|numeric|min:0',
            'price_dealer' => 'nullable|numeric|min:0',
            'price_montage' => 'nullable|numeric|min:0',
            'order' => 'nullable|integer|min:0',
            'notes' => 'nullable|string',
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
            'estimate_id.required' => 'Смета обязательна для заполнения',
            'estimate_id.exists' => 'Выбранная смета не найдена',
            'type_of_work_id.required_without' => 'Необходимо указать либо тип работы, либо материал',
            'material_id.required_without' => 'Необходимо указать либо тип работы, либо материал',
            'kind_id.required' => 'Вид обязателен для заполнения',
            'kind_id.exists' => 'Выбранный вид не найден',
            'unit_id.required' => 'Единица измерения обязательна для заполнения',
            'unit_id.exists' => 'Выбранная единица измерения не найдена',
            'name.required' => 'Наименование обязательно для заполнения',
            'quantity.required' => 'Количество обязательно для заполнения',
            'quantity.min' => 'Количество не может быть отрицательным',
            'price_client.required' => 'Цена обязательна для заполнения',
            'price_client.min' => 'Цена не может быть отрицательной',
        ];
    }
}

