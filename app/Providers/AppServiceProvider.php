<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Group;
use App\Models\Item;
use App\Models\LegalText;
use App\Models\LendingRequest;
use App\Models\Place;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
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
        // The subject types of the activity log, which outlive renamed classes
        Relation::morphMap([
            'item' => Item::class,
            'lending' => LendingRequest::class,
            'group' => Group::class,
            'place' => Place::class,
            'category' => Category::class,
            'legal_text' => LegalText::class,
            'user' => User::class,
        ]);

        // Register a gate for every action in config/permissions.php, e.g. "items.create"
        foreach (config('permissions') as $subject => $actions) {
            foreach (array_keys($actions) as $action) {
                $permission = $subject.'.'.$action;
                Gate::define($permission, fn (User $user): bool => $user->hasPermission($permission));
            }
        }

        // tc-lib-pdf ships no fonts at all - it only reads the definition
        // files its util/convert.php produces, and finds them either next to
        // its own source or through this constant. See resources/fonts/README.md.
        if (! defined('K_PATH_FONTS')) {
            define('K_PATH_FONTS', resource_path('fonts'));
        }

        // PHP only defines IMAGETYPE_SWC when it was built with zlib support,
        // but tc-lib-pdf-image lists it unconditionally in Import::LOSSLESS,
        // so on a build without it every image the PDF draws dies on an
        // undefined constant. 13 is PHP's own IMAGE_FILETYPE_SWC value.
        if (! defined('IMAGETYPE_SWC')) {
            define('IMAGETYPE_SWC', 13);
        }
    }
}
