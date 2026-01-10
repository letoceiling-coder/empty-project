# ДЕТАЛЬНАЯ СТРУКТУРА МИГРАЦИЙ

## 1. СПРАВОЧНИКИ (Reference Tables)

### 1.1. Таблица `units` - Единицы измерения
```php
Schema::create('units', function (Blueprint $table) {
    $table->id();
    $table->string('name'); // м², м, шт, кг, и т.д.
    $table->string('short_name', 10)->nullable(); // краткое обозначение
    $table->timestamps();
    $table->softDeletes();
});
```

### 1.2. Таблица `kinds` - Виды (категории работ/материалов)
```php
Schema::create('kinds', function (Blueprint $table) {
    $table->id();
    $table->string('name'); // Работы, Материалы, Работы производства
    $table->integer('meaning')->default(0); // 0, 1, 2
    $table->timestamps();
});
```

### 1.3. Таблица `groups` - Группы работ/материалов
```php
Schema::create('groups', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->nullable()->constrained()->onDelete('cascade'); // NULL = общий, NOT NULL = личный
    $table->string('name');
    $table->integer('order')->default(0); // порядок отображения
    $table->timestamps();
    $table->softDeletes();
    
    $table->index(['user_id', 'name']); // Для поиска своих + общих
});
```

### 1.4. Таблица `textures` - Текстуры
```php
Schema::create('textures', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->nullable()->constrained()->onDelete('cascade'); // NULL = общий, NOT NULL = личный
    $table->string('title');
    $table->string('slug')->nullable(); // Уникальность по user_id + slug
    $table->text('description')->nullable();
    $table->integer('order')->default(0);
    $table->boolean('active')->default(true);
    $table->timestamps();
    $table->softDeletes();
    
    $table->index(['user_id', 'active']); // Для поиска своих + общих
    $table->unique(['user_id', 'slug']); // Уникальность в рамках пользователя (NULL считается отдельно)
});
```

### 1.5. Таблица `manufacturers` - Производители
```php
Schema::create('manufacturers', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->nullable()->constrained()->onDelete('cascade'); // NULL = общий, NOT NULL = личный
    $table->string('name');
    $table->string('slug')->nullable(); // Уникальность по user_id + slug
    $table->text('description')->nullable();
    $table->string('logo')->nullable();
    $table->boolean('active')->default(true);
    $table->timestamps();
    $table->softDeletes();
    
    $table->index(['user_id', 'active']); // Для поиска своих + общих
    $table->unique(['user_id', 'slug']); // Уникальность в рамках пользователя
});
```

### 1.6. Таблица `colors` - Цвета
```php
Schema::create('colors', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->nullable()->constrained()->onDelete('cascade'); // NULL = общий, NOT NULL = личный
    $table->string('name')->nullable();
    $table->string('hex', 7); // HEX код цвета (#FFFFFF)
    $table->string('rgb')->nullable(); // RGB значение
    $table->integer('order')->default(0);
    $table->boolean('active')->default(true);
    $table->timestamps();
    
    $table->index(['user_id', 'active']); // Для поиска своих + общих
    // Уникальность HEX в рамках пользователя (общие цвета доступны всем)
    $table->unique(['user_id', 'hex'], 'unique_color_hex_per_user');
});
```

### 1.7. Таблица `manufacturer_texture` - Связь производителей и текстур (many-to-many)
```php
Schema::create('manufacturer_texture', function (Blueprint $table) {
    $table->id();
    $table->foreignId('manufacturer_id')->constrained()->onDelete('cascade');
    $table->foreignId('texture_id')->constrained()->onDelete('cascade');
    $table->timestamps();
    
    $table->unique(['manufacturer_id', 'texture_id']);
});
```

### 1.8. Таблица `materials` - Материалы (комбинация текстура+производитель+цвет+ширина)
```php
Schema::create('materials', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->nullable()->constrained()->onDelete('cascade'); // NULL = общий, NOT NULL = личный (свои цены)
    $table->foreignId('texture_id')->constrained()->onDelete('cascade');
    $table->foreignId('manufacturer_id')->constrained()->onDelete('cascade');
    $table->foreignId('color_id')->constrained()->onDelete('cascade');
    $table->integer('width'); // Ширина в см
    $table->string('name')->nullable(); // Название материала
    $table->decimal('price', 10, 2)->default(0); // Цена для клиента (для этого пользователя)
    $table->decimal('price_dealer', 10, 2)->nullable(); // Цена для дилера (для этого пользователя)
    $table->decimal('price_montage', 10, 2)->nullable(); // Цена для монтажника (для этого пользователя)
    $table->boolean('active')->default(true);
    $table->timestamps();
    $table->softDeletes();
    
    // Индекс для поиска материалов пользователя (свои + общие где user_id = NULL)
    $table->index(['user_id', 'texture_id', 'manufacturer_id', 'color_id', 'width', 'active']);
    // Уникальность комбинации в рамках пользователя
    $table->unique(['user_id', 'texture_id', 'manufacturer_id', 'color_id', 'width'], 'unique_material_per_user');
});
```

