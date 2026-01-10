# ПЛАН МИГРАЦИЙ И МОДЕЛЕЙ ДЛЯ СИСТЕМЫ ЧЕРТЕЖЕЙ И СМЕТ

## АНАЛИЗ СТРУКТУРЫ ДАННЫХ

На основе анализа файлов `new.html`, `property.js` и `sketch.js` была выявлена следующая структура данных:

### 1. СПРАВОЧНИКИ (Reference Data)

#### 1.1 Текстуры (Textures)
- `id` - ID текстуры
- `title` / `name` - Название текстуры

#### 1.2 Производители (Manufacturers)
- `id` - ID производителя
- `name` - Название производителя
- Связь с текстурами через промежуточную таблицу (many-to-many)

#### 1.3 Цвета (Colors)
- `id` - ID цвета
- `hex` - HEX код цвета
- Связь с текстурами и производителями

#### 1.4 Материалы (Materials) - комбинация текстура+производитель+цвет+ширина
- `id` - ID материала
- `user_id` - ID пользователя (NULL = общий материал, NOT NULL = личный материал с ценами пользователя)
- `texture_id` - ID текстуры
- `manufacturer_id` - ID производителя
- `color_id` - ID цвета
- `width` - Ширина материала (см)
- `price` - Цена для клиента (для этого пользователя)
- `price_montage` - Цена для монтажника (для этого пользователя)
- `price_dealer` - Цена для дилера (для этого пользователя)
- `name` - Название материала
- **Важно**: Каждый пользователь имеет свои цены на материалы. Если пользователь хочет свои цены на общий материал - создает копию с `user_id = своему ID`

#### 1.5 Единицы измерения (Units)
- `id` - ID единицы измерения
- `name` - Название (м², м, шт, и т.д.)

#### 1.6 Группы (Groups)
- `id` - ID группы
- `name` - Название группы

#### 1.7 Виды (Kinds) - категории работ/материалов
- `id` - ID вида
- `name` - Название (Работы, Материалы, Работы производства)
- `meaning` - Значение (0, 1, 2)

#### 1.8 Типы работ (Types of Work)
- `id` - ID типа работы
- `user_id` - ID пользователя (NULL = общая работа, NOT NULL = личная работа с ценами пользователя)
- `name` - Название работы
- `group_id` - ID группы
- `kind_id` - ID вида (0 - работы, 1 - материалы, 2 - работы производства)
- `unit_id` - ID единицы измерения
- `price` - Цена для клиента (для этого пользователя)
- `price_dealer` - Цена для дилера (для этого пользователя)
- `price_montage` - Цена для монтажника (для этого пользователя)
- **Важно**: Каждый пользователь имеет свои цены на работы. Если пользователь хочет свои цены на общую работу - создает копию с `user_id = своему ID`

### 2. КЛИЕНТЫ И АДРЕСА

#### 2.1 Клиенты (Clients)
- `id` - ID клиента
- `name` - Имя клиента
- `phone` - Телефон
- `user_id` - ID пользователя (кто создал)
- `created_at`, `updated_at`

#### 2.2 Адреса клиентов (Client Addresses)
- `id` - ID адреса
- `client_id` - ID клиента
- `address` - Адрес
- `user_id` - ID пользователя
- `created_at`, `updated_at`

#### 2.3 Помещения (Rooms)
- `id` - ID помещения
- `client_address_id` - ID адреса клиента
- `name` - Название помещения (Кухня, Спальня, и т.д.)
- `user_id` - ID пользователя
- `created_at`, `updated_at`

### 3. ЧЕРТЕЖИ (SKETCHES/DRAWINGS)

#### 3.1 Чертежи (Sketches)
- `id` - ID чертежа
- `user_id` - ID пользователя (кто создал)
- `client_id` - ID клиента
- `client_address_id` - ID адреса клиента
- `room_id` - ID помещения
- `calc_id` - ID расчета (внешний)
- `title` - Название чертежа (опционально)

**Параметры комнаты:**
- `room_area` - Площадь комнаты (м²)
- `perimeter` - Периметр комнаты (м)
- `perimeter_shrink` - Периметр с учетом усадки (м)
- `angles_count` - Количество углов

**Параметры материала:**
- `texture_id` - ID текстуры
- `manufacturer_id` - ID производителя
- `color_id` - ID цвета
- `material_id` - ID материала (если есть)
- `width_final` - Финальная ширина материала (см)

