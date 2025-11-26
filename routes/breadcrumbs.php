<?php // routes/breadcrumbs.php

// Note: Laravel will automatically resolve `Breadcrumbs::` without
// this import. This is nice for IDE syntax and refactoring.
use Diglactic\Breadcrumbs\Breadcrumbs;

// This import is also not required, and you could replace `BreadcrumbTrail $trail`
//  with `$trail`. This is nice for IDE type checking and completion.
use Diglactic\Breadcrumbs\Generator as BreadcrumbTrail;

use Illuminate\Support\Facades\Route;


// Home > Inventory
Breadcrumbs::for('inventory', function (BreadcrumbTrail $trail) {
    $trail->push(trans('inventory.inventory'), route('items-index'));
});

// Home > Inventory > Inventory Register
Breadcrumbs::for('items-index', function (BreadcrumbTrail $trail) {
    $trail->parent('inventory');
    $trail->push(trans('inventory.inventoryTitle'), route('items-index'));
});

// Home > Inventory > Add item
Breadcrumbs::for('items-add', function (BreadcrumbTrail $trail) {
    $trail->parent('inventory');
    $trail->push(trans('inventory.addItem'), route('items-add'));
});

// Home > Inventory > ID > View
Breadcrumbs::for('items-view', function (BreadcrumbTrail $trail) {
    $id = Route::current()->parameter('id');
    $trail->parent('inventory');
    $trail->push($id, route('items-view', ['id' => $id]));
    $trail->push(trans('common.view'));
});

// Home > Inventory > ID > Edit
Breadcrumbs::for('items-edit', function (BreadcrumbTrail $trail) {
    $id = Route::current()->parameter('id');
    $trail->parent('inventory');
    $trail->push($id, route('items-view', ['id' => $id]));
    $trail->push(trans('common.edit'));
});

// Home > Inventory > ID > Confirmed Lendings
Breadcrumbs::for('items-lendings', function (BreadcrumbTrail $trail) {
    $id = Route::current()->parameter('id');
    $trail->parent('inventory');
    $trail->push($id, route('items-view', ['id' => $id]));
    $trail->push(trans('inventory.confirmedLendings'));
});

// Home > Inventory > Retired Items
Breadcrumbs::for('items-retired', function (BreadcrumbTrail $trail) {
    $trail->parent('inventory');
    $trail->push(trans('inventory.retiredItems'), route('items-retired'));
});

// Home > Inventory > Export
Breadcrumbs::for('export', function (BreadcrumbTrail $trail) {
    $trail->parent('inventory');
    $trail->push('Export', route('export'));
});

// Home > Inventory > Categories
Breadcrumbs::for('categories-index', function (BreadcrumbTrail $trail) {
    $trail->parent('inventory');
    $trail->push(trans('inventory.categoriesTitle'), route('categories-index'));
});

// Home > Inventory > Categories > Add
Breadcrumbs::for('categories-add', function (BreadcrumbTrail $trail) {
    $trail->parent('categories-index');
    $trail->push(trans('common.add'));
});

// Home > Inventory > Categories > ID > Edit
Breadcrumbs::for('categories-edit', function (BreadcrumbTrail $trail) {
    $id = Route::current()->parameter('id');
    $trail->parent('categories-index');
    $trail->push($id, route('categories-edit', ['id' => $id]));
    $trail->push(trans('common.edit'));
});

// Home > Inventory > Places
Breadcrumbs::for('places-index', function (BreadcrumbTrail $trail) {
    $trail->parent('inventory');
    $trail->push(trans('inventory.placesTitle'), route('places-index'));
});

// Home > Inventory > Places > Add
Breadcrumbs::for('places-add', function (BreadcrumbTrail $trail) {
    $trail->parent('places-index');
    $trail->push(trans('common.add'));
});

// Home > Inventory > Places > ID > View
Breadcrumbs::for('places-view', function (BreadcrumbTrail $trail) {
    $id = Route::current()->parameter('id');
    $trail->parent('places-index');
    $trail->push($id, route('places-view', ['id' => $id]));
    $trail->push(trans('common.view'));
});

// Home > Inventory > Places > ID > Edit
Breadcrumbs::for('places-edit', function (BreadcrumbTrail $trail) {
    $id = Route::current()->parameter('id');
    $trail->parent('places-index');
    $trail->push($id, route('places-edit', ['id' => $id]));
    $trail->push(trans('common.edit'));
});

// Home > Inventory > Groups
Breadcrumbs::for('groups-index', function (BreadcrumbTrail $trail) {
    $trail->parent('inventory');
    $trail->push(trans('inventory.groupsTitle'), route('groups-index'));
});