### 1.9. Таблица `types_of_work` - Типы работ
```php
Schema::create('types_of_work', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->nullable()->constrained()->onDelete('cascade'); // NULL = общий, NOT NULL = личный (свои работы и цены)
    $table->string('name');
    $table->foreignId('group_id')->nullable()->constrained()->onDelete('set null');
    $table->foreignId('kind_id')->constrained()->onDelete('restrict');
    $table->foreignId('unit_id')->constrained()->onDelete('restrict');
    $table->decimal('price', 10, 2)->default(0); // Цена для клиента (для этого пользователя)
    $table->decimal('price_dealer', 10, 2)->nullable(); // Цена для дилера (для этого пользователя)
    $table->decimal('price_montage', 10, 2)->nullable(); // Цена для монтажника (для этого пользователя)
    $table->text('description')->nullable();
    $table->integer('order')->default(0);
    $table->boolean('active')->default(true);
    $table->timestamps();
    $table->softDeletes();
    
    // Индекс для поиска работ пользователя (свои + общие)
    $table->index(['user_id', 'kind_id', 'group_id', 'active']);
    // Уникальность названия в рамках пользователя и группы
    $table->unique(['user_id', 'group_id', 'name'], 'unique_work_name_per_user');
});
```

## 2. КЛИЕНТЫ И АДРЕСА

### 2.1. Таблица `clients` - Клиенты
```php
Schema::create('clients', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->onDelete('cascade');
    $table->string('name');
    $table->string('phone')->nullable();
    $table->string('email')->nullable();
    $table->text('notes')->nullable();
    $table->timestamps();
    $table->softDeletes();
    
    $table->index('user_id');
    $table->index('name');
});
```

### 2.2. Таблица `client_addresses` - Адреса клиентов
```php
Schema::create('client_addresses', function (Blueprint $table) {
    $table->id();
    $table->foreignId('client_id')->constrained()->onDelete('cascade');
    $table->foreignId('user_id')->constrained()->onDelete('cascade');
    $table->string('address');
    $table->string('city')->nullable();
    $table->string('postal_code')->nullable();
    $table->decimal('latitude', 10, 8)->nullable();
    $table->decimal('longitude', 11, 8)->nullable();
    $table->text('notes')->nullable();
    $table->boolean('is_default')->default(false);
    $table->timestamps();
    $table->softDeletes();
    
    $table->index(['client_id', 'user_id']);
});
```

### 2.3. Таблица `rooms` - Помещения
```php
Schema::create('rooms', function (Blueprint $table) {
    $table->id();
    $table->foreignId('client_address_id')->constrained()->onDelete('cascade');
    $table->foreignId('user_id')->constrained()->onDelete('cascade');
    $table->string('name'); // Кухня, Спальня, Гостиная, и т.д.
    $table->text('description')->nullable();
    $table->timestamps();
    $table->softDeletes();
    
    $table->index(['client_address_id', 'user_id']);
});
```

## 3. ЧЕРТЕЖИ (SKETCHES)

