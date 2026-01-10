<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCalcSketchRequest;
use App\Models\Sketch;
use App\Models\SketchWall;
use App\Models\SketchDiagonal;
use App\Models\SketchVertex;
use App\Models\SketchInnerCutout;
use App\Models\SketchLighting;
use App\Models\SketchCanvas;
use App\Models\SketchSeam;
use App\Services\SketchMediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Контроллер для обработки чертежей из /calc приложения
 */
class CalcSketchController extends Controller
{
    protected $sketchMediaService;

    public function __construct(SketchMediaService $sketchMediaService)
    {
        $this->sketchMediaService = $sketchMediaService;
    }

    /**
     * Сохранить чертеж из /calc приложения
     * 
     * @param StoreCalcSketchRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function saveSketch(StoreCalcSketchRequest $request)
    {
        try {
            $userId = auth()->id();
            $calcId = $request->input('calc_id');
            $clientId = $request->input('client_id');
            $roomId = $request->input('room_id');

            // Получаем client_address_id из помещения
            $room = \App\Models\Room::find($roomId);
            if (!$room) {
                return response()->json([
                    'success' => false,
                    'message' => 'Помещение не найдено',
                ], 404);
            }
            $clientAddressId = $room->client_address_id;

            // Используем транзакцию для атомарности операций
            DB::beginTransaction();

            try {
                // Находим или создаем чертеж
                $sketch = null;
                if ($calcId) {
                    $sketch = Sketch::where('calc_id', $calcId)
                        ->where('user_id', $userId)
                        ->first();
                }

                if (!$sketch) {
                    // Создаем новый чертеж
                    $sketch = Sketch::create([
                        'user_id' => $userId,
                        'client_id' => $clientId,
                        'client_address_id' => $clientAddressId,
                        'room_id' => $roomId,
                        'calc_id' => $calcId ?: 'calc_' . time() . '_' . uniqid(),
                        'status' => 'draft',
                        'title' => $request->input('title') ?: 'Чертеж ' . date('d.m.Y H:i'),
                    ]);
                } else {
                    // Обновляем существующий чертеж
                    $sketch->update([
                        'client_id' => $clientId,
                        'client_address_id' => $clientAddressId,
                        'room_id' => $roomId,
                        'title' => $request->input('title') ?: $sketch->title,
                    ]);
                }

                // Вычисляем параметры чертежа
                $this->calculateAndSaveSketchParameters($sketch, $request);

                // Сохраняем изображение, если передано
                if ($request->has('calc_img') && !empty($request->input('calc_img'))) {
                    $calcImg = $request->input('calc_img');
                    
                    // Удаляем префикс data:image/svg+xml;base64, если есть
                    $calcImg = preg_replace('/^data:image\/svg\+xml;base64,/', '', $calcImg);
                    
                    try {
                        $this->sketchMediaService->saveSketchImage(
                            $sketch,
                            $calcImg,
                            ($sketch->calc_id ?: 'sketch_' . $sketch->id) . '.svg'
                        );
                    } catch (\Exception $e) {
                        Log::warning('Ошибка сохранения изображения чертежа', [
                            'sketch_id' => $sketch->id,
                            'error' => $e->getMessage(),
                        ]);
                        // Не прерываем сохранение, если изображение не сохранилось
                    }
                }

                // Сохраняем геометрические элементы, если переданы
                if ($request->has('drawing_data') && is_array($request->input('drawing_data'))) {
                    $this->saveSketchGeometry($sketch, $request->input('drawing_data'));
                }

                DB::commit();

                // Загружаем связи для ответа
                $sketch->load([
                    'client', 'clientAddress', 'room',
                    'texture', 'manufacturer', 'color', 'material',
                    'images',
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Чертеж успешно сохранен',
                    'data' => [
                        'sketch_id' => $sketch->id,
                        'calc_id' => $sketch->calc_id,
                        'sketch' => $sketch,
                    ],
                ]);

            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }

        } catch (\Exception $e) {
            Log::error('Ошибка сохранения чертежа', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request' => $request->except(['calc_img', 'drawing_data']), // Не логируем большие данные
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ошибка сохранения чертежа: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Вычислить и сохранить параметры чертежа
     * 
     * @param Sketch $sketch
     * @param Request $request
     * @return void
     */
    protected function calculateAndSaveSketchParameters(Sketch $sketch, Request $request): void
    {
        $updateData = [];

        // Параметры комнаты
        if ($request->has('n4')) {
            $updateData['room_area'] = $request->input('n4');
        }
        
        if ($request->has('n5')) {
            $updateData['perimeter'] = $request->input('n5');
            
            // Вычисляем периметр с учетом усадки (p_usadki_final)
            $pUsadkiFinal = $request->input('p_usadki_final', 1.0);
            $updateData['perimeter_shrink'] = $updateData['perimeter'] * $pUsadkiFinal;
        }
        
        if ($request->has('n9')) {
            $updateData['angles_count'] = $request->input('n9');
        }

        // Параметры материала
        if ($request->has('texture_id')) {
            $updateData['texture_id'] = $request->input('texture_id');
        }
        
        if ($request->has('manufacturer_id')) {
            $updateData['manufacturer_id'] = $request->input('manufacturer_id');
        }
        
        if ($request->has('color_id')) {
            $updateData['color_id'] = $request->input('color_id');
        }
        
        if ($request->has('width')) {
            $updateData['width_final'] = $request->input('width');
            
            // Пытаемся найти материал по параметрам
            if ($request->has('texture_id') && $request->has('manufacturer_id') && $request->has('color_id')) {
                $material = \App\Models\Material::where('texture_id', $request->input('texture_id'))
                    ->where('manufacturer_id', $request->input('manufacturer_id'))
                    ->where('color_id', $request->input('color_id'))
                    ->where('width', $request->input('width'))
                    ->where(function($q) use ($sketch) {
                        $q->where('user_id', $sketch->user_id)
                          ->orWhereNull('user_id');
                    })
                    ->first();
                
                if ($material) {
                    $updateData['material_id'] = $material->id;
                }
            }
        }

        // Параметры из drawing_data (если переданы)
        if ($request->has('drawing_data') && is_array($request->input('drawing_data'))) {
            $drawingData = $request->input('drawing_data');
            
            // Сохраняем drawing_data как есть
            $updateData['drawing_data'] = $drawingData;
            
            // Вычисляем площадь всех полотен
            $sqPolotna = 0;
            if (isset($drawingData['polotna']) && is_array($drawingData['polotna'])) {
                foreach ($drawingData['polotna'] as $polotno) {
                    $sqPolotna += $this->calculateArea($polotno);
                }
            }
            if ($sqPolotna > 0) {
                $updateData['sq_polotna'] = round($sqPolotna, 2);
                
                // Вычисляем площадь обрезков (если есть информация об обрезках)
                if (isset($drawingData['cuts']) || isset($drawingData['cuts_data'])) {
                    $cutsData = $drawingData['cuts'] ?? $drawingData['cuts_data'] ?? [];
                    $squareObrezkov = 0;
                    if (is_array($cutsData)) {
                        foreach ($cutsData as $cut) {
                            $squareObrezkov += $this->calculateArea($cut);
                        }
                    }
                    if ($squareObrezkov > 0) {
                        $updateData['square_obrezkov'] = round($squareObrezkov, 2);
                    }
                }
            }
            
            // Вычисляем криволинейную длину
            $curvilinearLength = 0;
            if (isset($drawingData['curvilinear']) && is_array($drawingData['curvilinear'])) {
                foreach ($drawingData['curvilinear'] as $curvilinear) {
                    $curvilinearLength += $this->calculateLength($curvilinear);
                }
            }
            if ($curvilinearLength > 0) {
                $updateData['curvilinear_length'] = round($curvilinearLength, 2);
            }
            
            // Вычисляем длину периметров внутренних вырезов
            $innerCutoutLength = 0;
            if (isset($drawingData['innerCutouts']) && is_array($drawingData['innerCutouts'])) {
                foreach ($drawingData['innerCutouts'] as $cutout) {
                    $innerCutoutLength += $this->calculatePerimeter($cutout);
                }
            }
            if ($innerCutoutLength > 0) {
                $updateData['inner_cutout_length'] = round($innerCutoutLength, 2);
            }
            
            // Вычисляем параметры швов
            $seamLength = 0;
            if (isset($drawingData['seams']) && is_array($drawingData['seams'])) {
                foreach ($drawingData['seams'] as $seam) {
                    $seamLength += $this->calculateLength($seam);
                }
            }
            if ($seamLength > 0) {
                $updateData['seam'] = true;
                $updateData['seam_length'] = round($seamLength, 2);
                $pUsadkiFinal = $request->input('p_usadki_final', 1.0);
                $updateData['seam_length_shrunk'] = round($seamLength * $pUsadkiFinal, 2);
            }
            
            // Сохраняем polotna_data, если есть
            if (isset($drawingData['polotna'])) {
                $updateData['polotna_data'] = $drawingData['polotna'];
            }
            
            // Сохраняем cuts_json, если есть
            if (isset($drawingData['cuts']) || isset($drawingData['cuts_data'])) {
                $updateData['cuts_json'] = $drawingData['cuts'] ?? $drawingData['cuts_data'] ?? null;
            }
            
            // Вычисляем длины линий (массив длин всех линий)
            $linesLength = [];
            if (isset($drawingData['walls']) && is_array($drawingData['walls'])) {
                foreach ($drawingData['walls'] as $wall) {
                    $linesLength[] = $this->calculateLength($wall);
                }
            }
            if (!empty($linesLength)) {
                $updateData['lines_length'] = $linesLength;
            }
            
            // Вычисляем количество углов из вершин, если не передано n9
            if (!isset($updateData['angles_count']) && isset($drawingData['vertices']) && is_array($drawingData['vertices'])) {
                $updateData['angles_count'] = count($drawingData['vertices']);
            }
            
            // Создаем optimized_data для быстрого доступа
            $optimizedData = [
                'room_area' => $updateData['room_area'] ?? $sketch->room_area ?? 0,
                'perimeter' => $updateData['perimeter'] ?? $sketch->perimeter ?? 0,
                'sq_polotna' => $updateData['sq_polotna'] ?? $sketch->sq_polotna ?? 0,
                'square_obrezkov' => $updateData['square_obrezkov'] ?? $sketch->square_obrezkov ?? 0,
                'seam_length' => $updateData['seam_length'] ?? $sketch->seam_length ?? 0,
                'angles_count' => $updateData['angles_count'] ?? $sketch->angles_count ?? 0,
            ];
            $updateData['optimized_data'] = $optimizedData;
        }
        
        // Если p_usadki_final не был установлен, используем значение из материала или по умолчанию
        if (!isset($updateData['p_usadki_final'])) {
            if ($request->has('p_usadki_final')) {
                $updateData['p_usadki_final'] = (float) $request->input('p_usadki_final');
            } elseif (isset($updateData['material_id'])) {
                $material = \App\Models\Material::find($updateData['material_id']);
                if ($material && isset($material->p_usadki_final)) {
                    $updateData['p_usadki_final'] = $material->p_usadki_final;
                }
            }
            if (!isset($updateData['p_usadki_final'])) {
                $updateData['p_usadki_final'] = 1.0;
            }
        }
        
        // Сохраняем angle_final, если передан
        if ($request->has('angle_final')) {
            $updateData['angle_final'] = (float) $request->input('angle_final');
        }
        
        // Если передан optimized_drawing_data, используем его для заполнения данных
        if ($request->has('optimized_drawing_data') && is_array($request->input('optimized_drawing_data'))) {
            $optimizedData = $request->input('optimized_drawing_data');
            
            // Извлекаем данные из optimized_drawing_data
            if (isset($optimizedData['room_parameters'])) {
                $roomParams = $optimizedData['room_parameters'];
                if (isset($roomParams['room_area'])) {
                    $updateData['room_area'] = (float) $roomParams['room_area'];
                }
                if (isset($roomParams['perimeter'])) {
                    $updateData['perimeter'] = (float) $roomParams['perimeter'];
                }
                if (isset($roomParams['perimeter_shrink'])) {
                    $updateData['perimeter_shrink'] = (float) $roomParams['perimeter_shrink'];
                }
                if (isset($roomParams['angles_count'])) {
                    $updateData['angles_count'] = (int) $roomParams['angles_count'];
                }
            }
            
            if (isset($optimizedData['material_and_canvas'])) {
                $materialData = $optimizedData['material_and_canvas'];
                if (isset($materialData['sq_polotna'])) {
                    $updateData['sq_polotna'] = (float) $materialData['sq_polotna'];
                }
                if (isset($materialData['width_final'])) {
                    $updateData['width_final'] = (int) $materialData['width_final'];
                }
                if (isset($materialData['square_obrezkov'])) {
                    $updateData['square_obrezkov'] = (float) $materialData['square_obrezkov'];
                }
                if (isset($materialData['p_usadki_final'])) {
                    // p_usadki_final уже является коэффициентом (0.911 = 91.1%)
                    $updateData['p_usadki_final'] = (float) $materialData['p_usadki_final'];
                }
                if (isset($materialData['angle_final'])) {
                    $updateData['angle_final'] = (float) $materialData['angle_final'];
                }
                if (isset($materialData['texture'])) {
                    $updateData['texture_id'] = (int) $materialData['texture'];
                }
                if (isset($materialData['color'])) {
                    $updateData['color_id'] = (int) $materialData['color'];
                }
                if (isset($materialData['manufacturer'])) {
                    $updateData['manufacturer_id'] = (int) $materialData['manufacturer'];
                }
                // Пытаемся найти материал по параметрам
                if (isset($updateData['texture_id']) && isset($updateData['manufacturer_id']) && isset($updateData['color_id']) && isset($updateData['width_final'])) {
                    $material = \App\Models\Material::where('texture_id', $updateData['texture_id'])
                        ->where('manufacturer_id', $updateData['manufacturer_id'])
                        ->where('color_id', $updateData['color_id'])
                        ->where('width', $updateData['width_final'])
                        ->where(function($q) use ($sketch) {
                            $q->where('user_id', $sketch->user_id)
                              ->orWhereNull('user_id');
                        })
                        ->first();
                    
                    if ($material) {
                        $updateData['material_id'] = $material->id;
                    }
                }
            }
            
            if (isset($optimizedData['lengths_and_sizes'])) {
                $lengthsData = $optimizedData['lengths_and_sizes'];
                if (isset($lengthsData['curvilinear_length'])) {
                    $updateData['curvilinear_length'] = (float) $lengthsData['curvilinear_length'];
                }
                if (isset($lengthsData['inner_cutout_length'])) {
                    $updateData['inner_cutout_length'] = (float) $lengthsData['inner_cutout_length'];
                }
                if (isset($lengthsData['lines_length_array']) && is_array($lengthsData['lines_length_array'])) {
                    // Массив длин линий из optimized_drawing_data
                    $updateData['lines_length'] = $lengthsData['lines_length_array'];
                } elseif (isset($lengthsData['total_lines_length']) && is_array($lengthsData['total_lines_length'])) {
                    // Альтернативное название
                    $updateData['lines_length'] = $lengthsData['total_lines_length'];
                }
            }
            
            if (isset($optimizedData['seams_data'])) {
                $seamsData = $optimizedData['seams_data'];
                if (isset($seamsData['seam_count']) && $seamsData['seam_count'] > 0) {
                    $updateData['seam'] = true;
                    if (isset($seamsData['max_seam_length'])) {
                        $updateData['seam_length'] = (float) $seamsData['max_seam_length'];
                    }
                    if (isset($seamsData['max_seam_length_shrunk'])) {
                        $updateData['seam_length_shrunk'] = (float) $seamsData['max_seam_length_shrunk'];
                    }
                } elseif (isset($seamsData['seam_flag']) && $seamsData['seam_flag']) {
                    $updateData['seam'] = true;
                    if (isset($seamsData['max_seam_length'])) {
                        $updateData['seam_length'] = (float) $seamsData['max_seam_length'];
                    }
                    if (isset($seamsData['max_seam_length_shrunk'])) {
                        $updateData['seam_length_shrunk'] = (float) $seamsData['max_seam_length_shrunk'];
                    }
                } else {
                    $updateData['seam'] = false;
                }
            }
            
            // Сохраняем полный optimized_drawing_data для справки
            $updateData['optimized_data'] = $optimizedData;
        }

        // Сохраняем все обновления
        if (!empty($updateData)) {
            $sketch->update($updateData);
        }
    }