// Home > Inventory > Groups > Add
Breadcrumbs::for('groups-add', function (BreadcrumbTrail $trail) {
    $trail->parent('groups-index');
    $trail->push(trans('common.add'));
});

// Home > Inventory > Groups > ID > View
Breadcrumbs::for('groups-view', function (BreadcrumbTrail $trail) {
    $id = Route::current()->parameter('id');
    $trail->parent('groups-index');
    $trail->push($id, route('groups-view', ['id' => $id]));
    $trail->push(trans('common.view'));
});

// Home > Inventory > Groups > ID > Edit
Breadcrumbs::for('groups-edit', function (BreadcrumbTrail $trail) {
    $id = Route::current()->parameter('id');
    $trail->parent('groups-index');
    $trail->push($id, route('groups-edit', ['id' => $id]));
    $trail->push(trans('common.edit'));
});


// Home > Inventory Management
Breadcrumbs::for('inventory-management', function (BreadcrumbTrail $trail) {
    $trail->push(trans('inventory.inventoryManagement'), route('items-index'));
});

// Home > Inventory Management > Mass Actions
Breadcrumbs::for('mass-actions', function (BreadcrumbTrail $trail) {
    $trail->parent('inventory-management');
    $trail->push(trans('inventory.massActionsTitle'), route('mass-actions'));
});

// Home > Inventory Management > Technical Inspections
Breadcrumbs::for('technical-inspection', function (BreadcrumbTrail $trail) {
    $trail->parent('inventory-management');
    $trail->push(trans('inventory.technicalInspection'), route('technical-inspection'));
});


// Home > Lending
Breadcrumbs::for('lending', function (BreadcrumbTrail $trail) {
    $trail->push(trans('lending.lending'));
});

// Home > Lending > New Lending Request
Breadcrumbs::for('lending-new', function (BreadcrumbTrail $trail) {
    $trail->parent('lending');
    $trail->push(trans('lending.lendingRequestTitle'), route('lending-new'));
});

// Home > Lending > My Lendings
Breadcrumbs::for('lending-my', function (BreadcrumbTrail $trail) {
    $trail->parent('lending');
    $trail->push(trans('lending.myLendingsTitle'), route('lending-my'));
});

// Home > Lending > My Lendings > Past
Breadcrumbs::for('lending-my-past', function (BreadcrumbTrail $trail) {
    $trail->parent('lending');
    $trail->push(trans('lending.myLendingsTitle'), route('lending-my-past'));
});

// Home > Lending > All Lendings
Breadcrumbs::for('lending-all', function (BreadcrumbTrail $trail) {
    $trail->parent('lending');
    $trail->push(trans('lending.allLendings'), route('lending-all'));
});

// Home > Lending > Past Lendings
Breadcrumbs::for('lending-past', function (BreadcrumbTrail $trail) {
    $trail->parent('lending');
    $trail->push('Past', route('lending-past'));
});

// Home > Lending > ID > View
Breadcrumbs::for('lending-view', function (BreadcrumbTrail $trail) {
    $id = Route::current()->parameter('id');
    $trail->parent('lending');
    $trail->push($id, route('lending-view', ['id' => $id]));
    $trail->push(trans('common.view'));
});

// Home > Lending > ID > Edit
Breadcrumbs::for('lending-edit', function (BreadcrumbTrail $trail) {
    $id = Route::current()->parameter('id');
    $trail->parent('lending');
    $trail->push($id, route('lending-view', ['id' => $id]));
    $trail->push(trans('common.edit'));
});

// Home > Lending > ID > Edit Items
Breadcrumbs::for('lending-edit-items', function (BreadcrumbTrail $trail) {
    $id = Route::current()->parameter('id');
    $trail->parent('lending');
    $trail->push($id, route('lending-view', ['id' => $id]));
    $trail->push(trans('common.edit'));
});


// Home > Legal > Imprint
Breadcrumbs::for('imprint', function (BreadcrumbTrail $trail) {
    $trail->push(trans('common.imprint'));
});

// Home > Legal > Privacy
Breadcrumbs::for('privacy', function (BreadcrumbTrail $trail) {
    $trail->push(trans('common.privacyPolicy'));
});

// Home > Legal > Accessibility
Breadcrumbs::for('accessibility', function (BreadcrumbTrail $trail) {
    $trail->push(trans('common.accessibility'));
});

// Home > Legal > Edit texts
Breadcrumbs::for('legal.edit', function (BreadcrumbTrail $trail) {
    $trail->push(trans('legal.legal'));
    $trail->push(trans('legal.editLegalTexts'));
});