**Параметры полотна:**
- `sq_polotna` - Площадь полотна (м²)
- `square_obrezkov` - Площадь обрезков (м²)
- `p_usadki_final` - Процент усадки (коэффициент)
- `angle_final` - Финальный угол поворота (градусы)

**Дополнительные параметры:**
- `curvilinear_length` - Длина криволинейных участков (м)
- `inner_cutout_length` - Длина внутренних вырезов (м)
- `seam` - Флаг наличия шва (0 или 1)
- `seam_length` - Длина шва (м)

**Геометрические данные (JSON):**
- `drawing_data` - JSON с координатами стен, диагоналей, вершин, вырезов, освещения
- `polotna_data` - JSON с данными о полотнах
- `cuts_json` - JSON с данными о разрезах
- `lines_length` - JSON массив длин линий

**Метаданные:**
- `status` - Статус чертежа (draft, completed, archived)
- `created_at`, `updated_at`

#### 3.2 Геометрия чертежа (Sketch Geometry) - детализация
Можно хранить отдельно для более гибкой структуры:

**Стены (Sketch Walls)**
- `id` - ID стены
- `sketch_id` - ID чертежа
- `geometry_data` - JSON с координатами (exportJSON из paper.js)
- `length` - Длина стены (м)
- `order` - Порядок в чертеже

**Диагонали (Sketch Diagonals)**
- `id` - ID диагонали
- `sketch_id` - ID чертежа
- `geometry_data` - JSON с координатами
- `length` - Длина диагонали (м)
- `order` - Порядок

**Вершины (Sketch Vertices)**
- `id` - ID вершины
- `sketch_id` - ID чертежа
- `geometry_data` - JSON с координатами
- `order` - Порядок

**Внутренние вырезы (Sketch Inner Cutouts)**
- `id` - ID выреза
- `sketch_id` - ID чертежа
- `geometry_data` - JSON с координатами
- `type` - Тип выреза (ellipse, rectangle, rhomb)
- `length` - Длина периметра выреза (м)

**Элементы освещения (Sketch Lighting)**
- `id` - ID элемента
- `sketch_id` - ID чертежа
- `geometry_data` - JSON с координатами
- `type` - Тип (light, chandelier)
- `order` - Порядок

**Полотна (Sketch Canvas)**
- `id` - ID полотна
- `sketch_id` - ID чертежа
- `geometry_data` - JSON с координатами
- `area` - Площадь полотна (м²)
- `length` - Длина полотна (м)
- `cuts_data` - JSON с данными о разрезах
- `order` - Порядок полотна

**Швы (Sketch Seams)**
- `id` - ID шва
- `sketch_id` - ID чертежа
- `geometry_data` - JSON с координатами
- `length` - Длина шва (м)
- `length_shrunk` - Длина шва с учетом усадки (м)

### 4. СМЕТЫ (ESTIMATES)

#### 4.1 Сметы (Estimates)
- `id` - ID сметы
- `sketch_id` - ID чертежа (связь с чертежом)
- `user_id` - ID пользователя
- `client_id` - ID клиента
- `title` - Название сметы
- `total_client` - Итого для клиента
- `total_dealer` - Итого для дилера
- `total_montage` - Итого для монтажника
- `status` - Статус сметы (draft, approved, sent, paid)
- `created_at`, `updated_at`

#### 4.2 Позиции сметы (Estimate Items)
- `id` - ID позиции
- `estimate_id` - ID сметы
- `type_of_work_id` - ID типа работы (NULL если это материал из чертежа)
- `material_id` - ID материала (NULL если это работа)
- `kind_id` - ID вида (0-работы, 1-материалы, 2-работы производства)

**Данные позиции:**
- `name` - Наименование
- `quantity` - Количество
- `unit_id` - ID единицы измерения
- `price_client` - Цена для клиента
- `price_dealer` - Цена для дилера
- `price_montage` - Цена для монтажника
- `total_client` - Итого для клиента (quantity * price_client)
- `total_dealer` - Итого для дилера
- `total_montage` - Итого для монтажника
- `order` - Порядок в смете

**Метаданные:**
- `notes` - Примечания
- `created_at`, `updated_at`

### 5. ИЗОБРАЖЕНИЯ (IMAGES)