    /**
     * Сохранить геометрические элементы чертежа
     * 
     * @param Sketch $sketch
     * @param array $drawingData
     * @return void
     */
    protected function saveSketchGeometry(Sketch $sketch, array $drawingData): void
    {
        // Удаляем старые геометрические элементы
        $sketch->walls()->delete();
        $sketch->diagonals()->delete();
        $sketch->vertices()->delete();
        $sketch->innerCutouts()->delete();
        $sketch->lighting()->delete();
        $sketch->canvas()->delete();
        $sketch->seams()->delete();

        // Сохраняем стены
        if (isset($drawingData['walls']) && is_array($drawingData['walls'])) {
            foreach ($drawingData['walls'] as $index => $wall) {
                SketchWall::create([
                    'sketch_id' => $sketch->id,
                    'geometry_data' => is_array($wall) ? $wall : (is_string($wall) ? json_decode($wall, true) : []),
                    'length' => $this->calculateLength($wall),
                    'order' => $index,
                    'name' => $wall['name'] ?? "Стена " . ($index + 1),
                ]);
            }
        }

        // Сохраняем диагонали
        if (isset($drawingData['diags']) && is_array($drawingData['diags'])) {
            foreach ($drawingData['diags'] as $index => $diag) {
                SketchDiagonal::create([
                    'sketch_id' => $sketch->id,
                    'geometry_data' => is_array($diag) ? $diag : (is_string($diag) ? json_decode($diag, true) : []),
                    'length' => $this->calculateLength($diag),
                    'order' => $index,
                    'fixed' => $diag['fixed'] ?? false,
                ]);
            }
        }

        // Сохраняем вершины
        if (isset($drawingData['vertices']) && is_array($drawingData['vertices'])) {
            foreach ($drawingData['vertices'] as $index => $vertex) {
                SketchVertex::create([
                    'sketch_id' => $sketch->id,
                    'geometry_data' => is_array($vertex) ? $vertex : (is_string($vertex) ? json_decode($vertex, true) : []),
                    'order' => $index,
                    'name' => $vertex['name'] ?? "Вершина " . ($index + 1),
                ]);
            }
        }

        // Сохраняем внутренние вырезы
        if (isset($drawingData['innerCutouts']) && is_array($drawingData['innerCutouts'])) {
            foreach ($drawingData['innerCutouts'] as $index => $cutout) {
                $geometryData = is_array($cutout) ? $cutout : (is_string($cutout) ? json_decode($cutout, true) : []);
                $type = $this->detectCutoutType($geometryData);
                
                SketchInnerCutout::create([
                    'sketch_id' => $sketch->id,
                    'geometry_data' => $geometryData,
                    'type' => $type,
                    'length' => $this->calculatePerimeter($geometryData),
                    'area' => $this->calculateArea($geometryData),
                    'order' => $index,
                ]);
            }
        }

        // Сохраняем освещение
        if (isset($drawingData['lights']) && is_array($drawingData['lights'])) {
            foreach ($drawingData['lights'] as $index => $light) {
                $geometryData = is_array($light) ? $light : (is_string($light) ? json_decode($light, true) : []);
                $type = $this->detectLightingType($geometryData);
                
                SketchLighting::create([
                    'sketch_id' => $sketch->id,
                    'geometry_data' => $geometryData,
                    'type' => $type,
                    'order' => $index,
                    'notes' => $light['notes'] ?? null,
                ]);
            }
        }

        // Сохраняем полотна
        if (isset($drawingData['polotna']) && is_array($drawingData['polotna'])) {
            foreach ($drawingData['polotna'] as $index => $canvas) {
                $geometryData = is_array($canvas) ? $canvas : (is_string($canvas) ? json_decode($canvas, true) : []);
                
                SketchCanvas::create([
                    'sketch_id' => $sketch->id,
                    'geometry_data' => $geometryData,
                    'cuts_data' => $canvas['cuts'] ?? $canvas['cuts_data'] ?? null,
                    'coordinates' => $canvas['coordinates'] ?? null,
                    'area' => $this->calculateArea($geometryData),
                    'length' => $this->calculateLength($geometryData),
                    'order' => $index,
                ]);
            }
        }

        // Сохраняем швы
        if (isset($drawingData['seams']) && is_array($drawingData['seams'])) {
            $pUsadkiFinal = $sketch->p_usadki_final ?? 1.0;
            
            foreach ($drawingData['seams'] as $index => $seam) {
                $geometryData = is_array($seam) ? $seam : (is_string($seam) ? json_decode($seam, true) : []);
                $length = $this->calculateLength($geometryData);
                
                SketchSeam::create([
                    'sketch_id' => $sketch->id,
                    'geometry_data' => $geometryData,
                    'length' => $length,
                    'length_shrunk' => $length * $pUsadkiFinal,
                    'order' => $index,
                ]);
            }
        }
    }

