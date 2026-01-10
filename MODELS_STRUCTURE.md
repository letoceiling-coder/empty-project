# СТРУКТУРА МОДЕЛЕЙ LARAVEL

## ОСНОВНЫЕ МОДЕЛИ И СВЯЗИ

### 1. СПРАВОЧНИКИ

#### Unit - Единицы измерения
```php
class Unit extends Model
{
    use HasFactory, SoftDeletes;
    
    protected $fillable = ['name', 'short_name'];
    
    // Связи
    public function typesOfWork() {
        return $this->hasMany(TypeOfWork::class);
    }
    
    public function estimateItems() {
        return $this->hasMany(EstimateItem::class);
    }
}
```

#### Kind - Виды
```php
class Kind extends Model
{
    use HasFactory;
    
    protected $fillable = ['name', 'meaning'];
    
    // Связи
    public function typesOfWork() {
        return $this->hasMany(TypeOfWork::class);
    }
    
    public function estimateItems() {
        return $this->hasMany(EstimateItem::class);
    }
}
```

#### Group - Группы
```php
class Group extends Model
{
    use HasFactory, SoftDeletes;
    
    protected $fillable = ['user_id', 'name', 'order'];
    
    // Связи
    public function user() {
        return $this->belongsTo(User::class);
    }
    
    public function typesOfWork() {
        return $this->hasMany(TypeOfWork::class);
    }
    
    // Scope методы для прав доступа
    public function scopeForUser($query, $userId) {
        return $query->where(function($q) use ($userId) {
            $q->where('user_id', $userId)->orWhereNull('user_id');
        });
    }
    
    public function scopeGlobal($query) {
        return $query->whereNull('user_id');
    }
    
    public function scopePersonal($query, $userId) {
        return $query->where('user_id', $userId);
    }
    
    // Проверка прав
    public function isGlobal() {
        return is_null($this->user_id);
    }
    
    public function belongsToUser($userId) {
        return $this->user_id == $userId;
    }
    
    public function canEdit($userId) {
        return $this->user_id == $userId;
    }
}
```

#### Texture - Текстуры
```php
class Texture extends Model
{
    use HasFactory, SoftDeletes;
    
    protected $fillable = ['user_id', 'title', 'slug', 'description', 'order', 'active'];
    
    // Связи
    public function user() {
        return $this->belongsTo(User::class);
    }
    
    public function manufacturers() {
        return $this->belongsToMany(Manufacturer::class, 'manufacturer_texture');
    }
    
    public function materials() {
        return $this->hasMany(Material::class);
    }
    
    public function sketches() {
        return $this->hasMany(Sketch::class);
    }
    
    // Scope методы для прав доступа
    public function scopeForUser($query, $userId) {
        return $query->where(function($q) use ($userId) {
            $q->where('user_id', $userId)->orWhereNull('user_id');
        });
    }
    
    public function scopeGlobal($query) {
        return $query->whereNull('user_id');
    }
    
    public function scopePersonal($query, $userId) {
        return $query->where('user_id', $userId);
    }
    
    // Проверка прав
    public function isGlobal() {
        return is_null($this->user_id);
    }
    
    public function belongsToUser($userId) {
        return $this->user_id == $userId;
    }
    
    public function canEdit($userId) {
        return $this->user_id == $userId;
    }
}
```

