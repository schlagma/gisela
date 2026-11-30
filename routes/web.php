<?php

use App\Livewire\Inventory\Categories\CategoriesAdd;
use App\Livewire\Inventory\Categories\CategoriesEdit;
use App\Livewire\Inventory\Categories\CategoriesIndex;
use App\Livewire\Inventory\Export;
use App\Livewire\Inventory\Groups\GroupsAdd;
use App\Livewire\Inventory\Groups\GroupsEdit;
use App\Livewire\Inventory\Groups\GroupsIndex;
use App\Livewire\Inventory\Groups\GroupsView;
use App\Livewire\Inventory\Items\ConfirmedLendings;
use App\Livewire\Inventory\Items\ItemsAdd;
use App\Livewire\Inventory\Items\ItemsEdit;
use App\Livewire\Inventory\Items\ItemsIndex;
use App\Livewire\Inventory\Items\ItemsRetired;
use App\Livewire\Inventory\Items\ItemsView;
use App\Livewire\Inventory\MassActions;
use App\Livewire\Inventory\Places\PlacesAdd;
use App\Livewire\Inventory\Places\PlacesEdit;
use App\Livewire\Inventory\Places\PlacesIndex;
use App\Livewire\Inventory\Places\PlacesView;
use App\Livewire\Inventory\TechnicalInspection;
use App\Livewire\Legal\Accessibility;
use App\Livewire\Legal\Edit;
use App\Livewire\Legal\Imprint;
use App\Livewire\Legal\Privacy;
use App\Livewire\Lending\AllApplications;
use App\Livewire\Lending\LendingsEdit;
use App\Livewire\Lending\LendingsEditItems;
use App\Livewire\Lending\LendingsMyPast;
use App\Livewire\Lending\LendingsPast;
use App\Livewire\Lending\LendingsView;
use App\Livewire\Lending\MyApplications;
use App\Livewire\Lending\NewApplication;
use App\Livewire\Stocktaking\StocktakingIndex;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\Route;

$availableLanguages = Config::get('app.available_locales');
$lang = Request::getPreferredLanguage($availableLanguages);
if ($lang) {
    Config::set('app.locale', $lang);
}

Route::group(['middleware' => ['auth']], function (): void {
    Route::get('/', fn () => to_route('items-index'))->name('home');

    Route::get('/inventory/items', ItemsIndex::class)->name('items-index');
    Route::get('/inventory/items/retired', ItemsRetired::class)->name('items-retired');
    Route::get('/inventory/items/add', ItemsAdd::class)->name('items-add')->can('items.create');
    Route::get('/inventory/items/{id}/view', ItemsView::class)->name('items-view')->whereNumber('id');
    Route::get('/inventory/items/{id}/edit', ItemsEdit::class)->name('items-edit')->can('items.update')->whereNumber('id');
    Route::get('/inventory/items/{id}/lendings', ConfirmedLendings::class)->name('items-lendings')->whereNumber('id');

    Route::get('/inventory/groups', GroupsIndex::class)->name('groups-index');
    Route::get('/inventory/groups/add', GroupsAdd::class)->name('groups-add')->can('groups.create');
    Route::get('/inventory/groups/{id}/view', GroupsView::class)->name('groups-view')->whereNumber('id');
    Route::get('/inventory/groups/{id}/edit', GroupsEdit::class)->name('groups-edit')->can('groups.update')->whereNumber('id');

    Route::get('/inventory/places', PlacesIndex::class)->name('places-index');
    Route::get('/inventory/places/add', PlacesAdd::class)->name('places-add')->can('places.create');
    Route::get('/inventory/places/{id}/view', PlacesView::class)->name('places-view')->whereNumber('id');
    Route::get('/inventory/places/{id}/edit', PlacesEdit::class)->name('places-edit')->can('places.update')->whereNumber('id');

    Route::get('/inventory/categories', CategoriesIndex::class)->name('categories-index');
    Route::get('/inventory/categories/add', CategoriesAdd::class)->name('categories-add')->can('categories.create');
    Route::get('/inventory/categories/{id}/edit', CategoriesEdit::class)->name('categories-edit')->can('categories.update')->whereNumber('id');

    Route::get('/inventory/mass-actions', MassActions::class)->name('mass-actions')->can('items.mass-actions');
    Route::get('/inventory/technical-inspection', TechnicalInspection::class)->name('technical-inspection')->can('items.technical-inspection');
    Route::get('/inventory/export', Export::class)->name('export')->can('items.export');

    Route::get('/lending/my', MyApplications::class)->name('lending-my');
    Route::get('/lending/my/past', LendingsMyPast::class)->name('lending-my-past');
    Route::get('/lending/current', AllApplications::class)->name('lending-all')->can('lendings.view-managed');
    Route::get('/lending/past', LendingsPast::class)->name('lending-past')->can('lendings.view-managed');
    Route::get('/lending/new', NewApplication::class)->name('lending-new');
    Route::get('/lending/{id}', LendingsView::class)->name('lending-view')->whereNumber('id');
    Route::get('/lending/{id}/edit', LendingsEdit::class)->name('lending-edit')->can('lendings.update')->whereNumber('id');
    Route::get('/lending/{id}/edit-items', LendingsEditItems::class)->name('lending-edit-items')->can('lendings.update-items')->whereNumber('id');

    Route::get('/stocktaking', StocktakingIndex::class)->name('stocktaking')->can('items.stocktaking');

    Route::get('/legal/edit', Edit::class)->name('legal.edit')->can('legal.update');
});

Route::get('/imprint', Imprint::class)->name('imprint');
Route::get('/privacy', Privacy::class)->name('privacy');
Route::get('/accessibility', Accessibility::class)->name('accessibility');

Route::get('/lending-regulations', fn (): Redirector|RedirectResponse => redirect(config('app.lending_regulations_url')))->name('lending-regulations');

Route::get('/documentation', fn (): Redirector|RedirectResponse => redirect(config('app.documentation_url')))->name('documentation');

Route::get('/source-code', fn (): Redirector|RedirectResponse => redirect(config('app.source_code_url')))->name('source-code');

Route::get('/contributors', fn (): Redirector|RedirectResponse => redirect(config('app.contributors_url')))->name('contributors');

Route::get('/translate', fn (): Redirector|RedirectResponse => redirect(config('app.translate_url')))->name('translate');

Route::fallback(fn () => abort(404));

require __DIR__.'/auth.php';
