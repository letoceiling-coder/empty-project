# ПЛАН НАСТРОЙКИ БД ДЛЯ РАБОТЫ С /calc ПРИЛОЖЕНИЕМ

## ЦЕЛЬ
Настроить базу данных, модели и seeders для полноценной работы калькулятора чертежей натяжных потолков (`/calc`), включая сохранение всех данных при построении чертежа через `Main2Section.vue`.

---

## 1. SEEDERS ДЛЯ СПРАВОЧНИКОВ

### 1.1 Seeder для Текстур (Textures)

**Файл:** `database/seeders/TexturesSeeder.php`

**Данные из `property.js` и `sketch.js`:**
- Мат (id: 1)
- Сатин (id: 2)
- Глянец (id: 3)
- Искры (id: 6)
- Перламутр (id: 9)
- Металлик (id: 10)
- Мечта (id: 15)
- Фантазия, Парча (id: 16)
- Хамелеон глянец (id: 20)
- Фактура (id: 21)
- Иллюзия (id: 22)
- Вдохновение, Весна, Кожа белые (id: 23)
- Ткань (id: 25)
- Штукатурка (id: 27)
- Небо на глянце (id: 28)
- Кружочки (id: 29)
- Шанжан (Фантазия) (id: 30)
- Бабочки (id: 31)
- Листочки (id: 32)
- Velur (id: 33)
- Весна (id: 35)

**Структура:**
- `user_id` = NULL (общие текстуры)
- `title` - название текстуры
- `slug` - автоматически генерируется из title
- `order` - порядок отображения
- `active` = true

### 1.2 Seeder для Производителей (Manufacturers)

**Файл:** `database/seeders/ManufacturersSeeder.php`

**Данные из `property.js` и `sketch.js`:**
- Longwei (id: 1)
- MSD(цветные) (id: 2)
- MSD Premium(белые) (id: 3)
- MSD Classic(белые) (id: 4)
- Alkor Draka (id: 5)
- Deskor (id: 7)
- MSD Evolution (id: 10)
- Teqtum (id: 11)
- LumFer (id: 12)
- Cold Stretch (id: 13)
- Folien (id: 14)

**Структура:**
- `user_id` = NULL (общие производители)
- `name` - название производителя
- `slug` - автоматически генерируется из name
- `active` = true

### 1.3 Seeder для связи Текстуры-Производители (ManufacturerTexture)

**Файл:** `database/seeders/ManufacturerTextureSeeder.php`

**Связи из `property.js` (texturesData):**

**Мат (texture_id: 1)** → Производители: 4, 3, 2, 10, 1, 11, 13, 12, 14
**Сатин (texture_id: 2)** → Производители: 4, 3, 2, 10, 1, 12, 14
**Глянец (texture_id: 3)** → Производители: 4, 3, 2, 10, 1, 12
**Искры (texture_id: 6)** → Производители: 2
**Перламутр (texture_id: 9)** → Производители: 2
**Металлик (texture_id: 10)** → Производители: 2
**Мечта (texture_id: 15)** → Производители: 2
**Фантазия, Парча (texture_id: 16)** → Производители: 2
**Хамелеон глянец (texture_id: 20)** → Производители: 5
**Фактура (texture_id: 21)** → Производители: 2
**Иллюзия (texture_id: 22)** → Производители: 2
**Вдохновение, Весна, Кожа белые (texture_id: 23)** → Производители: 2
**Ткань (texture_id: 25)** → Производители: 7
**Штукатурка (texture_id: 27)** → Производители: 2
**Небо на глянце (texture_id: 28)** → Производители: 2
**Кружочки (texture_id: 29)** → Производители: 2
**Шанжан (Фантазия) (texture_id: 30)** → Производители: 2
**Бабочки (texture_id: 31)** → Производители: 2
**Листочки (texture_id: 32)** → Производители: 2
**Velur (texture_id: 33)** → Производители: 2
**Весна (texture_id: 35)** → Производители: 2

**Структура:**
- Использует таблицу `manufacturer_texture` (many-to-many)
- Создает связи через `attach()` метод