#### Manufacturer - Производители
```php
class Manufacturer extends Model
{
    use HasFactory, SoftDeletes;
    
    protected $fillable = ['user_id', 'name', 'slug', 'description', 'logo', 'active'];
    
    // Связи
    public function user() {
        return $this->belongsTo(User::class);
    }
    
    public function textures() {
        return $this->belongsToMany(Texture::class, 'manufacturer_texture');
    }
    
    public function materials() {
        return $this->hasMany(Material::class);
    }
    
    public function sketches() {
        return $this->hasMany(Sketch::class);
    }
    
    // Scope методы для прав доступа
    public function scopeForUser($query, $userId) {
        return $query->where(function($q) use ($userId) {
            $q->where('user_id', $userId)->orWhereNull('user_id');
        });
    }
    
    public function scopeGlobal($query) {
        return $query->whereNull('user_id');
    }
    
    public function scopePersonal($query, $userId) {
        return $query->where('user_id', $userId);
    }
    
    // Проверка прав
    public function isGlobal() {
        return is_null($this->user_id);
    }
    
    public function belongsToUser($userId) {
        return $this->user_id == $userId;
    }
    
    public function canEdit($userId) {
        return $this->user_id == $userId;
    }
}
```

#### Color - Цвета
```php
class Color extends Model
{
    use HasFactory;
    
    protected $fillable = ['user_id', 'name', 'hex', 'rgb', 'order', 'active'];
    
    // Связи
    public function user() {
        return $this->belongsTo(User::class);
    }
    
    public function materials() {
        return $this->hasMany(Material::class);
    }
    
    public function sketches() {
        return $this->hasMany(Sketch::class);
    }
    
    // Scope методы для прав доступа
    public function scopeForUser($query, $userId) {
        return $query->where(function($q) use ($userId) {
            $q->where('user_id', $userId)->orWhereNull('user_id');
        });
    }
    
    public function scopeGlobal($query) {
        return $query->whereNull('user_id');
    }
    
    public function scopePersonal($query, $userId) {
        return $query->where('user_id', $userId);
    }
    
    // Проверка прав
    public function isGlobal() {
        return is_null($this->user_id);
    }
    
    public function belongsToUser($userId) {
        return $this->user_id == $userId;
    }
    
    public function canEdit($userId) {
        return $this->user_id == $userId;
    }
}
```

#### Material - Материалы
```php
class Material extends Model
{
    use HasFactory, SoftDeletes;
    
    protected $fillable = [
        'user_id', 'texture_id', 'manufacturer_id', 'color_id', 'width',
        'name', 'price', 'price_dealer', 'price_montage', 'active'
    ];
    
    protected $casts = [
        'price' => 'decimal:2',
        'price_dealer' => 'decimal:2',
        'price_montage' => 'decimal:2',
    ];
    
    // Связи
    public function user() {
        return $this->belongsTo(User::class);
    }
    
    public function texture() {
        return $this->belongsTo(Texture::class);
    }
    
    public function manufacturer() {
        return $this->belongsTo(Manufacturer::class);
    }
    
    public function color() {
        return $this->belongsTo(Color::class);
    }
    
    public function sketches() {
        return $this->hasMany(Sketch::class);
    }
    
    public function estimateItems() {
        return $this->hasMany(EstimateItem::class);
    }
    
    // Scope методы для прав доступа
    public function scopeForUser($query, $userId) {
        return $query->where(function($q) use ($userId) {
            $q->where('user_id', $userId)->orWhereNull('user_id');
        });
    }
    
    public function scopeGlobal($query) {
        return $query->whereNull('user_id');
    }
    
    public function scopePersonal($query, $userId) {
        return $query->where('user_id', $userId);
    }
    
    // Проверка прав
    public function isGlobal() {
        return is_null($this->user_id);
    }
    
    public function belongsToUser($userId) {
        return $this->user_id == $userId;
    }
    
    public function canEdit($userId) {
        return $this->user_id == $userId;
    }
    
    // Получить цену для конкретного пользователя (приоритет личных цен)
    public static function getForUser($textureId, $manufacturerId, $colorId, $width, $userId) {
        // Сначала ищем личный материал
        $personal = static::where('user_id', $userId)
            ->where('texture_id', $textureId)
            ->where('manufacturer_id', $manufacturerId)
            ->where('color_id', $colorId)
            ->where('width', $width)
            ->first();
        
        if ($personal) {
            return $personal;
        }
        
        // Если личного нет, возвращаем общий
        return static::whereNull('user_id')
            ->where('texture_id', $textureId)
            ->where('manufacturer_id', $manufacturerId)
            ->where('color_id', $colorId)
            ->where('width', $width)
            ->first();
    }
}
```