#### 5.1 Изображения чертежей (Sketch Images)
Использовать существующую таблицу `media` с добавлением связи:

- Использовать `media` таблицу
- Добавить `sketch_id` в `media` таблицу
- Добавить `image_type` (calc_img, cut_img, png_img, svg)
- Хранить base64 или путь к файлу

Или создать отдельную таблицу:
- `id` - ID изображения
- `sketch_id` - ID чертежа
- `media_id` - ID медиа файла (связь с media)
- `type` - Тип изображения (calc, cut, png, svg)
- `created_at`, `updated_at`

## СТРУКТУРА МИГРАЦИЙ

### Порядок создания миграций (важен для внешних ключей):

1. **Справочники (независимые):**
   - `create_units_table.php`
   - `create_kinds_table.php`
   - `create_groups_table.php`
   - `create_textures_table.php`
   - `create_manufacturers_table.php`
   - `create_colors_table.php`

2. **Зависимые справочники:**
   - `create_materials_table.php` (зависит от textures, manufacturers, colors)
   - `create_types_of_work_table.php` (зависит от groups, kinds, units)

3. **Клиенты и адреса:**
   - `create_clients_table.php` (зависит от users)
   - `create_client_addresses_table.php` (зависит от clients, users)
   - `create_rooms_table.php` (зависит от client_addresses, users)

4. **Чертежи:**
   - `create_sketches_table.php` (зависит от users, clients, client_addresses, rooms, textures, manufacturers, colors, materials)
   - `create_sketch_walls_table.php` (зависит от sketches)
   - `create_sketch_diagonals_table.php` (зависит от sketches)
   - `create_sketch_vertices_table.php` (зависит от sketches)
   - `create_sketch_inner_cutouts_table.php` (зависит от sketches)
   - `create_sketch_lighting_table.php` (зависит от sketches)
   - `create_sketch_canvas_table.php` (зависит от sketches)
   - `create_sketch_seams_table.php` (зависит от sketches)

5. **Изображения:**
   - `add_sketch_id_to_media_table.php` (модификация существующей таблицы)
   - `create_sketch_images_table.php` (альтернативный вариант)

6. **Сметы:**
   - `create_estimates_table.php` (зависит от sketches, users, clients)
   - `create_estimate_items_table.php` (зависит от estimates, types_of_work, materials, kinds, units)

## МОДЕЛИ LARAVEL

### Модели со связями:

1. **User** (существующая) - добавить связи:
   - `sketches()` - HasMany
   - `clients()` - HasMany
   - `estimates()` - HasMany

2. **Client** - модели:
   - `user()` - BelongsTo
   - `addresses()` - HasMany
   - `sketches()` - HasMany
   - `estimates()` - HasMany

3. **ClientAddress**:
   - `client()` - BelongsTo
   - `user()` - BelongsTo
   - `rooms()` - HasMany
   - `sketches()` - HasMany

4. **Room**:
   - `clientAddress()` - BelongsTo
   - `user()` - BelongsTo
   - `sketches()` - HasMany

5. **Sketch**:
   - `user()` - BelongsTo
   - `client()` - BelongsTo
   - `clientAddress()` - BelongsTo
   - `room()` - BelongsTo
   - `texture()` - BelongsTo
   - `manufacturer()` - BelongsTo
   - `color()` - BelongsTo
   - `material()` - BelongsTo
   - `walls()` - HasMany
   - `diagonals()` - HasMany
   - `vertices()` - HasMany
   - `innerCutouts()` - HasMany
   - `lighting()` - HasMany
   - `canvas()` - HasMany
   - `seams()` - HasMany
   - `images()` - HasMany (через sketch_images или media)
   - `estimate()` - HasOne (или HasMany если несколько смет на чертеж)

6. **Estimate**:
   - `sketch()` - BelongsTo
   - `user()` - BelongsTo
   - `client()` - BelongsTo
   - `items()` - HasMany

7. **EstimateItem**:
   - `estimate()` - BelongsTo
   - `typeOfWork()` - BelongsTo (nullable)
   - `material()` - BelongsTo (nullable)
   - `kind()` - BelongsTo
   - `unit()` - BelongsTo

И т.д. для всех справочников.

## СИСТЕМА ПРАВ ДОСТУПА И ПЕРСОНАЛЬНЫХ ДАННЫХ

### Принцип работы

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

### Справочники с поддержкой общих и личных данных