### 3.1. Таблица `sketches` - Основная таблица чертежей
```php
Schema::create('sketches', function (Blueprint $table) {
    $table->id();
    
    // Связи
    $table->foreignId('user_id')->constrained()->onDelete('cascade');
    $table->foreignId('client_id')->constrained()->onDelete('cascade');
    $table->foreignId('client_address_id')->nullable()->constrained()->onDelete('set null');
    $table->foreignId('room_id')->nullable()->constrained()->onDelete('set null');
    
    // Материалы
    $table->foreignId('texture_id')->nullable()->constrained()->onDelete('set null');
    $table->foreignId('manufacturer_id')->nullable()->constrained()->onDelete('set null');
    $table->foreignId('color_id')->nullable()->constrained()->onDelete('set null');
    $table->foreignId('material_id')->nullable()->constrained()->onDelete('set null');
    
    // Основная информация
    $table->string('title')->nullable();
    $table->string('calc_id')->nullable(); // Внешний ID расчета
    $table->enum('status', ['draft', 'completed', 'archived'])->default('draft');
    
    // Параметры комнаты
    $table->decimal('room_area', 10, 2)->default(0); // Площадь комнаты (м²)
    $table->decimal('perimeter', 10, 2)->default(0); // Периметр комнаты (м)
    $table->decimal('perimeter_shrink', 10, 2)->default(0); // Периметр с учетом усадки (м)
    $table->integer('angles_count')->default(0); // Количество углов
    
    // Параметры материала
    $table->integer('width_final')->nullable(); // Финальная ширина материала (см)
    
    // Параметры полотна
    $table->decimal('sq_polotna', 10, 2)->default(0); // Площадь полотна (м²)
    $table->decimal('square_obrezkov', 10, 2)->default(0); // Площадь обрезков (м²)
    $table->decimal('p_usadki_final', 5, 3)->default(1); // Процент усадки (коэффициент)
    $table->decimal('angle_final', 5, 2)->default(0); // Финальный угол поворота (градусы)
    
    // Дополнительные параметры
    $table->decimal('curvilinear_length', 10, 2)->default(0); // Длина криволинейных участков (м)
    $table->decimal('inner_cutout_length', 10, 2)->default(0); // Длина внутренних вырезов (м)
    $table->boolean('seam')->default(false); // Флаг наличия шва
    $table->decimal('seam_length', 10, 2)->nullable(); // Длина шва (м)
    $table->decimal('seam_length_shrunk', 10, 2)->nullable(); // Длина шва с учетом усадки (м)
    
    // Геометрические данные (JSON)
    $table->json('drawing_data')->nullable(); // Основные данные чертежа (walls, diags, vertices, etc.)
    $table->json('polotna_data')->nullable(); // Данные о полотнах
    $table->json('cuts_json')->nullable(); // Данные о разрезах
    $table->json('lines_length')->nullable(); // Массив длин линий
    $table->json('optimized_data')->nullable(); // Оптимизированные данные для расчетов
    
    // Метаданные
    $table->text('notes')->nullable();
    $table->timestamps();
    $table->softDeletes();
    
    // Индексы
    $table->index(['user_id', 'client_id']);
    $table->index(['status', 'created_at']);
    $table->index('room_id');
});
```

### 3.2. Таблица `sketch_walls` - Стены чертежа (детализация)
```php
Schema::create('sketch_walls', function (Blueprint $table) {
    $table->id();
    $table->foreignId('sketch_id')->constrained()->onDelete('cascade');
    $table->json('geometry_data'); // JSON с координатами из paper.js exportJSON
    $table->decimal('length', 10, 2)->default(0); // Длина стены (м)
    $table->integer('order')->default(0); // Порядок в чертеже
    $table->string('name')->nullable(); // Название стены (AB, BC, и т.д.)
    $table->timestamps();
    
    $table->index(['sketch_id', 'order']);
});
```

### 3.3. Таблица `sketch_diagonals` - Диагонали чертежа
```php
Schema::create('sketch_diagonals', function (Blueprint $table) {
    $table->id();
    $table->foreignId('sketch_id')->constrained()->onDelete('cascade');
    $table->json('geometry_data');
    $table->decimal('length', 10, 2)->default(0);
    $table->integer('order')->default(0);
    $table->boolean('fixed')->default(false); // Зафиксирована ли диагональ
    $table->timestamps();
    
    $table->index(['sketch_id', 'order']);
});
```

### 3.4. Таблица `sketch_vertices` - Вершины чертежа
```php
Schema::create('sketch_vertices', function (Blueprint $table) {
    $table->id();
    $table->foreignId('sketch_id')->constrained()->onDelete('cascade');
    $table->json('geometry_data');
    $table->integer('order')->default(0);
    $table->string('name')->nullable(); // Название вершины (A, B, C, и т.д.)
    $table->timestamps();
    
    $table->index(['sketch_id', 'order']);
});
```

### 3.5. Таблица `sketch_inner_cutouts` - Внутренние вырезы
```php
Schema::create('sketch_inner_cutouts', function (Blueprint $table) {
    $table->id();
    $table->foreignId('sketch_id')->constrained()->onDelete('cascade');
    $table->json('geometry_data');
    $table->enum('type', ['ellipse', 'rectangle', 'rhomb'])->nullable();
    $table->decimal('length', 10, 2)->default(0); // Длина периметра выреза (м)
    $table->decimal('area', 10, 2)->default(0); // Площадь выреза (м²)
    $table->integer('order')->default(0);
    $table->timestamps();
    
    $table->index(['sketch_id', 'order']);
});
```