#### TypeOfWork - Типы работ
```php
class TypeOfWork extends Model
{
    use HasFactory, SoftDeletes;
    
    protected $fillable = [
        'user_id', 'name', 'group_id', 'kind_id', 'unit_id',
        'price', 'price_dealer', 'price_montage',
        'description', 'order', 'active'
    ];
    
    protected $casts = [
        'price' => 'decimal:2',
        'price_dealer' => 'decimal:2',
        'price_montage' => 'decimal:2',
    ];
    
    // Связи
    public function user() {
        return $this->belongsTo(User::class);
    }
    
    public function group() {
        return $this->belongsTo(Group::class);
    }
    
    public function kind() {
        return $this->belongsTo(Kind::class);
    }
    
    public function unit() {
        return $this->belongsTo(Unit::class);
    }
    
    public function estimateItems() {
        return $this->hasMany(EstimateItem::class);
    }
    
    // Scope методы для прав доступа
    public function scopeForUser($query, $userId) {
        return $query->where(function($q) use ($userId) {
            $q->where('user_id', $userId)->orWhereNull('user_id');
        });
    }
    
    public function scopeGlobal($query) {
        return $query->whereNull('user_id');
    }
    
    public function scopePersonal($query, $userId) {
        return $query->where('user_id', $userId);
    }
    
    // Проверка прав
    public function isGlobal() {
        return is_null($this->user_id);
    }
    
    public function belongsToUser($userId) {
        return $this->user_id == $userId;
    }
    
    public function canEdit($userId) {
        return $this->user_id == $userId;
    }
    
    // Получить работу для конкретного пользователя (приоритет личных)
    public static function getForUser($name, $groupId, $kindId, $userId) {
        // Сначала ищем личную работу
        $personal = static::where('user_id', $userId)
            ->where('name', $name)
            ->where('group_id', $groupId)
            ->where('kind_id', $kindId)
            ->first();
        
        if ($personal) {
            return $personal;
        }
        
        // Если личной нет, возвращаем общую
        return static::whereNull('user_id')
            ->where('name', $name)
            ->where('group_id', $groupId)
            ->where('kind_id', $kindId)
            ->first();
    }
}
```

### 2. КЛИЕНТЫ

#### Client - Клиенты
```php
class Client extends Model
{
    use HasFactory, SoftDeletes;
    
    protected $fillable = ['user_id', 'name', 'phone', 'email', 'notes'];
    
    // Связи
    public function user() {
        return $this->belongsTo(User::class);
    }
    
    public function addresses() {
        return $this->hasMany(ClientAddress::class);
    }
    
    public function sketches() {
        return $this->hasMany(Sketch::class);
    }
    
    public function estimates() {
        return $this->hasMany(Estimate::class);
    }
}
```

#### ClientAddress - Адреса клиентов
```php
class ClientAddress extends Model
{
    use HasFactory, SoftDeletes;
    
    protected $fillable = [
        'client_id', 'user_id', 'address', 'city', 'postal_code',
        'latitude', 'longitude', 'notes', 'is_default'
    ];
    
    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'is_default' => 'boolean',
    ];
    
    // Связи
    public function client() {
        return $this->belongsTo(Client::class);
    }
    
    public function user() {
        return $this->belongsTo(User::class);
    }
    
    public function rooms() {
        return $this->hasMany(Room::class);
    }
    
    public function sketches() {
        return $this->hasMany(Sketch::class);
    }
}
```

#### Room - Помещения
```php
class Room extends Model
{
    use HasFactory, SoftDeletes;
    
    protected $fillable = ['client_address_id', 'user_id', 'name', 'description'];
    
    // Связи
    public function clientAddress() {
        return $this->belongsTo(ClientAddress::class);
    }
    
    public function user() {
        return $this->belongsTo(User::class);
    }
    
    public function sketches() {
        return $this->hasMany(Sketch::class);
    }
}
```

