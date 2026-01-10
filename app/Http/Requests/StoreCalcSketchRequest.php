<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCalcSketchRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Проверяем, что пользователь авторизован
        return auth()->check();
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
            // ID расчета (опционально, если нет - создается новый)
            'calc_id' => 'nullable|string|max:255',
            
            // Изображение чертежа (SVG в base64)
            'calc_img' => 'nullable|string',
            
            // Геометрические данные чертежа
            'drawing_data' => 'nullable|array',
            'drawing_data.walls' => 'nullable|array',
            'drawing_data.diags' => 'nullable|array',
            'drawing_data.vertices' => 'nullable|array',
            'drawing_data.innerCutouts' => 'nullable|array',
            'drawing_data.lights' => 'nullable|array',
            'drawing_data.polotna' => 'nullable|array',
            'drawing_data.seams' => 'nullable|array',
            
            // Параметры комнаты из формы
            'n4' => 'nullable|numeric|min:0', // площадь комнаты
            'n5' => 'nullable|numeric|min:0', // периметр комнаты
            'n9' => 'nullable|integer|min:0', // количество углов
            
            // Параметры материала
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
            'width' => 'nullable|integer|min:1',
            
            // Параметры усадки
            'p_usadki_final' => 'nullable|numeric|min:0.1|max:2.0',
            
            // Клиент и помещение (обязательные)
            'client_id' => [
                'required',
                'integer',
                Rule::exists('clients', 'id')->where('user_id', $userId),
            ],
            'room_id' => [
                'required',
                'integer',
                'exists:rooms,id',
            ],
            
            // Дополнительные данные
            'title' => 'nullable|string|max:255',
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
            'client_id.required' => 'Необходимо выбрать клиента',
            'client_id.exists' => 'Выбранный клиент не найден или нет доступа',
            'room_id.required' => 'Необходимо выбрать помещение',
            'room_id.exists' => 'Выбранное помещение не найдено',
            'texture_id.exists' => 'Выбранная текстура не найдена или нет доступа',
            'manufacturer_id.exists' => 'Выбранный производитель не найден или нет доступа',
            'color_id.exists' => 'Выбранный цвет не найден или нет доступа',
            'n4.numeric' => 'Площадь комнаты должна быть числом',
            'n5.numeric' => 'Периметр комнаты должен быть числом',
            'n9.integer' => 'Количество углов должно быть целым числом',
            'width.integer' => 'Ширина материала должна быть целым числом',
            'width.min' => 'Ширина материала должна быть больше 0',
        ];
    }

    /**
     * Configure the validator instance.
     *
     * @param  \Illuminate\Validation\Validator  $validator
     * @return void
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $userId = auth()->id();
            $roomId = $this->input('room_id');
            $clientId = $this->input('client_id');

            // Проверяем, что помещение принадлежит выбранному клиенту
            if ($roomId && $clientId) {
                $room = \App\Models\Room::find($roomId);
                if ($room && $room->client_address_id) {
                    $address = \App\Models\ClientAddress::find($room->client_address_id);
                    if ($address && $address->client_id != $clientId) {
                        $validator->errors()->add(
                            'room_id',
                            'Выбранное помещение не принадлежит выбранному клиенту'
                        );
                    }
                }
            }

            // Проверяем, что помещение доступно пользователю
            if ($roomId) {
                $room = \App\Models\Room::find($roomId);
                if ($room && $room->user_id && $room->user_id != $userId) {
                    $validator->errors()->add(
                        'room_id',
                        'Нет доступа к выбранному помещению'
                    );
                }
            }
        });
    }
}

