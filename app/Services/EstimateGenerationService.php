<?php

namespace App\Services;

use App\Models\Estimate;
use App\Models\EstimateItem;
use App\Models\Material;
use App\Models\Sketch;
use App\Models\TypeOfWork;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class EstimateGenerationService
{
    /**
     * Генерация сметы из чертежа
     *
     * @param Sketch $sketch
     * @param array $options Дополнительные опции (например, какие работы добавить)
     * @return Estimate
     */
    public function generateFromSketch(Sketch $sketch, array $options = []): Estimate
    {
        DB::beginTransaction();
        
        try {
            $userId = $sketch->user_id;
            
            // Создаем смету
            $estimate = Estimate::create([
                'sketch_id' => $sketch->id,
                'user_id' => $userId,
                'client_id' => $sketch->client_id,
                'status' => 'draft',
                'date' => now(),
            ]);
            
            $order = 1;
            
            // Добавляем материалы из чертежа
            $this->addMaterialsFromSketch($estimate, $sketch, $userId, $order);
            
            // Добавляем работы из чертежа (если есть в optimized_data)
            if (!isset($options['skip_works']) || !$options['skip_works']) {
                $this->addWorksFromSketch($estimate, $sketch, $userId, $order);
            }
            
            // Пересчитываем итоги
            $estimate->calculateTotals();
            
            DB::commit();
            
            return $estimate->fresh(['items.typeOfWork', 'items.material', 'items.kind', 'items.unit']);
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error generating estimate from sketch', [
                'sketch_id' => $sketch->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }
    
    /**
     * Добавить материалы из чертежа в смету
     *
     * @param Estimate $estimate
     * @param Sketch $sketch
     * @param int $userId
     * @param int &$order
     * @return void
     */
    private function addMaterialsFromSketch(Estimate $estimate, Sketch $sketch, int $userId, int &$order): void
    {
        // Получаем материал с приоритетом личных цен
        $material = null;
        
        if ($sketch->material_id) {
            $material = Material::forUser($userId)
                ->where('id', $sketch->material_id)
                ->first();
        } elseif ($sketch->texture_id && $sketch->manufacturer_id && $sketch->color_id && $sketch->width_final) {
            $material = Material::getForUser(
                $sketch->texture_id,
                $sketch->manufacturer_id,
                $sketch->color_id,
                $sketch->width_final,
                $userId
            );
        }
        
        if ($material) {
            // Добавляем основной материал (площадь полотна)
            if ($sketch->sq_polotna > 0) {
                EstimateItem::create([
                    'estimate_id' => $estimate->id,
                    'material_id' => $material->id,
                    'kind_id' => 1, // Материалы
                    'unit_id' => 1, // м² (предполагаем, что unit_id=1 это м²)
                    'name' => $material->name ?? 'Материал для полотна',
                    'quantity' => $sketch->sq_polotna,
                    'price_client' => $material->price,
                    'price_dealer' => $material->price_dealer,
                    'price_montage' => $material->price_montage,
                    'order' => $order++,
                ]);
            }
        }
        
        // Добавляем материалы из optimized_data если есть
        if ($sketch->optimized_data && isset($sketch->optimized_data['goods_and_jobs']['goods'])) {
            foreach ($sketch->optimized_data['goods_and_jobs']['goods'] as $good) {
                $goodMaterial = null;
                
                if (isset($good['material_id'])) {
                    $goodMaterial = Material::forUser($userId)
                        ->where('id', $good['material_id'])
                        ->first();
                } elseif (isset($good['texture_id']) && isset($good['manufacturer_id']) && isset($good['color_id']) && isset($good['width'])) {
                    $goodMaterial = Material::getForUser(
                        $good['texture_id'],
                        $good['manufacturer_id'],
                        $good['color_id'],
                        $good['width'],
                        $userId
                    );
                }
                
                if ($goodMaterial && isset($good['count']) && $good['count'] > 0) {
                    EstimateItem::create([
                        'estimate_id' => $estimate->id,
                        'material_id' => $goodMaterial->id,
                        'kind_id' => 1, // Материалы
                        'unit_id' => $good['unit_id'] ?? 1,
                        'name' => $good['name'] ?? $goodMaterial->name ?? 'Материал',
                        'quantity' => $good['count'],
                        'price_client' => $goodMaterial->price,
                        'price_dealer' => $goodMaterial->price_dealer,
                        'price_montage' => $goodMaterial->price_montage,
                        'order' => $order++,
                    ]);
                }
            }
        }
    }
    
    /**
     * Добавить работы из чертежа в смету
     *
     * @param Estimate $estimate
     * @param Sketch $sketch
     * @param int $userId
     * @param int &$order
     * @return void
     */
    private function addWorksFromSketch(Estimate $estimate, Sketch $sketch, int $userId, int &$order): void
    {
        // Добавляем работы из optimized_data если есть
        if ($sketch->optimized_data && isset($sketch->optimized_data['goods_and_jobs']['jobs'])) {
            foreach ($sketch->optimized_data['goods_and_jobs']['jobs'] as $job) {
                if (!isset($job['id']) || !isset($job['count']) || $job['count'] <= 0) {
                    continue;
                }
                
                $typeOfWork = TypeOfWork::forUser($userId)
                    ->where('id', $job['id'])
                    ->where('active', true)
                    ->first();
                
                if ($typeOfWork) {
                    EstimateItem::create([
                        'estimate_id' => $estimate->id,
                        'type_of_work_id' => $typeOfWork->id,
                        'kind_id' => $typeOfWork->kind_id,
                        'unit_id' => $typeOfWork->unit_id,
                        'name' => $typeOfWork->name,
                        'quantity' => $job['count'],
                        'price_client' => $typeOfWork->price,
                        'price_dealer' => $typeOfWork->price_dealer,
                        'price_montage' => $typeOfWork->price_montage,
                        'order' => $order++,
                    ]);
                }
            }
        }
    }
}

