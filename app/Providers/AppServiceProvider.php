<?php

namespace App\Providers;

use App\Http\Requests\StoreContactRequest;
use App\Media\TransactionalFileAdder;
use App\Models\Catalog;
use App\Models\CatalogMedia as Media;
use App\Models\Category;
use App\Models\Page;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Reference;
use App\Models\Role;
use App\Models\User;
use App\Observers\PublicContentCacheObserver;
use App\Observers\PublicContentObserver;
use App\Observers\RoleObserver;
use App\Observers\SlugHistoryObserver;
use App\Policies\PagePolicy;
use App\Policies\PermissionPolicy;
use App\Policies\RolePolicy;
use App\Policies\UserPolicy;
use App\Services\CatalogIdentityService;
use App\Services\ResponsiveImageService;
use App\Settings\GeneralSettings;
use App\View\Composers\ErrorPageComposer;
use App\View\Composers\PublicSiteComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Spatie\MediaLibrary\MediaCollections\Events\MediaHasBeenAddedEvent;
use Spatie\MediaLibrary\MediaCollections\FileAdder;
use Spatie\Permission\PermissionRegistrar;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FileAdder::class, TransactionalFileAdder::class);
    }

    public function boot(): void
    {
        View::composer('errors::layout', ErrorPageComposer::class);
        View::composer('errors.layout', ErrorPageComposer::class);
        Event::listen(MediaHasBeenAddedEvent::class, function (MediaHasBeenAddedEvent $event): void {
            app(CatalogIdentityService::class)->recordChecksum($event->media);
            if (! config('media-library.defer_import_conversions', false)) {
                DB::afterCommit(fn () => app(ResponsiveImageService::class)->prepareMedia($event->media));
            }
        });
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(Permission::class, PermissionPolicy::class);
        Gate::policy(Page::class, PagePolicy::class);
        View::composer(['home.index', 'contact.index', 'page.show', 'product.index', 'product.show', 'category.show', 'catalog.index', 'catalog.show', 'reference.index'], PublicSiteComposer::class);
        RateLimiter::for('catalog-view', fn (Request $request): Limit => Limit::perMinute(30)->by('pages:'.$request->ip()));
        RateLimiter::for('catalog-document', function (Request $request): array {
            $mode = $request->route('mode');
            $maximum = match ($mode) {
                'download' => 8,'print' => 5,'full' => 12,default => 60
            };

            return [Limit::perMinute(80)->by('all:'.$request->ip()), Limit::perMinute($maximum)->by($mode.':'.$request->ip())];
        });
        RateLimiter::for('contact', fn (Request $request): Limit => Limit::perMinute(3)
            ->by($request->ip())
            ->response(fn (Request $request, array $headers): Response => response()->view('contact.index', [
                'title' => 'İletişim | '.app(GeneralSettings::class)->site_name,
                'formError' => 'Çok fazla deneme yaptınız. Lütfen bir dakika sonra tekrar deneyin.',
                'formInput' => StoreContactRequest::displayInput($request),
                'quoteProduct' => $request->integer('product_id') > 0
                    ? Product::publiclyVisible()->find($request->integer('product_id'))
                    : null,
            ], 429, $headers)));
        foreach ([Product::class, Category::class, Page::class] as $model) {
            $model::observe(SlugHistoryObserver::class);
        }
        foreach ([Product::class, Category::class, Page::class, Catalog::class, Reference::class, Media::class] as $model) {
            $model::observe(PublicContentCacheObserver::class);
        }
        Role::observe(RoleObserver::class);
        Catalog::observe(PublicContentObserver::class);
        Reference::observe(PublicContentObserver::class);

        Gate::before(function (User $user, string $ability, array $arguments): ?bool {
            $record = $arguments[0] ?? null;

            if ($record instanceof Role && $record->name === User::SUPER_ADMIN && $record->guard_name === 'web' && in_array($ability, ['delete', 'forceDelete'], true)) {
                return false;
            }

            if ($record instanceof User && in_array($ability, ['delete', 'forceDelete'], true) && $record->isLastSuperAdmin()) {
                return false;
            }

            if ($record instanceof Product || $record instanceof Category) {
                if ((in_array($ability, ['forceDelete', 'restore'], true) && ! $record->trashed()) || (in_array($ability, ['update', 'delete'], true) && $record->trashed())) {
                    return false;
                }
                if ($ability === 'forceDelete' && $record instanceof Category && $record->children()->withTrashed()->exists()) {
                    return false;
                }
            }
            if ($user->hasRole(User::SUPER_ADMIN, 'web')) {
                return true;
            }

            if (in_array($ability, ['users.assignRoles', 'roles.assignPermissions'], true)) {
                return false;
            }

            return null;
        });

        app(PermissionRegistrar::class)->registerPermissions(Gate::getFacadeRoot());
    }
}