### 3.6. Таблица `sketch_lighting` - Элементы освещения
```php
Schema::create('sketch_lighting', function (Blueprint $table) {
    $table->id();
    $table->foreignId('sketch_id')->constrained()->onDelete('cascade');
    $table->json('geometry_data');
    $table->enum('type', ['light', 'chandelier'])->default('light');
    $table->integer('order')->default(0);
    $table->text('notes')->nullable();
    $table->timestamps();
    
    $table->index(['sketch_id', 'order']);
});
```

### 3.7. Таблица `sketch_canvas` - Полотна чертежа
```php
Schema::create('sketch_canvas', function (Blueprint $table) {
    $table->id();
    $table->foreignId('sketch_id')->constrained()->onDelete('cascade');
    $table->json('geometry_data');
    $table->json('cuts_data')->nullable(); // Данные о разрезах полотна
    $table->json('coordinates')->nullable(); // Координаты полотна
    $table->decimal('area', 10, 2)->default(0); // Площадь полотна (м²)
    $table->decimal('length', 10, 2)->default(0); // Длина полотна (м)
    $table->integer('order')->default(0);
    $table->timestamps();
    
    $table->index(['sketch_id', 'order']);
});
```

### 3.8. Таблица `sketch_seams` - Швы между полотнами
```php
Schema::create('sketch_seams', function (Blueprint $table) {
    $table->id();
    $table->foreignId('sketch_id')->constrained()->onDelete('cascade');
    $table->json('geometry_data');
    $table->decimal('length', 10, 2)->default(0); // Длина шва (м)
    $table->decimal('length_shrunk', 10, 2)->nullable(); // Длина шва с учетом усадки (м)
    $table->integer('order')->default(0);
    $table->timestamps();
    
    $table->index(['sketch_id', 'order']);
});
```

## 4. ИЗОБРАЖЕНИЯ

### 4.1. Модификация таблицы `media` - Добавить связь с чертежами
```php
Schema::table('media', function (Blueprint $table) {
    $table->foreignId('sketch_id')->nullable()->after('folder_id')->constrained()->onDelete('cascade');
    $table->string('image_type', 20)->nullable()->after('type'); // calc, cut, png, svg, preview
    $table->index('sketch_id');
});
```

### 4.2. Альтернативный вариант - Таблица `sketch_images`
```php
Schema::create('sketch_images', function (Blueprint $table) {
    $table->id();
    $table->foreignId('sketch_id')->constrained()->onDelete('cascade');
    $table->foreignId('media_id')->constrained()->onDelete('cascade');
    $table->enum('type', ['calc', 'cut', 'png', 'svg', 'preview'])->default('png');
    $table->integer('order')->default(0);
    $table->timestamps();
    
    $table->index(['sketch_id', 'type']);
    $table->unique(['sketch_id', 'media_id', 'type']);
});
```

## 5. СМЕТЫ (ESTIMATES)

### 5.1. Таблица `estimates` - Сметы
```php
Schema::create('estimates', function (Blueprint $table) {
    $table->id();
    $table->foreignId('sketch_id')->nullable()->constrained()->onDelete('set null');
    $table->foreignId('user_id')->constrained()->onDelete('cascade');
    $table->foreignId('client_id')->constrained()->onDelete('cascade');
    $table->string('title')->nullable();
    $table->text('description')->nullable();
    
    // Итоговые суммы
    $table->decimal('total_client', 12, 2)->default(0); // Итого для клиента
    $table->decimal('total_dealer', 12, 2)->nullable(); // Итого для дилера
    $table->decimal('total_montage', 12, 2)->nullable(); // Итого для монтажника
    
    $table->enum('status', ['draft', 'approved', 'sent', 'paid', 'cancelled'])->default('draft');
    $table->date('date')->nullable(); // Дата сметы
    $table->date('valid_until')->nullable(); // Смета действительна до
    $table->text('notes')->nullable();
    
    $table->timestamps();
    $table->softDeletes();
    
    $table->index(['user_id', 'client_id']);
    $table->index(['status', 'created_at']);
    $table->index('sketch_id');
});
```

