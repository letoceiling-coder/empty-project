# Чек-лист реализации API для /calc приложения

## ✅ РЕАЛИЗОВАНО

### 1. Модели и миграции
- ✅ Все модели созданы согласно `PLAN_MIGRATIONS_AND_MODELS.md`
- ✅ Все миграции выполнены в правильном порядке
- ✅ Модели имеют правильные связи (belongsTo, hasMany)
- ✅ Модели поддерживают SoftDeletes где необходимо

### 2. Базовые API endpoints
- ✅ `/calc/api` маршрут создан в `routes/web.php`
- ✅ Частично реализованы методы:
  - `getRooms` - возвращает все комнаты (нужно добавить фильтрацию по user_id)
  - `getGroups` - возвращает все группы (нужно добавить фильтрацию по user_id)
  - `getUnits` - возвращает все единицы измерения
  - `getCommunications` - возвращает пустой массив

### 3. Основное API (routes/api.php)
- ✅ API контроллеры для основного приложения:
  - `ClientController` - CRUD операции для клиентов
  - `SketchController` - CRUD операции для чертежей
  - `EstimateController` - CRUD операции для смет
  - `GroupController`, `MaterialController`, `TypeOfWorkController` и др.

## ❌ НУЖНО РЕАЛИЗОВАТЬ

### 1. Полноценный CalcApiController

Текущая реализация в `routes/web.php` использует замыкания (closures), что не масштабируется. Нужно создать отдельный контроллер.

**Файл:** `app/Http/Controllers/CalcApiController.php`

**Методы, которые нужно реализовать:**

#### 1.1 Получение данных

- ✅ `getRooms()` - **ИСПРАВИТЬ**: добавить фильтрацию по `user_id`
  ```php
  // Текущий код возвращает все комнаты
  $rooms = \App\Models\Room::all();
  
  // Должен быть:
  $userId = auth()->id() ?? $request->input('user_id');
  $rooms = \App\Models\Room::where('user_id', $userId)->get();
  ```

- ✅ `getGroups()` - **ИСПРАВИТЬ**: добавить фильтрацию (личные + общие)
  ```php
  // Должен возвращать группы пользователя + общие (user_id = NULL)
  $groups = \App\Models\Group::forUser($userId)->get();
  ```

- ✅ `getUnits()` - **ОК**: единицы измерения обычно общие

- ✅ `getCommunications()` - **ДОРАБОТАТЬ**: проверить, существует ли таблица/модель Communications

#### 1.2 Работа с клиентами

- ❌ `getStorage()` - получение данных из localStorage и восстановление на сервере
  ```php
  // Параметры: {storage: JSON string, success: 'getStorage'}
  // Должен:
  // 1. Парсить JSON из localStorage
  // 2. Сохранять клиентов, адреса, комнаты, чертежи в БД
  // 3. Возвращать восстановленные данные {cl: clients, adress: addresses}
  ```

- ❌ `setClient()` - сохранение выбранного клиента и адреса
  ```php
  // Параметры: {clientId, clientAdressId, user_id, success: 'setClient'}
  // Должен возвращать массив чертежей (sketches) для выбранного клиента/адреса
  ```

- ❌ `saveClient()` - сохранение нового клиента, адреса и комнаты
  ```php
  // Параметры из useClients.js:
  // {name, phone, adress, room_id, room_name}
  // Должен создать:
  // 1. Client
  // 2. ClientAddress
  // 3. Room (если room_id = 0 или не существует)
  // 4. Sketch (опционально)
  ```

#### 1.3 Работа с категориями и группами

- ❌ `addCategory()` / `nameGroops()` - добавление новой категории (группы)
  ```php
  // Параметры: {nameGroops: string, success: 'nameGroops'}
  // Должен создать Group с user_id текущего пользователя
  // Вернуть обновленный список групп
  ```

- ❌ `deleteCategory()` - удаление категории
  ```php
  // Параметры: {id: int, success: 'deleteCategory'}
  // Должен проверять права (только свои категории можно удалять)
  // Использовать SoftDelete
  ```

#### 1.4 Работа с работами и материалами