### 3. ЧЕРТЕЖИ

#### Sketch - Основная модель чертежа
```php
class Sketch extends Model
{
    use HasFactory, SoftDeletes;
    
    protected $fillable = [
        'user_id', 'client_id', 'client_address_id', 'room_id',
        'texture_id', 'manufacturer_id', 'color_id', 'material_id',
        'title', 'calc_id', 'status',
        'room_area', 'perimeter', 'perimeter_shrink', 'angles_count',
        'width_final',
        'sq_polotna', 'square_obrezkov', 'p_usadki_final', 'angle_final',
        'curvilinear_length', 'inner_cutout_length', 'seam', 'seam_length', 'seam_length_shrunk',
        'drawing_data', 'polotna_data', 'cuts_json', 'lines_length', 'optimized_data',
        'notes'
    ];
    
    protected $casts = [
        'room_area' => 'decimal:2',
        'perimeter' => 'decimal:2',
        'perimeter_shrink' => 'decimal:2',
        'sq_polotna' => 'decimal:2',
        'square_obrezkov' => 'decimal:2',
        'p_usadki_final' => 'decimal:3',
        'angle_final' => 'decimal:2',
        'curvilinear_length' => 'decimal:2',
        'inner_cutout_length' => 'decimal:2',
        'seam_length' => 'decimal:2',
        'seam_length_shrunk' => 'decimal:2',
        'seam' => 'boolean',
        'drawing_data' => 'array',
        'polotna_data' => 'array',
        'cuts_json' => 'array',
        'lines_length' => 'array',
        'optimized_data' => 'array',
    ];
    
    // Связи
    public function user() {
        return $this->belongsTo(User::class);
    }
    
    public function client() {
        return $this->belongsTo(Client::class);
    }
    
    public function clientAddress() {
        return $this->belongsTo(ClientAddress::class);
    }
    
    public function room() {
        return $this->belongsTo(Room::class);
    }
    
    public function texture() {
        return $this->belongsTo(Texture::class);
    }
    
    public function manufacturer() {
        return $this->belongsTo(Manufacturer::class);
    }
    
    public function color() {
        return $this->belongsTo(Color::class);
    }
    
    public function material() {
        return $this->belongsTo(Material::class);
    }
    
    // Геометрические элементы
    public function walls() {
        return $this->hasMany(SketchWall::class);
    }
    
    public function diagonals() {
        return $this->hasMany(SketchDiagonal::class);
    }
    
    public function vertices() {
        return $this->hasMany(SketchVertex::class);
    }
    
    public function innerCutouts() {
        return $this->hasMany(SketchInnerCutout::class);
    }
    
    public function lighting() {
        return $this->hasMany(SketchLighting::class);
    }
    
    public function canvas() {
        return $this->hasMany(SketchCanvas::class);
    }
    
    public function seams() {
        return $this->hasMany(SketchSeam::class);
    }
    
    // Изображения
    public function images() {
        return $this->hasMany(Media::class)->whereNotNull('sketch_id');
    }
    
    // Смета
    public function estimate() {
        return $this->hasOne(Estimate::class);
    }
    
    // Accessors
    public function getDrawingDataAttribute($value) {
        return is_string($value) ? json_decode($value, true) : $value;
    }
    
    // Scopes
    public function scopeByUser($query, $userId) {
        return $query->where('user_id', $userId);
    }
    
    public function scopeByClient($query, $clientId) {
        return $query->where('client_id', $clientId);
    }
    
    public function scopeCompleted($query) {
        return $query->where('status', 'completed');
    }
}
```