### 5.2. Таблица `estimate_items` - Позиции сметы
```php
Schema::create('estimate_items', function (Blueprint $table) {
    $table->id();
    $table->foreignId('estimate_id')->constrained()->onDelete('cascade');
    $table->foreignId('type_of_work_id')->nullable()->constrained()->onDelete('set null');
    $table->foreignId('material_id')->nullable()->constrained()->onDelete('set null');
    $table->foreignId('kind_id')->constrained()->onDelete('restrict');
    $table->foreignId('unit_id')->constrained()->onDelete('restrict');
    
    // Данные позиции
    $table->string('name'); // Наименование
    $table->decimal('quantity', 10, 3)->default(0); // Количество
    $table->decimal('price_client', 10, 2)->default(0); // Цена для клиента
    $table->decimal('price_dealer', 10, 2)->nullable(); // Цена для дилера
    $table->decimal('price_montage', 10, 2)->nullable(); // Цена для монтажника
    
    // Итоги (можно вычислять или хранить)
    $table->decimal('total_client', 12, 2)->default(0); // quantity * price_client
    $table->decimal('total_dealer', 12, 2)->nullable();
    $table->decimal('total_montage', 12, 2)->nullable();
    
    $table->integer('order')->default(0); // Порядок в смете
    $table->text('notes')->nullable();
    
    $table->timestamps();
    
    $table->index(['estimate_id', 'order']);
    $table->index('kind_id');
});
```

## ПОРЯДОК ВЫПОЛНЕНИЯ МИГРАЦИЙ

1. **Базовые справочники (независимые):**
   - `2025_01_XX_000001_create_units_table.php`
   - `2025_01_XX_000002_create_kinds_table.php`
   - `2025_01_XX_000003_create_groups_table.php`
   - `2025_01_XX_000004_create_textures_table.php`
   - `2025_01_XX_000005_create_manufacturers_table.php`
   - `2025_01_XX_000006_create_colors_table.php`

2. **Зависимые справочники:**
   - `2025_01_XX_000007_create_manufacturer_texture_table.php`
   - `2025_01_XX_000008_create_materials_table.php`
   - `2025_01_XX_000009_create_types_of_work_table.php`

3. **Клиенты:**
   - `2025_01_XX_000010_create_clients_table.php`
   - `2025_01_XX_000011_create_client_addresses_table.php`
   - `2025_01_XX_000012_create_rooms_table.php`

4. **Чертежи:**
   - `2025_01_XX_000013_create_sketches_table.php`
   - `2025_01_XX_000014_create_sketch_walls_table.php`
   - `2025_01_XX_000015_create_sketch_diagonals_table.php`
   - `2025_01_XX_000016_create_sketch_vertices_table.php`
   - `2025_01_XX_000017_create_sketch_inner_cutouts_table.php`
   - `2025_01_XX_000018_create_sketch_lighting_table.php`
   - `2025_01_XX_000019_create_sketch_canvas_table.php`
   - `2025_01_XX_000020_create_sketch_seams_table.php`

5. **Изображения:**
   - `2025_01_XX_000021_add_sketch_fields_to_media_table.php`
   - ИЛИ `2025_01_XX_000021_create_sketch_images_table.php`

6. **Сметы:**
   - `2025_01_XX_000022_create_estimates_table.php`
   - `2025_01_XX_000023_create_estimate_items_table.php`

## ИНДЕКСЫ И ОПТИМИЗАЦИЯ

### Важные индексы для производительности:

1. **Составные индексы для частых запросов:**
   - `sketches`: `['user_id', 'client_id', 'status']`
   - `estimates`: `['user_id', 'client_id', 'status']`
   - `materials`: `['texture_id', 'manufacturer_id', 'color_id', 'width']`

2. **Индексы для поиска:**
   - `clients.name`
   - `sketches.calc_id`
   - `estimates.date`

3. **JSON индексы (MySQL 5.7+/PostgreSQL):**
   - Можно добавить виртуальные колонки для часто используемых JSON полей
   - Или использовать полнотекстовый поиск по JSON

## МЯГКОЕ УДАЛЕНИЕ (Soft Deletes)

Добавить `$table->softDeletes();` для следующих таблиц:
- `units`
- `groups`
- `textures`
- `manufacturers`
- `materials`
- `types_of_work`
- `clients`
- `client_addresses`
- `rooms`
- `sketches`
- `estimates`

## 6. СИСТЕМА ДОСТУПА И ПРАВ ПОЛЬЗОВАТЕЛЕЙ