    /**
     * Вычислить длину из геометрических данных
     * 
     * @param array|string|object $geometryData
     * @return float
     */
    protected function calculateLength($geometryData): float
    {
        // Преобразуем объект в массив
        if (is_object($geometryData)) {
            $geometryData = json_decode(json_encode($geometryData), true);
        }
        
        if (is_string($geometryData)) {
            $geometryData = json_decode($geometryData, true);
        }
        
        if (!is_array($geometryData)) {
            return 0;
        }

        // Если есть поле length
        if (isset($geometryData['length'])) {
            return (float) $geometryData['length'];
        }

        // Если есть поле path или segments, вычисляем длину пути
        if (isset($geometryData['path']) || isset($geometryData['segments'])) {
            $points = $geometryData['path'] ?? $geometryData['segments'] ?? [];
            if (is_array($points) && count($points) >= 2) {
                $length = 0;
                for ($i = 1; $i < count($points); $i++) {
                    $prev = $points[$i - 1];
                    $curr = $points[$i];
                    $x1 = $prev['x'] ?? $prev[0] ?? 0;
                    $y1 = $prev['y'] ?? $prev[1] ?? 0;
                    $x2 = $curr['x'] ?? $curr[0] ?? 0;
                    $y2 = $curr['y'] ?? $curr[1] ?? 0;
                    $length += sqrt(pow($x2 - $x1, 2) + pow($y2 - $y1, 2));
                }
                return round($length, 2);
            }
        }

        return 0;
    }