#### SketchWall, SketchDiagonal, SketchVertex, etc. - Геометрические элементы
```php
class SketchWall extends Model
{
    use HasFactory;
    
    protected $fillable = ['sketch_id', 'geometry_data', 'length', 'order', 'name'];
    
    protected $casts = [
        'geometry_data' => 'array',
        'length' => 'decimal:2',
    ];
    
    public function sketch() {
        return $this->belongsTo(Sketch::class);
    }
}

// Аналогично для SketchDiagonal, SketchVertex, SketchInnerCutout, 
// SketchLighting, SketchCanvas, SketchSeam
```

### 4. СМЕТЫ

#### Estimate - Смета
```php
class Estimate extends Model
{
    use HasFactory, SoftDeletes;
    
    protected $fillable = [
        'sketch_id', 'user_id', 'client_id',
        'title', 'description',
        'total_client', 'total_dealer', 'total_montage',
        'status', 'date', 'valid_until', 'notes'
    ];
    
    protected $casts = [
        'total_client' => 'decimal:2',
        'total_dealer' => 'decimal:2',
        'total_montage' => 'decimal:2',
        'date' => 'date',
        'valid_until' => 'date',
    ];
    
    // Связи
    public function sketch() {
        return $this->belongsTo(Sketch::class);
    }
    
    public function user() {
        return $this->belongsTo(User::class);
    }
    
    public function client() {
        return $this->belongsTo(Client::class);
    }
    
    public function items() {
        return $this->hasMany(EstimateItem::class)->orderBy('order');
    }
    
    // Методы
    public function calculateTotals() {
        $this->total_client = $this->items()->sum('total_client');
        $this->total_dealer = $this->items()->sum('total_dealer');
        $this->total_montage = $this->items()->sum('total_montage');
        $this->save();
    }
    
    // Scopes
    public function scopeByClient($query, $clientId) {
        return $query->where('client_id', $clientId);
    }
    
    public function scopeByStatus($query, $status) {
        return $query->where('status', $status);
    }
}
```

#### EstimateItem - Позиция сметы
```php
class EstimateItem extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'estimate_id', 'type_of_work_id', 'material_id', 'kind_id', 'unit_id',
        'name', 'quantity', 'price_client', 'price_dealer', 'price_montage',
        'total_client', 'total_dealer', 'total_montage', 'order', 'notes'
    ];
    
    protected $casts = [
        'quantity' => 'decimal:3',
        'price_client' => 'decimal:2',
        'price_dealer' => 'decimal:2',
        'price_montage' => 'decimal:2',
        'total_client' => 'decimal:2',
        'total_dealer' => 'decimal:2',
        'total_montage' => 'decimal:2',
    ];
    
    // Связи
    public function estimate() {
        return $this->belongsTo(Estimate::class);
    }
    
    public function typeOfWork() {
        return $this->belongsTo(TypeOfWork::class);
    }
    
    public function material() {
        return $this->belongsTo(Material::class);
    }
    
    public function kind() {
        return $this->belongsTo(Kind::class);
    }
    
    public function unit() {
        return $this->belongsTo(Unit::class);
    }
    
    // Методы
    public function calculateTotals() {
        $this->total_client = $this->quantity * $this->price_client;
        if ($this->price_dealer) {
            $this->total_dealer = $this->quantity * $this->price_dealer;
        }
        if ($this->price_montage) {
            $this->total_montage = $this->quantity * $this->price_montage;
        }
        $this->save();
    }
    
    // Events
    protected static function booted() {
        static::saving(function ($item) {
            $item->calculateTotals();
        });
    }
}
```

### 5. МОДИФИКАЦИЯ СУЩЕСТВУЮЩИХ МОДЕЛЕЙ

#### User - Добавить связи
```php
// В существующую модель User добавить:

public function clients() {
    return $this->hasMany(Client::class);
}

public function sketches() {
    return $this->hasMany(Sketch::class);
}

public function estimates() {
    return $this->hasMany(Estimate::class);
}

public function clientAddresses() {
    return $this->hasMany(ClientAddress::class);
}

public function rooms() {
    return $this->hasMany(Room::class);
}
```

