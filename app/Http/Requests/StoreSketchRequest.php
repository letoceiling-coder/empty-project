<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSketchRequest extends FormRequest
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
                Rule::exists('clients', 'id')->where('user_id', $userId),
            ],
            'client_address_id' => [
                'nullable',
                'integer',
                Rule::exists('client_addresses', 'id')->where('user_id', $userId),
            ],
            'room_id' => [
                'nullable',
                'integer',
                Rule::exists('rooms', 'id')->where('user_id', $userId),
            ],
            'texture_id' => [
                'nullable',
                'integer',
                Rule::exists('textures', 'id')->where(function ($query) use ($userId) {
                    $query->where(function($q) use ($userId) {
                        $q->where('user_id', $userId)->orWhereNull('user_id');
                    });
                }),
            ],
            'manufacturer_id' => [
                'nullable',
                'integer',
                Rule::exists('manufacturers', 'id')->where(function ($query) use ($userId) {
                    $query->where(function($q) use ($userId) {
                        $q->where('user_id', $userId)->orWhereNull('user_id');
                    });
                }),
            ],
            'color_id' => [
                'nullable',
                'integer',
                Rule::exists('colors', 'id')->where(function ($query) use ($userId) {
                    $query->where(function($q) use ($userId) {
                        $q->where('user_id', $userId)->orWhereNull('user_id');
                    });
                }),
            ],
            'material_id' => 'nullable|integer|exists:materials,id',
            'title' => 'nullable|string|max:255',
            'calc_id' => 'nullable|string|max:255',
            'status' => 'nullable|in:draft,completed,archived',
            'room_area' => 'nullable|numeric|min:0',
            'perimeter' => 'nullable|numeric|min:0',
            'perimeter_shrink' => 'nullable|numeric|min:0',
            'angles_count' => 'nullable|integer|min:0',
            'width_final' => 'nullable|integer|min:1',
            'sq_polotna' => 'nullable|numeric|min:0',
            'square_obrezkov' => 'nullable|numeric|min:0',
            'p_usadki_final' => 'nullable|numeric|min:0|max:10',
            'angle_final' => 'nullable|numeric',
            'curvilinear_length' => 'nullable|numeric|min:0',
            'inner_cutout_length' => 'nullable|numeric|min:0',
            'seam' => 'nullable|boolean',
            'seam_length' => 'nullable|numeric|min:0',
            'seam_length_shrunk' => 'nullable|numeric|min:0',
            'drawing_data' => 'nullable|array',
            'polotna_data' => 'nullable|array',
            'cuts_json' => 'nullable|array',
            'lines_length' => 'nullable|array',
            'optimized_data' => 'nullable|array',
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
            'client_address_id.exists' => 'Выбранный адрес недоступен',
            'room_id.exists' => 'Выбранное помещение недоступно',
            'texture_id.exists' => 'Выбранная текстура недоступна',
            'manufacturer_id.exists' => 'Выбранный производитель недоступен',
            'color_id.exists' => 'Выбранный цвет недоступен',
            'material_id.exists' => 'Выбранный материал не найден',
            'status.in' => 'Недопустимый статус чертежа',
        ];
    }
}