    /**
     * Вычислить периметр из геометрических данных
     * 
     * @param array|string|object $geometryData
     * @return float
     */
    protected function calculatePerimeter($geometryData): float
    {
        return $this->calculateLength($geometryData);
    }

    /**
     * Вычислить площадь из геометрических данных
     * 
     * @param array|string|object $geometryData
     * @return float
     */
    protected function calculateArea($geometryData): float
    {
        // Преобразуем объект в массив
        if (is_object($geometryData)) {
            $geometryData = json_decode(json_encode($geometryData), true);
        }
        
        if (is_string($geometryData)) {
            $geometryData = json_decode($geometryData, true);
        }
        
        if (!is_array($geometryData)) {
            return 0;
        }

        // Если есть поле area
        if (isset($geometryData['area'])) {
            return (float) $geometryData['area'];
        }

        // Если есть поле width и height (для прямоугольников)
        if (isset($geometryData['width']) && isset($geometryData['height'])) {
            return (float) ($geometryData['width'] * $geometryData['height']);
        }

        // Если есть поле radius (для окружностей)
        if (isset($geometryData['radius'])) {
            $radius = (float) $geometryData['radius'];
            return round(M_PI * $radius * $radius, 2);
        }

        // Если есть массив точек, вычисляем площадь по формуле Гаусса (Shoelace)
        if (isset($geometryData['points']) && is_array($geometryData['points'])) {
            $points = $geometryData['points'];
            if (count($points) >= 3) {
                $area = 0;
                for ($i = 0; $i < count($points); $i++) {
                    $j = ($i + 1) % count($points);
                    $x1 = $points[$i]['x'] ?? $points[$i][0] ?? 0;
                    $y1 = $points[$i]['y'] ?? $points[$i][1] ?? 0;
                    $x2 = $points[$j]['x'] ?? $points[$j][0] ?? 0;
                    $y2 = $points[$j]['y'] ?? $points[$j][1] ?? 0;
                    $area += $x1 * $y2 - $x2 * $y1;
                }
                return round(abs($area) / 2, 2);
            }
        }

        return 0;
    }

    /**
     * Определить тип выреза из геометрических данных
     * 
     * @param array $geometryData
     * @return string
     */
    protected function detectCutoutType(array $geometryData): string
    {
        if (isset($geometryData['type'])) {
            return $geometryData['type'];
        }

        // Определяем по форме данных
        if (isset($geometryData['radius']) || isset($geometryData['center'])) {
            return 'ellipse';
        }

        if (isset($geometryData['width']) && isset($geometryData['height']) && 
            isset($geometryData['width']) == isset($geometryData['height'])) {
            return 'rhomb';
        }

        if (isset($geometryData['width']) && isset($geometryData['height'])) {
            return 'rectangle';
        }

        return 'polygon';
    }

    /**
     * Определить тип освещения из геометрических данных
     * 
     * @param array $geometryData
     * @return string
     */
    protected function detectLightingType(array $geometryData): string
    {
        if (isset($geometryData['type'])) {
            return $geometryData['type'];
        }

        // Определяем по форме данных
        if (isset($geometryData['radius']) || isset($geometryData['center'])) {
            return 'light'; // Точечный светильник
        }

        return 'chandelier'; // Люстра
    }
}