#### Media - Добавить связь с чертежами
```php
// В существующую модель Media добавить:

public function sketch() {
    return $this->belongsTo(Sketch::class);
}
```

## РЕКОМЕНДАЦИИ ПО ИСПОЛЬЗОВАНИЮ

### Работа с правами доступа и персональными данными

#### Получение доступных данных для пользователя (общие + свои)

```php
// Получить все материалы доступные пользователю (общие + свои)
$userId = auth()->id();
$materials = Material::forUser($userId)
    ->with(['texture', 'manufacturer', 'color'])
    ->where('active', true)
    ->get();

// Получить только общие материалы
$globalMaterials = Material::global()->where('active', true)->get();

// Получить только личные материалы пользователя
$personalMaterials = Material::personal($userId)->where('active', true)->get();

// Аналогично для других справочников
$textures = Texture::forUser($userId)->where('active', true)->get();
$manufacturers = Manufacturer::forUser($userId)->where('active', true)->get();
$typesOfWork = TypeOfWork::forUser($userId)->where('active', true)->get();
```

#### Создание личных данных

```php
// Пользователь создает свою текстуру
$texture = Texture::create([
    'user_id' => auth()->id(), // Важно! Устанавливается автоматически
    'title' => 'Моя особая текстура',
    'slug' => 'my-special-texture',
    'active' => true,
]);

// Пользователь создает материал с своими ценами
$material = Material::create([
    'user_id' => auth()->id(), // Личный материал
    'texture_id' => $texture->id, // Может быть общая или личная текстура
    'manufacturer_id' => $manufacturerId,
    'color_id' => $colorId,
    'width' => 320,
    'name' => 'Мой материал',
    'price' => 150.00, // Цена для клиента
    'price_dealer' => 140.00, // Цена для дилера
    'price_montage' => 130.00, // Цена для монтажника
]);

// Пользователь создает свою работу/услугу
$typeOfWork = TypeOfWork::create([
    'user_id' => auth()->id(), // Личная работа
    'name' => 'Особая услуга',
    'group_id' => $groupId,
    'kind_id' => 1, // Материалы
    'unit_id' => 1, // м²
    'price' => 200.00,
    'price_dealer' => 180.00,
    'price_montage' => 160.00,
]);
```

#### Проверка прав доступа при редактировании

```php
// В контроллере или Request
public function update(Request $request, Material $material) {
    $user = auth()->user();
    
    // Проверка прав
    if (!$material->canEdit($user->id)) {
        abort(403, 'Вы можете редактировать только свои материалы');
    }
    
    // Или
    if ($material->isGlobal() && !$user->hasRole('admin')) {
        abort(403, 'Общие материалы может редактировать только администратор');
    }
    
    $material->update($request->validated());
}
```

#### Получение материала/работы с учетом приоритета (личные > общие)

```php
// Получить материал с приоритетом личных цен
$material = Material::getForUser(
    $textureId,
    $manufacturerId,
    $colorId,
    $width,
    auth()->id()
);

// Если есть личный - вернется личный, иначе общий
// При формировании сметы использовать этот метод

// Аналогично для работ
$typeOfWork = TypeOfWork::getForUser(
    $name,
    $groupId,
    $kindId,
    auth()->id()
);
```

#### Использование в контроллерах