- ❌ `getFormData()` / `submitNewPrice()` - создание новой работы/материала
  ```php
  // Параметры из Main3Section.vue:
  // {name, groops, unit, multiple, priceClient, priceMontaj, 
  //  kinds, material, file, communications, success: 'getFormData'}
  // Должен создать TypeOfWork или Material
  // Загрузить файл, если это материал
  // Вернуть обновленный список types_of_work
  ```

#### 1.5 Работа с чертежами

- ❌ `saveSketchData()` - сохранение данных от sketch.js
  ```php
  // Параметры из sketch.js:
  // {calc_id, calc_img (base64), drawing_data (JSON), success: 'save_data_from_sketch'}
  // Должен:
  // 1. Найти или создать Sketch по calc_id
  // 2. Сохранить геометрические данные (drawing_data)
  // 3. Сохранить изображение (calc_img) в media
  // 4. Обновить все связанные таблицы (walls, diagonals, vertices и т.д.)
  ```

- ❌ `getSketch()` - получение чертежа для редактирования
  ```php
  // Параметры: {id: sketch_id}
  // Должен вернуть полные данные чертежа со всеми связями
  ```

#### 1.6 Работа со сметами

- ❌ `formSmetaHTML()` - генерация сметы для клиента
  ```php
  // Параметры: {contentHTML: string, number_order: string, success: 'formSmetaHTML'}
  // Должен:
  // 1. Сохранить HTML сметы
  // 2. Создать Estimate с позициями (EstimateItems)
  // 3. Вернуть URL для просмотра сметы
  ```

- ❌ `htmlspecificationSmeta()` - генерация сметы для монтажника
  ```php
  // Параметры: {contentHTML: string, number_order: string, success: 'htmlspecificationSmeta'}
  // Аналогично formSmetaHTML, но с ценами для монтажника
  ```

#### 1.7 Работа с типами работ

- ❌ `listGroop()` - получение списка работ по группам для сметы
  ```php
  // Должен возвращать структурированные данные:
  // {groups: [{id, name, types_of_work: [...]}]}
  // Фильтровать по user_id (личные + общие)
  ```

- ❌ `listGroopRedactor()` - получение списка работ для редактирования
  ```php
  // Аналогично listGroop, но с дополнительными данными для формы редактирования
  ```

### 2. Авторизация для calc API

**Проблема:** Текущий `/calc/api` не использует middleware для авторизации.

**Варианты решения:**

1. **Использовать session-based auth** (если calc приложение открывается в браузере после логина)
   ```php
   Route::middleware(['web', 'auth'])->group(function () {
       Route::post('/calc/api', [CalcApiController::class, 'handle']);
   });
   ```

2. **Передавать user_id в каждом запросе** (временное решение)
   ```php
   // Использовать window.user_id из calc приложения
   // Проверять на сервере, что user_id валидный
   ```

3. **Использовать Sanctum token** (если calc приложение работает отдельно)
   ```php
   Route::middleware('auth:sanctum')->group(function () {
       Route::post('/calc/api', [CalcApiController::class, 'handle']);
   });
   ```

**Рекомендация:** Проверить, как calc приложение получает `window.user_id`. Если это через session после логина в основном приложении, использовать `auth` middleware.

### 3. Room Controller

**Проблема:** Нет контроллера для работы с Room.

**Решение:** Создать `app/Http/Controllers/Api/RoomController.php` или добавить методы в CalcApiController.

### 4. Доработка Vue composables

#### 4.1 useClients.js
- ❌ `saveClient()` - сейчас работает только локально, нужно добавить API вызовы
- ❌ `getStorageReturn()` - нужно добавить API вызов для получения данных с сервера

#### 4.2 useSmeta.js
- ❌ `exitInSmeta()` - нужно реализовать загрузку данных сметы
- ❌ `exitInSmetaAll()` - нужно реализовать загрузку всех смет
- ❌ `listGroop()` - нужно добавить API вызов
- ❌ `listGroopRedactor()` - нужно добавить API вызов

### 5. Обработка данных от sketch.js

**Проблема:** Форма в `Main2Section.vue` отправляет данные на `/calc/api/sketch`, но обработчик только возвращает успех.

**Нужно реализовать:**
1. Парсинг данных из формы
2. Сохранение Sketch с геометрическими данными
3. Сохранение связанных записей (walls, diagonals, vertices, inner_cutouts, lighting, canvas, seams)
4. Сохранение изображений в media
5. Возврат успешного ответа с ID созданного/обновленного чертежа

