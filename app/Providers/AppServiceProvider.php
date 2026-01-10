<?php

namespace App\Providers;

use App\Models\Client;
use App\Models\Color;
use App\Models\Estimate;
use App\Models\Group;
use App\Models\Manufacturer;
use App\Models\Material;
use App\Models\PersonalAccessToken;
use App\Models\Sketch;
use App\Models\Texture;
use App\Models\TypeOfWork;
use App\Policies\ClientPolicy;
use App\Policies\ColorPolicy;
use App\Policies\EstimatePolicy;
use App\Policies\GroupPolicy;
use App\Policies\ManufacturerPolicy;
use App\Policies\MaterialPolicy;
use App\Policies\SketchPolicy;
use App\Policies\TexturePolicy;
use App\Policies\TypeOfWorkPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Material::class => MaterialPolicy::class,
        TypeOfWork::class => TypeOfWorkPolicy::class,
        Texture::class => TexturePolicy::class,
        Manufacturer::class => ManufacturerPolicy::class,
        Color::class => ColorPolicy::class,
        Group::class => GroupPolicy::class,
        Sketch::class => SketchPolicy::class,
        Estimate::class => EstimatePolicy::class,
        Client::class => ClientPolicy::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Используем кастомную модель PersonalAccessToken
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);
        
        // Регистрируем Policies
        foreach ($this->policies as $model => $policy) {
            Gate::policy($model, $policy);
        }
    }
}
