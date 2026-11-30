<?php

use Illuminate\Support\Facades\Route;

$availableLanguages = Config::get('app.available_locales');
$lang = Request::getPreferredLanguage($availableLanguages);
if ($lang) Config::set('app.locale', $lang);

Route::group(['middleware'=>['auth']], function() {
    Route::get('/', function() {
        return redirect()->route('items-index');
    })->name('home');

    Route::get('/inventory/items', \App\Livewire\Inventory\Items\ItemsIndex::class)->name('items-index');
    Route::get('/inventory/items/retired', \App\Livewire\Inventory\Items\ItemsRetired::class)->name('items-retired');
    Route::get('/inventory/items/add', \App\Livewire\Inventory\Items\ItemsAdd::class)->name('items-add')->can('items.create');
    Route::get('/inventory/items/{id}/view', \App\Livewire\Inventory\Items\ItemsView::class)->name('items-view');
    Route::get('/inventory/items/{id}/edit', \App\Livewire\Inventory\Items\ItemsEdit::class)->name('items-edit')->can('items.update');
    Route::get('/inventory/items/{id}/lendings', \App\Livewire\Inventory\Items\ConfirmedLendings::class)->name('items-lendings');

    Route::get('/inventory/groups', \App\Livewire\Inventory\Groups\GroupsIndex::class)->name('groups-index');
    Route::get('/inventory/groups/add', \App\Livewire\Inventory\Groups\GroupsAdd::class)->name('groups-add')->can('groups.create');
    Route::get('/inventory/groups/{id}/view', \App\Livewire\Inventory\Groups\GroupsView::class)->name('groups-view');
    Route::get('/inventory/groups/{id}/edit', \App\Livewire\Inventory\Groups\GroupsEdit::class)->name('groups-edit')->can('groups.update');

    Route::get('/inventory/places', \App\Livewire\Inventory\Places\PlacesIndex::class)->name('places-index');
    Route::get('/inventory/places/add', \App\Livewire\Inventory\Places\PlacesAdd::class)->name('places-add')->can('places.create');
    Route::get('/inventory/places/{id}/view', \App\Livewire\Inventory\Places\PlacesView::class)->name('places-view');
    Route::get('/inventory/places/{id}/edit', \App\Livewire\Inventory\Places\PlacesEdit::class)->name('places-edit')->can('places.update');

    Route::get('/inventory/categories', \App\Livewire\Inventory\Categories\CategoriesIndex::class)->name('categories-index');
    Route::get('/inventory/categories/add', \App\Livewire\Inventory\Categories\CategoriesAdd::class)->name('categories-add')->can('categories.create');
    Route::get('/inventory/categories/{id}/edit', \App\Livewire\Inventory\Categories\CategoriesEdit::class)->name('categories-edit')->can('categories.update');

    Route::get('/inventory/mass-actions', \App\Livewire\Inventory\MassActions::class)->name('mass-actions')->can('items.mass-actions');
    Route::get('/inventory/technical-inspection', \App\Livewire\Inventory\TechnicalInspection::class)->name('technical-inspection')->can('items.technical-inspection');
    Route::get('/inventory/export', \App\Livewire\Inventory\Export::class)->name('export')->can('items.export');

    Route::get('/lending/my', \App\Livewire\Lending\MyApplications::class)->name('lending-my');
    Route::get('/lending/my/past', \App\Livewire\Lending\LendingsMyPast::class)->name('lending-my-past');
    Route::get('/lending/current', \App\Livewire\Lending\AllApplications::class)->name('lending-all')->can('lendings.view-managed');
    Route::get('/lending/past', \App\Livewire\Lending\LendingsPast::class)->name('lending-past')->can('lendings.view-managed');
    Route::get('/lending/new', \App\Livewire\Lending\NewApplication::class)->name('lending-new');
    Route::get('/lending/{id}', \App\Livewire\Lending\LendingsView::class)->name('lending-view');
    Route::get('/lending/{id}/edit', \App\Livewire\Lending\LendingsEdit::class)->name('lending-edit')->can('lendings.update');
    Route::get('/lending/{id}/edit-items', \App\Livewire\Lending\LendingsEditItems::class)->name('lending-edit-items')->can('lendings.update-items');

    Route::get('/cart/add/{id}', [CartController::class, 'addToCart']);
    Route::get('/cart/remove/{id}', [CartController::class, 'removeFromCart']);
    Route::get('/cart/clear', [CartController::class, 'clearCart']);

    Route::get('/stocktaking', \App\Livewire\Stocktaking\StocktakingIndex::class)->name('stocktaking')->can('items.stocktaking');

    Route::get('/legal/edit', \App\Livewire\Legal\Edit::class)->name('legal.edit')->can('legal.update');
});

Route::get('/imprint', \App\Livewire\Legal\Imprint::class)->name('imprint');
Route::get('/privacy', \App\Livewire\Legal\Privacy::class)->name('privacy');
Route::get('/accessibility', \App\Livewire\Legal\Accessibility::class)->name('accessibility');

Route::get('/lending-regulations', function() {
    return redirect(config('app.lending_regulations_url'));
})->name('lending-regulations');

Route::get('/documentation', function() {
    return redirect(config('app.documentation_url'));
})->name('documentation');

Route::get('/source-code', function() {
    return redirect(config('app.source_code_url'));
})->name('source-code');

Route::get('/contributors', function() {
    return redirect(config('app.contributors_url'));
})->name('contributors');

Route::get('/translate', function (){
    return redirect(config('app.translate_url'));
})->name('translate');

Route::fallback(function() {
    return view('errors.404');
});

require __DIR__.'/auth.php';