```php
class MaterialController extends Controller
{
    public function index() {
        $materials = Material::forUser(auth()->id())
            ->with(['texture', 'manufacturer', 'color'])
            ->where('active', true)
            ->orderBy('created_at', 'desc')
            ->paginate(20);
        
        return response()->json($materials);
    }
    
    public function store(MaterialRequest $request) {
        // Автоматически устанавливаем user_id текущего пользователя
        $material = Material::create(
            array_merge($request->validated(), [
                'user_id' => auth()->id()
            ])
        );
        
        return response()->json($material, 201);
    }
    
    public function update(MaterialRequest $request, Material $material) {
        // Проверка прав
        if (!$material->canEdit(auth()->id())) {
            abort(403, 'Доступ запрещен');
        }
        
        $material->update($request->validated());
        
        return response()->json($material);
    }
    
    public function destroy(Material $material) {
        // Проверка прав
        if (!$material->canEdit(auth()->id())) {
            abort(403, 'Доступ запрещен');
        }
        
        $material->delete();
        
        return response()->noContent();
    }
}
```

#### Middleware для автоматической проверки прав

```php
// app/Http/Middleware/CheckResourceOwnership.php
class CheckResourceOwnership
{
    public function handle($request, Closure $next, $model) {
        $resource = $model::findOrFail($request->route('material'));
        
        if (!$resource->canEdit(auth()->id())) {
            abort(403, 'Доступ запрещен');
        }
        
        return $next($request);
    }
}

// В routes
Route::put('materials/{material}', [MaterialController::class, 'update'])
    ->middleware('check.ownership:Material');
```

### Загрузка данных с отношениями (Eager Loading)
```php
// Получить чертеж со всеми данными
$sketch = Sketch::with([
    'user',
    'client',
    'clientAddress',
    'room',
    'texture',
    'manufacturer',
    'color',
    'material',
    'walls',
    'diagonals',
    'vertices',
    'innerCutouts',
    'lighting',
    'canvas',
    'seams',
    'images',
    'estimate.items.typeOfWork',
    'estimate.items.material',
    'estimate.items.kind',
    'estimate.items.unit'
])->find($id);
```

### Создание чертежа с геометрией
```php
$sketch = Sketch::create([
    'user_id' => auth()->id(),
    'client_id' => $clientId,
    'room_id' => $roomId,
    'texture_id' => $textureId,
    'manufacturer_id' => $manufacturerId,
    'color_id' => $colorId,
    'room_area' => 15.5,
    'perimeter' => 16.2,
    'drawing_data' => $drawingDataJson, // Автоматически преобразуется в JSON
]);

// Добавить геометрические элементы
$sketch->walls()->createMany($wallsData);
$sketch->diagonals()->createMany($diagonalsData);
```

### Генерация сметы из чертежа (с учетом прав пользователя)
```php
$sketch = Sketch::with(['material', 'texture', 'manufacturer', 'color'])->find($sketchId);
$userId = $sketch->user_id;

$estimate = Estimate::create([
    'sketch_id' => $sketch->id,
    'user_id' => $userId,
    'client_id' => $sketch->client_id,
    'status' => 'draft',
]);

$order = 1;

// Добавить позиции материалов из данных чертежа
foreach ($sketch->optimized_data['goods_and_jobs']['goods'] ?? [] as $good) {
    // Получить материал с приоритетом личных цен
    $material = Material::getForUser(
        $sketch->texture_id,
        $sketch->manufacturer_id,
        $sketch->color_id,
        $good['width'] ?? $sketch->width_final,
        $userId
    );
    
    if ($material) {
        EstimateItem::create([
            'estimate_id' => $estimate->id,
            'material_id' => $material->id,
            'kind_id' => 1, // Материалы
            'unit_id' => 1, // м²
            'name' => $material->name ?? 'Материал',
            'quantity' => $good['count'],
            'price_client' => $material->price,
            'price_dealer' => $material->price_dealer,
            'price_montage' => $material->price_montage,
            'order' => $order++
        ]);
    }
}

// Добавить позиции работ из данных чертежа
foreach ($sketch->optimized_data['goods_and_jobs']['jobs'] ?? [] as $job) {
    // Получить работу с приоритетом личных цен
    $typeOfWork = TypeOfWork::forUser($userId)
        ->where('id', $job['id'])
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
            'order' => $order++
        ]);
    }
}

// Пересчитать итоги
$estimate->calculateTotals();
```