### 6. Валидация данных

**Нужно добавить Form Requests:**
- `StoreCalcClientRequest` - для сохранения клиента
- `StoreCalcSketchRequest` - для сохранения чертежа
- `StoreCalcGroupRequest` - для создания группы
- `StoreCalcTypeOfWorkRequest` - для создания работы/материала

### 7. Фильтрация по user_id

**Проблема:** Многие методы возвращают все записи, а не только записи текущего пользователя.

**Исправить в:**
- ✅ `getRooms()` - добавить фильтр по user_id
- ✅ `getGroups()` - использовать scope `forUser()`
- ❌ `getClients()` - если есть такой метод
- ❌ Все методы получения данных должны фильтровать по user_id

### 8. Обработка общих и личных данных

**Важно:** Согласно плану, справочники должны возвращать:
- Личные данные пользователя (`user_id = текущий_пользователь`)
- Общие данные (`user_id = NULL`)

**Методы scope уже есть в моделях:**
- `scopeForUser()` - уже реализован в Group
- Нужно проверить, что все модели используют этот подход

### 9. Сохранение изображений

**Проблема:** Sketch сохраняет изображения в base64, нужно:
1. Декодировать base64
2. Сохранить в `storage/app/public`
3. Создать запись в `media` таблице
4. Связать с `sketch_id`

### 10. Генерация PDF смет

**Нужно реализовать:**
- Конвертацию HTML сметы в PDF
- Сохранение PDF в storage
- Возврат URL для скачивания

## 📋 ПЛАН РЕАЛИЗАЦИИ (приоритет)

### Приоритет 1 (Критично для работы)
1. ❌ Добавить `window.user_id` в `calc.blade.php`
2. ❌ Исправить фильтрацию по `user_id` в `getRooms()` и `getGroups()`
3. ❌ Добавить middleware `auth` для маршрута `/calc` (если требуется авторизация)
4. ❌ Создать `CalcApiController`
5. ❌ Реализовать `saveClient()` - сохранение клиента
6. ❌ Реализовать `getStorage()` и `setClient()` - восстановление данных
7. ❌ Реализовать `saveSketchData()` - сохранение чертежей от sketch.js
8. ❌ Настроить авторизацию для calc API (использовать middleware `auth` или проверять `user_id` в запросах)

### Приоритет 2 (Важно для функциональности)
7. ❌ Реализовать `addCategory()` / `deleteCategory()`
8. ❌ Реализовать `getFormData()` - создание работ/материалов
9. ❌ Реализовать методы для смет (`formSmetaHTML`, `htmlspecificationSmeta`)
10. ❌ Доработать Vue composables (useClients, useSmeta)

### Приоритет 3 (Дополнительно)
11. ❌ Реализовать `listGroop()` / `listGroopRedactor()`
12. ❌ Добавить валидацию (Form Requests)
13. ❌ Реализовать генерацию PDF
14. ❌ Оптимизировать запросы (eager loading)

## 🔍 ДОПОЛНИТЕЛЬНЫЕ ЗАМЕЧАНИЯ

1. **Communications:** Неясно, существует ли таблица `communications`. Если нет, нужно либо создать, либо убрать из запросов.

2. **user_id в calc приложении:** ❌ `window.user_id` НЕ установлен в `calc.blade.php`. Нужно добавить:
   ```php
   <script>
       window.user_id = {{ auth()->id() ?? 'null' }};
       window.showNoty = true; // Для использования noty уведомлений
   </script>
   ```
   
   **Важно:** Проверить, требуется ли авторизация для доступа к `/calc`. Если да, добавить middleware:
   ```php
   Route::middleware(['web', 'auth'])->group(function () {
       Route::get('/calc/{any?}', function ($any = null) {
           return view('calc');
       })->where('any', '^(?!api|storage|build|frontend|assets|logs|admin|calc-assets).*')->name('calc');
   });
   ```

3. **CORS:** Убедиться, что CORS настроен правильно, если calc приложение работает на другом домене.

4. **Сессии:** Если используется session-based auth, нужно убедиться, что сессии работают правильно.

5. **Проверка прав:** Все методы должны проверять, что пользователь имеет право на доступ к данным.