### 6.1. Принцип работы

**Общие данные (user_id = NULL):**
- Доступны всем пользователям
- Могут быть созданы только администратором или через seeders
- Пользователи не могут редактировать общие данные
- Используются как основа для всех пользователей

**Личные данные (user_id = NOT NULL):**
- Создаются конкретным пользователем
- Доступны только этому пользователю
- Пользователь может редактировать только свои данные
- Имеют приоритет над общими при отображении

### 6.2. Логика работы с материалами и работами

**Материалы (materials):**
- Пользователь видит: общие материалы (user_id = NULL) + свои материалы (user_id = текущий пользователь)
- При создании чертежа используется материал с ценами конкретного пользователя
- Если пользователь хочет свои цены на общий материал - создает копию с user_id = своему ID
- Цены хранятся прямо в записи материала, поэтому у каждого пользователя свои цены

**Типы работ (types_of_work):**
- Пользователь видит: общие работы (user_id = NULL) + свои работы (user_id = текущий пользователь)
- При формировании сметы используются работы с ценами конкретного пользователя
- Если пользователь хочет свои цены на общую работу - создает копию с user_id = своему ID

**Справочники (textures, manufacturers, colors, groups):**
- Общие справочники доступны всем
- Пользователь может создавать свои справочники
- Личные справочники используются только при создании личных материалов/работ

### 6.3. Проверка прав доступа

**При создании:**
- Пользователь может создавать записи только со своим `user_id` или `NULL` (если есть права на общие)
- Автоматически устанавливается `user_id = текущий_пользователь` при создании

**При редактировании:**
- Пользователь может редактировать только записи где `user_id = текущий_пользователь`
- Общие записи (`user_id = NULL`) редактировать нельзя

**При удалении:**
- Пользователь может удалять только свои записи (`user_id = текущий_пользователь`)
- Общие записи удалять нельзя (или только администратор)

**При просмотре:**
- Показываются общие + свои записи
- Запросы фильтруются: `WHERE (user_id = текущий_пользователь OR user_id IS NULL)`

### 6.4. Scope методы в моделях

Все модели справочников должны иметь scope методы:

```php
// Получить доступные записи для пользователя (общие + свои)
public function scopeForUser($query, $userId) {
    return $query->where(function($q) use ($userId) {
        $q->where('user_id', $userId)
          ->orWhereNull('user_id');
    });
}

// Только общие записи
public function scopeGlobal($query) {
    return $query->whereNull('user_id');
}

// Только личные записи пользователя
public function scopePersonal($query, $userId) {
    return $query->where('user_id', $userId);
}

// Проверка, может ли пользователь редактировать
public function canEdit($userId) {
    return $this->user_id === $userId || is_null($this->user_id) && $this->canEditGlobal($userId);
}
```

## ВАЖНЫЕ ЗАМЕЧАНИЯ

1. **JSON поля:**
   - Использовать `json` тип для MySQL 5.7+ / PostgreSQL
   - Для старых версий MySQL использовать `text` + валидацию JSON
   - Всегда проверять валидность JSON при сохранении

2. **Decimal точность:**
   - Цены: `decimal(10, 2)` или `decimal(12, 2)` для больших сумм
   - Площади: `decimal(10, 2)` - достаточно для м²
   - Длины: `decimal(10, 2)` - достаточно для метров
   - Проценты: `decimal(5, 3)` - для коэффициентов усадки

3. **Внешние ключи:**
   - Использовать `onDelete('cascade')` где логично (детальные таблицы)
   - Использовать `onDelete('set null')` для опциональных связей
   - Использовать `onDelete('restrict')` где нужно предотвратить удаление

4. **Уникальность:**
   - Добавить `unique()` где необходимо
   - Составные уникальные ключи для предотвращения дубликатов
   - Учитывать `user_id` в уникальных ключах (общие и личные - разные записи)

5. **NULL в уникальных ключах:**
   - В MySQL/MariaDB несколько NULL значений считаются разными в UNIQUE индексах
   - Это позволяет иметь несколько общих записей (user_id = NULL) при условии уникальности других полей
   - Для PostgreSQL нужно использовать частичный индекс: `CREATE UNIQUE INDEX ... WHERE user_id IS NULL`

6. **Производительность:**
   - Индексы на `user_id` критически важны для быстрого поиска
   - Составные индексы `['user_id', 'active']` для фильтрации доступных записей
   - Использовать scope методы для единообразного доступа к данным