### 1.4 Seeder для Цветов (Colors)

**Файл:** `database/seeders/ColorsSeeder.php` (расширить существующий)

**Данные из `property.js` (texturesmanafacture):**
Цвета извлекаются из материалов, где каждый материал имеет:
- `color` - название цвета (например: "303", "100", "102")
- `hex` - HEX код цвета (например: "#ffffff", "#83C3CB")

**Примеры цветов из материалов:**
- Белый (#ffffff, #FFFFFF)
- 100 (#83C3CB)
- 102 (различные оттенки)
- И другие цвета из материалов

**Структура:**
- `user_id` = NULL (общие цвета)
- `name` - название цвета (может быть кодом или названием)
- `hex` - HEX код цвета (обязательно, уникален для user_id)
- `rgb` - RGB значение (опционально)
- `order` - порядок отображения
- `active` = true

**Примечание:** Цвета можно извлечь из существующих материалов или создать базовый набор популярных цветов.

### 1.5 Seeder для Материалов (Materials)

**Файл:** `database/seeders/MaterialsSeeder.php`

**Данные из `property.js` (texturesmanafacture):**
Каждый материал содержит:
- `id` - ID материала
- `name` - Название (например: "Сатин-303-320 MSD")
- `texture_id` - ID текстуры
- `manufacturer_id` - ID производителя
- `color` - Название цвета (нужно найти или создать Color)
- `hex` - HEX код цвета
- `width` - Ширина в см (например: 320, 450, 500)
- `price` - Цена для клиента
- `price_montage` - Цена для монтажника
- `price_dealer` - Цена для дилера (может быть NULL)

**Примеры материалов:**
- Сатин-303-320 MSD (texture_id: 2, manufacturer_id: 2, width: 320)
- Глянец-100-320 MSD (texture_id: 3, manufacturer_id: 2, width: 320)
- И другие комбинации

**Структура:**
- `user_id` = NULL (общие материалы)
- `texture_id` - связь с текстурой
- `manufacturer_id` - связь с производителем
- `color_id` - связь с цветом (создается или находится по hex)
- `width` - ширина в см
- `name` - название материала (генерируется или берется из данных)
- `price`, `price_dealer`, `price_montage` - цены
- `active` = true

**Логика:**
1. Для каждого материала найти или создать Color по hex
2. Создать Material с правильными связями
3. Если материал с такой комбинацией уже существует - пропустить

### 1.6 Seeder для Помещений (Rooms)

**Файл:** `database/seeders/RoomsSeeder.php`

**Данные из `property.js` (manufacturera/rooms):**
Стандартные типы помещений:
- Гостиная (id: 1)
- Кухня (id: 2)
- Зал (id: 3)
- Коридор (id: 4)
- Ванна (id: 5)
- Туалет (id: 6)
- Спальня (id: 7)
- Балкон (id: 8)
- Детская (id: 9)
- Постирочная (id: 10)
- Кладовая (id: 11)
- Лестница (id: 12)
- Холл (id: 13)
- Спальня 2 (id: 14)
- Спальня 3 (id: 15)
- Спальня 4 (id: 16)
- И другие

**Структура:**
- `client_address_id` - НЕ заполняется в seeder (создается пользователем)
- `user_id` = NULL (общие типы помещений для всех пользователей)
- `name` - название помещения
- `description` - описание (опционально)

**Примечание:** 
- В seeder создаются только общие типы помещений
- Конкретные помещения создаются пользователями для своих клиентов
- Seeder нужен для предзаполнения списка доступных типов помещений

### 1.7 Обновление DatabaseSeeder

**Файл:** `database/seeders/DatabaseSeeder.php`

**Порядок вызова seeders:**
1. `RoleSeeder` (уже есть)
2. `UnitsSeeder` (уже есть)
3. `KindsSeeder` (уже есть)
4. `GroupsSeeder` (уже есть)
5. `TexturesSeeder` (новый)
6. `ManufacturersSeeder` (новый)
7. `ManufacturerTextureSeeder` (новый) - после текстур и производителей
8. `ColorsSeeder` (расширить существующий)
9. `MaterialsSeeder` (новый) - после текстур, производителей и цветов
10. `RoomsSeeder` (новый)

**Важно:** Порядок важен из-за внешних ключей!

---

## 2. API ENDPOINT ДЛЯ СОХРАНЕНИЯ ЧЕРТЕЖА

### 2.1 Обновление маршрута /calc/api/sketch

**Файл:** `routes/web.php`

**Текущее состояние:** Маршрут только возвращает успех, не сохраняет данные

**Необходимо:** Реализовать полное сохранение чертежа со всеми данными

**Данные, которые приходят из `Main2Section.vue` и `sketch.js`:**

**Из формы `form_data`:**
- `n4` - площадь комнаты (room_area)
- `n5` - периметр комнаты (perimeter)
- `n9` - количество углов (angles_count)

**Из AJAX запроса `save_lights_position()`:**
- `calc_id` - ID расчета (может быть из формы или генерироваться)
- `calc_img` - SVG изображение в base64
- `drawing_data` - JSON с координатами:
  - `walls` - массив стен
  - `diags` - массив диагоналей
  - `vertices` - массив вершин
  - `innerCutouts` - массив внутренних вырезов
  - `lights` - массив элементов освещения

**Из формы `form_url` (Main2Section.vue):**
- `texture_id` - ID текстуры
- `manufacturer_id` - ID производителя
- `color_id` - ID цвета
- `width` - ширина материала
- `client_id` - ID клиента (из popup_client)
- `room_id` - ID помещения (из select_client)

### 2.2 Создание CalcSketchController

**Файл:** `app/Http/Controllers/CalcSketchController.php`

**Методы:**

#### 2.2.1 `saveSketch(Request $request)`

**Входные данные:**
- `calc_id` - ID расчета (опционально, если нет - создается новый)
- `calc_img` - SVG в base64 (опционально)
- `drawing_data` - JSON строка или массив
- `n4` - площадь комнаты
- `n5` - периметр комнаты
- `n9` - количество углов
- `texture_id` - ID текстуры
- `manufacturer_id` - ID производителя
- `color_id` - ID цвета
- `width` - ширина материала
- `client_id` - ID клиента
- `room_id` - ID помещения
- `client_address_id` - ID адреса (можно получить из room)

**Логика:**
1. Получить `user_id` из `auth()->id()`
2. Валидация данных
3. Найти или создать Sketch по `calc_id`
4. Вычислить дополнительные параметры (если не переданы):
   - `perimeter_shrink` = `perimeter * p_usadki_final`
   - `sq_polotna` - из drawing_data или расчет
   - `square_obrezkov` - из drawing_data или расчет
   - `curvilinear_length` - из drawing_data
   - `inner_cutout_length` - из drawing_data
   - `seam_length` - из drawing_data
5. Сохранить изображение `calc_img` в `media` таблицу
6. Сохранить Sketch с полными данными
7. Сохранить геометрические элементы (walls, diagonals, vertices, inner_cutouts, lighting, canvas, seams)
8. Вернуть успешный ответ с ID чертежа

### 2.3 Сохранение геометрических элементов чертежа

**Метод:** `saveSketchGeometry(Sketch $sketch, array $drawingData)`

**Обработка `drawing_data`:**

#### 2.3.1 Стены (SketchWall)
- Извлечь массив `walls` из `drawing_data`
- Для каждой стены:
  - `sketch_id` = ID чертежа
  - `geometry_data` = JSON стены (exportJSON из paper.js)
  - `length` = длина стены (вычислить из geometry_data)
  - `order` = порядок в массиве

#### 2.3.2 Диагонали (SketchDiagonal)
- Извлечь массив `diags` из `drawing_data`
- Для каждой диагонали:
  - `sketch_id` = ID чертежа
  - `geometry_data` = JSON диагонали
  - `length` = длина диагонали
  - `order` = порядок

#### 2.3.3 Вершины (SketchVertex)
- Извлечь массив `vertices` из `drawing_data`
- Для каждой вершины:
  - `sketch_id` = ID чертежа
  - `geometry_data` = JSON вершины
  - `order` = порядок

#### 2.3.4 Внутренние вырезы (SketchInnerCutout)
- Извлечь массив `innerCutouts` из `drawing_data`
- Для каждого выреза:
  - `sketch_id` = ID чертежа
  - `geometry_data` = JSON выреза
  - `type` = тип (ellipse, rectangle, rhomb) - определить из geometry_data
  - `length` = длина периметра выреза

#### 2.3.5 Освещение (SketchLighting)
- Извлечь массив `lights` из `drawing_data`
- Для каждого элемента:
  - `sketch_id` = ID чертежа
  - `geometry_data` = JSON элемента освещения
  - `type` = тип (light, chandelier) - определить из geometry_data
  - `order` = порядок

#### 2.3.6 Полотна (SketchCanvas)
- Извлечь из `polotna_data` или вычислить из `drawing_data`
- Для каждого полотна:
  - `sketch_id` = ID чертежа
  - `geometry_data` = JSON полотна
  - `area` = площадь полотна
  - `length` = длина полотна
  - `cuts_data` = JSON с данными о разрезах
  - `order` = порядок

#### 2.3.7 Швы (SketchSeam)
- Извлечь из `drawing_data` или вычислить
- Для каждого шва:
  - `sketch_id` = ID чертежа
  - `geometry_data` = JSON шва
  - `length` = длина шва
  - `length_shrunk` = длина с учетом усадки

### 2.4 Сохранение изображений чертежа

**Метод:** `saveSketchImages(Sketch $sketch, string $calcImgBase64)`

**Логика:**
1. Декодировать base64 изображение (`calc_img`)
2. Определить тип изображения (SVG)
3. Сохранить файл в `storage/app/public/sketches/{sketch_id}/`
4. Создать запись в таблице `media`:
   - `sketch_id` = ID чертежа
   - `user_id` = ID пользователя
   - `name` = имя файла (например: `calc_{sketch_id}.svg`)
   - `file_name` = имя файла
   - `mime_type` = `image/svg+xml`
   - `disk` = `public`
   - `collection_name` = `calc_img`
   - `size` = размер файла
   - `manipulations` = JSON (опционально)
   - `custom_properties` = JSON (опционально)
   - `responsive_images` = JSON (опционально)
   - `order_column` = порядок

**Примечание:** Использовать существующую систему `media` (Spatie Media Library или собственную)

### 2.5 Вычисление параметров чертежа

**Метод:** `calculateSketchParameters(array $drawingData, array $formData)`

**Вычисляемые параметры:**

#### 2.5.1 Параметры комнаты
- `room_area` - из `n4` или вычислить из `drawing_data`
- `perimeter` - из `n5` или вычислить из `drawing_data`
- `perimeter_shrink` = `perimeter * p_usadki_final`
- `angles_count` - из `n9` или вычислить из количества вершин

#### 2.5.2 Параметры материала
- `width_final` - из формы или найти Material по texture_id + manufacturer_id + color_id + width
- `material_id` - найти или создать Material

#### 2.5.3 Параметры полотна
- `sq_polotna` - вычислить из `drawing_data` (площадь всех полотен)
- `square_obrezkov` - вычислить из `drawing_data` (площадь обрезков)
- `p_usadki_final` - из материала или по умолчанию 1.0
- `angle_final` - из `drawing_data` или 0

#### 2.5.4 Дополнительные параметры
- `curvilinear_length` - сумма длин криволинейных участков из `drawing_data`
- `inner_cutout_length` - сумма длин периметров внутренних вырезов
- `seam` - флаг наличия швов (если есть швы в `drawing_data`)
- `seam_length` - сумма длин всех швов
- `seam_length_shrunk` = `seam_length * p_usadki_final`

#### 2.5.5 JSON данные
- `drawing_data` - сохранить как есть (массив)
- `polotna_data` - извлечь из `drawing_data` или вычислить
- `cuts_json` - извлечь из `drawing_data`
- `lines_length` - массив длин линий из `drawing_data`
- `optimized_data` - создать структурированный объект со всеми параметрами (для быстрого доступа)

---

## 3. ОБНОВЛЕНИЕ Main2Section.vue ДЛЯ ОТПРАВКИ ДАННЫХ

### 3.1 Обновление метода saveAndClose()

**Файл:** `resources/js/calc/components/Main2Section.vue`

**Текущее состояние:** Метод не реализован или не отправляет данные

**Необходимо реализовать:**

1. Собрать все данные из формы `form_data` и `form_url`
2. Вызвать `save_lights_position()` из sketch.js (если доступна)
3. Собрать данные клиента из `popup_client`
4. Отправить AJAX запрос на `/calc/api/sketch` со всеми данными

**Структура данных для отправки:**
```javascript
{
  calc_id: string | null,  // из формы или null для нового
  calc_img: string,         // base64 SVG из sketch.js
  drawing_data: object,     // JSON из sketch.js
  n4: number,               // площадь из form_data
  n5: number,               // периметр из form_data
  n9: number,               // углы из form_data
  texture_id: number,       // из form_url
  manufacturer_id: number,  // из form_url
  color_id: number,         // из form_url
  width: number,            // из form_url
  client_id: number,        // из popup_client
  room_id: number,          // из popup_client
  client_address_id: number // получить из room
}
```

### 3.2 Интеграция с sketch.js для получения данных

**Проблема:** `save_lights_position()` в sketch.js отправляет данные на старый endpoint

**Решение:**
1. Перехватить вызов `save_lights_position()` или использовать глобальные переменные из sketch.js
2. Получить данные из глобальных переменных:
   - `drawing_data` - глобальная переменная в sketch.js
   - `calc_img` - результат `sketch.generateSVG()`
   - `lines_sort`, `diag_sort`, `text_points`, `inner_cutouts`, `lightingArr` - массивы элементов

**Альтернатива:**
- Модифицировать sketch.js для сохранения данных в глобальные переменные
- Или создать обертку, которая вызывает оригинальную функцию и получает данные

### 3.3 Получение данных из формы

**Метод:** `collectFormData()`

**Данные из `form_data`:**
- `n4` = `document.getElementById('input_n4').value`
- `n5` = `document.getElementById('input_n5').value`
- `n9` = `document.getElementById('input_n9').value`

**Данные из `form_url`:**
- `texture_id` = `document.getElementById('texture_id').value`
- `manufacturer_id` = `document.getElementById('manufacturer_id').value`
- `color_id` = `document.getElementById('color_id').value`
- `width` = `document.getElementById('width').value`

**Данные из `popup_client`:**
- `client_id` = `document.getElementById('client_id').value` или из Vue ref
- `room_id` = `document.getElementById('select_client').value` или из Vue ref

---

## 4. ВАЛИДАЦИЯ И ОБРАБОТКА ДАННЫХ

### 4.1 Создание Form Request для сохранения чертежа

**Файл:** `app/Http/Requests/StoreCalcSketchRequest.php`

**Правила валидации:**

**Обязательные поля:**
- `drawing_data` - required|array или required|string (JSON)
- `client_id` - required|integer|exists:clients,id
- `room_id` - required|integer|exists:rooms,id

**Опциональные поля:**
- `calc_id` - nullable|string|max:255
- `calc_img` - nullable|string (base64)
- `n4` - nullable|numeric|min:0 (площадь)
- `n5` - nullable|numeric|min:0 (периметр)
- `n9` - nullable|integer|min:0 (углы)
- `texture_id` - nullable|integer|exists:textures,id
- `manufacturer_id` - nullable|integer|exists:manufacturers,id
- `color_id` - nullable|integer|exists:colors,id
- `width` - nullable|integer|min:1

**Кастомная валидация:**
- Проверить, что `client_id` принадлежит текущему пользователю
- Проверить, что `room_id` принадлежит `client_id`
- Проверить, что `texture_id`, `manufacturer_id`, `color_id` доступны пользователю (личные + общие)

### 4.2 Обработка ошибок и транзакции

**В CalcSketchController:**

**Использовать DB транзакции:**
```php
DB::transaction(function() {
    // Создание/обновление Sketch
    // Сохранение геометрических элементов
    // Сохранение изображений
    // Если любая операция упадет - откат всех изменений
});
```

**Обработка ошибок:**
- Валидация данных - вернуть 422 с описанием ошибок
- Ошибка сохранения - вернуть 500 с сообщением
- Ошибка обработки изображения - логировать, но не прерывать сохранение
- Ошибка обработки геометрии - логировать, но сохранить основной чертеж

**Логирование:**
- Логировать все ошибки в `storage/logs/laravel.log`
- Логировать успешные сохранения (опционально, для отладки)

---

## 5. ОБНОВЛЕНИЕ API ENDPOINTS ДЛЯ ПОЛУЧЕНИЯ ДАННЫХ

### 5.1 Обновление /calc/api для получения текстур и производителей

**Файл:** `routes/web.php` (маршрут `/calc/api`)

**Добавить новые case в switch:**

#### 5.1.1 `getTexturesData`
**Запрос:** `{success: 'getTexturesData'}`
**Ответ:** Структура `texturesData` из property.js:
```json
[
  {
    "texture": {"id": 1, "title": "Мат"},
    "manufacturers": [
      {"id": 4, "name": "MSD Classic(белые)"},
      ...
    ]
  },
  ...
]
```

**Логика:**
1. Получить все текстуры (личные + общие) для пользователя
2. Для каждой текстуры получить связанных производителей через `manufacturer_texture`
3. Вернуть структурированный массив

#### 5.1.2 `getMaterials`
**Запрос:** `{success: 'getMaterials', texture_id?, manufacturer_id?, color_id?, width?}`
**Ответ:** Массив материалов с фильтрацией

**Логика:**
1. Фильтровать материалы по параметрам (если переданы)
2. Вернуть материалы пользователя (личные + общие)
3. Включить связи: texture, manufacturer, color

#### 5.1.3 `getClients`
**Запрос:** `{success: 'getClients'}`
**Ответ:** Массив клиентов пользователя с адресами и помещениями

**Логика:**
1. Получить всех клиентов пользователя
2. Включить связи: addresses, addresses.rooms
3. Вернуть структурированный массив

---

## 6. ОБНОВЛЕНИЕ VUE COMPOSABLES

### 6.1 Обновление useRooms.js

**Файл:** `resources/js/calc/composables/useRooms.js`

**Текущее состояние:** Использует `/calc/api` с `success: 'getRooms'`

**Обновить:**
- Убедиться, что фильтрация по `user_id` работает корректно
- Добавить обработку ошибок
- Добавить метод для создания новой комнаты

### 6.2 Создание useTextures.js

**Файл:** `resources/js/calc/composables/useTextures.js`

**Методы:**
- `getTexturesData()` - получить структуру texturesData
- `getMaterials(filters)` - получить материалы с фильтрацией
- `selectTexture(textureId)` - выбрать текстуру и загрузить производителей

### 6.3 Обновление useClients.js

**Файл:** `resources/js/calc/composables/useClients.js`

**Добавить методы:**
- `getClients()` - получить список клиентов с адресами и помещениями
- `saveClient(clientData)` - сохранить клиента через API (не только локально)
- `getClientAddresses(clientId)` - получить адреса клиента
- `getRoomsByAddress(addressId)` - получить помещения по адресу

### 6.4 Создание useSketch.js

**Файл:** `resources/js/calc/composables/useSketch.js`

**Методы:**
- `saveSketch(sketchData)` - сохранить чертеж через API
- `getSketch(calcId)` - получить чертеж по calc_id
- `loadSketch(calcId)` - загрузить чертеж для редактирования
- `deleteSketch(calcId)` - удалить чертеж

**Структура данных для saveSketch:**
```javascript
{
  calc_id: string | null,
  calc_img: string,        // base64 SVG
  drawing_data: object,    // JSON из sketch.js
  n4: number,              // площадь
  n5: number,              // периметр
  n9: number,              // углы
  texture_id: number,
  manufacturer_id: number,
  color_id: number,
  width: number,
  client_id: number,
  room_id: number
}
```

---

## 7. ТЕСТИРОВАНИЕ

### 7.1 Тестирование Seeders

**Проверка:**
1. Запустить `php artisan db:seed --class=TexturesSeeder`
2. Проверить, что текстуры созданы в БД
3. Запустить остальные seeders по порядку
4. Проверить связи между таблицами
5. Проверить, что данные доступны через API

### 7.2 Тестирование API Endpoints

**Проверка:**
1. `POST /calc/api` с `{success: 'getTexturesData'}` - должен вернуть структуру
2. `POST /calc/api` с `{success: 'getMaterials'}` - должен вернуть материалы
3. `POST /calc/api` с `{success: 'getClients'}` - должен вернуть клиентов
4. `POST /calc/api/sketch` с полными данными - должен сохранить чертеж

### 7.3 Тестирование сохранения чертежа

**Сценарий:**
1. Открыть `/calc`
2. Выбрать клиента и помещение
3. Выбрать текстуру, производителя, цвет, ширину
4. Нарисовать чертеж на canvas
5. Нажать "Сохранить"
6. Проверить, что данные сохранены в БД
7. Проверить, что изображение сохранено
8. Проверить, что геометрические элементы сохранены

### 7.4 Тестирование загрузки чертежа

**Сценарий:**
1. Открыть сохраненный чертеж
2. Проверить, что canvas отображается корректно
3. Проверить, что все элементы на месте
4. Проверить, что данные формы заполнены

---

## 8. ДОКУМЕНТАЦИЯ И ФИНАЛЬНЫЕ ЗАМЕЧАНИЯ

### 8.1 Порядок выполнения задач

**Этап 1: Seeders (Раздел 1)**
1. Создать все seeders для справочников
2. Обновить DatabaseSeeder
3. Запустить seeders и проверить данные

**Этап 2: API для сохранения (Раздел 2)**
1. Создать CalcSketchController
2. Реализовать методы сохранения
3. Обновить маршрут `/calc/api/sketch`
4. Протестировать сохранение

**Этап 3: Обновление Vue (Раздел 3)**
1. Обновить Main2Section.vue
2. Интегрировать с sketch.js
3. Протестировать отправку данных

**Этап 4: Валидация (Раздел 4)**
1. Создать Form Request
2. Добавить обработку ошибок
3. Протестировать валидацию

**Этап 5: API для получения (Раздел 5)**
1. Обновить `/calc/api` для новых endpoints
2. Протестировать получение данных

**Этап 6: Vue Composables (Раздел 6)**
1. Обновить существующие composables
2. Создать новые composables
3. Интегрировать в компоненты

**Этап 7: Тестирование (Раздел 7)**
1. Полное тестирование всех функций
2. Исправление найденных ошибок

### 8.2 Важные замечания

**Безопасность:**
- Все API endpoints защищены middleware `auth`
- Проверка прав доступа к данным пользователя
- Валидация всех входных данных
- Защита от SQL инъекций через Eloquent

**Производительность:**
- Использовать eager loading для связей
- Кэширование справочников (опционально)
- Оптимизация запросов к БД

**Масштабируемость:**
- Учитывать возможность большого количества геометрических элементов
- Оптимизация хранения JSON данных
- Возможность пагинации для списков чертежей

### 8.3 Дополнительные задачи (опционально)

1. **Экспорт чертежей:**
   - Экспорт в PDF
   - Экспорт в изображение (PNG, JPG)
   - Экспорт данных в Excel

2. **История изменений:**
   - Версионирование чертежей
   - Отслеживание изменений
   - Возможность отката к предыдущей версии

3. **Шаблоны чертежей:**
   - Сохранение чертежей как шаблонов
   - Применение шаблонов к новым чертежам

4. **Печать:**
   - Печать чертежей
   - Печать смет
   - Настройка формата печати

---

## КОНЕЦ ПЛАНА
```