- **Textures** (Текстуры) - могут быть общими или личными
- **Manufacturers** (Производители) - могут быть общими или личными
- **Colors** (Цвета) - могут быть общими или личными
- **Groups** (Группы) - могут быть общими или личными
- **Materials** (Материалы) - общие + личные, каждый со своими ценами
- **Types of Work** (Типы работ) - общие + личные, каждый со своими ценами

### Логика работы с ценами

- Каждый пользователь имеет свои цены на материалы и работы
- При создании чертежа используются материалы с ценами конкретного пользователя
- При формировании сметы используются работы с ценами конкретного пользователя
- Если пользователь хочет свои цены на общий материал/работу - создает копию с `user_id = своему ID`
- При поиске материала/работы приоритет отдается личным данным над общими

### Проверка прав доступа

- **При создании**: Автоматически устанавливается `user_id = текущий_пользователь`
- **При редактировании**: Пользователь может редактировать только записи где `user_id = текущий_пользователь`
- **При удалении**: Пользователь может удалять только свои записи
- **При просмотре**: Показываются общие + свои записи: `WHERE (user_id = текущий_пользователь OR user_id IS NULL)`

## ВАЖНЫЕ МОМЕНТЫ

1. **Гибкость структуры:**
   - Использовать JSON поля для геометрических данных (drawing_data, geometry_data)
   - Позволяет хранить сложные структуры без изменения схемы БД
   - Можно добавить индексы на JSON поля для поиска

2. **Три типа цен:**
   - Всегда хранить три цены: client, dealer, montage
   - Это упрощает генерацию смет для разных типов пользователей
   - Цены привязаны к пользователю через `user_id` в материалах и работах

3. **Персональные данные и права доступа:**
   - Все справочники имеют `user_id` nullable
   - NULL = общий, доступен всем
   - NOT NULL = личный, только для создателя
   - Scope методы `forUser()`, `global()`, `personal()` для фильтрации
   - Методы `canEdit()`, `isGlobal()`, `belongsToUser()` для проверки прав

4. **Мягкое удаление:**
   - Добавить `deleted_at` для важных сущностей (sketches, estimates, clients, справочники)
   - Позволяет восстанавливать данные

5. **Версионность:**
   - Рассмотреть добавление версий чертежей (versioning)
   - Таблица `sketch_versions` для истории изменений

6. **Индексы:**
   - Индексы на внешние ключи
   - Индекс на `user_id` во всех таблицах справочников (критически важно!)
   - Индекс на `client_id` где необходимо
   - Составные индексы `['user_id', 'active']` для фильтрации доступных записей
   - Уникальные индексы с учетом `user_id` для предотвращения дубликатов

7. **Хранение изображений:**
   - Использовать существующую систему `media`
   - Или хранить base64 в JSON поле (не рекомендуется для больших изображений)
   - Лучше хранить файлы на диске, пути в БД

8. **NULL в уникальных ключах:**
   - В MySQL/MariaDB несколько NULL значений считаются разными в UNIQUE индексах
   - Это позволяет иметь несколько общих записей (user_id = NULL)
   - Для PostgreSQL нужно использовать частичный индекс: `CREATE UNIQUE INDEX ... WHERE user_id IS NULL`

## ПРИМЕРЫ ЗАПРОСОВ

### Получить чертеж с полными данными:
```php
$sketch = Sketch::with([
    'user', 'client', 'clientAddress', 'room',
    'texture', 'manufacturer', 'color', 'material',
    'walls', 'diagonals', 'vertices', 'innerCutouts',
    'lighting', 'canvas', 'seams', 'images', 'estimate.items'
])->find($id);
```

### Получить смету с позициями:
```php
$estimate = Estimate::with([
    'sketch', 'client', 'user',
    'items.typeOfWork', 'items.material', 'items.kind', 'items.unit'
])->find($id);
```

### Получить все чертежи клиента:
```php
$sketches = Sketch::where('client_id', $clientId)
    ->with(['room', 'texture', 'material'])
    ->get();
```

## СЛЕДУЮЩИЕ ШАГИ

1. Создать все миграции в правильном порядке
2. Создать все модели с правильными связями
3. Добавить accessors/mutators для JSON полей
4. Создать seeders для справочников
5. Создать API контроллеры для работы с данными
6. Добавить валидацию данных
7. Написать тесты

