<?php // routes/breadcrumbs.php

// Note: Laravel will automatically resolve `Breadcrumbs::` without
// this import. This is nice for IDE syntax and refactoring.
use Diglactic\Breadcrumbs\Breadcrumbs;

// This import is also not required, and you could replace `BreadcrumbTrail $trail`
//  with `$trail`. This is nice for IDE type checking and completion.
use Diglactic\Breadcrumbs\Generator as BreadcrumbTrail;

// Home > Blog
Breadcrumbs::for('inventory', function (BreadcrumbTrail $trail) {
    $trail->push(__('inventory.inventory'), route('items-index'));
});

// Home > Blog
Breadcrumbs::for('items-index', function (BreadcrumbTrail $trail) {
    $trail->parent('inventory');
    $trail->push(__('inventory.inventoryTitle'), route('items-index'));
});

Breadcrumbs::for('items-view', function (BreadcrumbTrail $trail) {
    $trail->parent('inventory');
    $trail->push('View', route('items-view', ['id' => 1]));
});

Breadcrumbs::for('items-add', function (BreadcrumbTrail $trail) {
    $trail->parent('inventory');
    $trail->push(__('inventory.addItem'), route('items-add'));
});

Breadcrumbs::for('items-edit', function (BreadcrumbTrail $trail) {
    $trail->parent('inventory');
    $trail->push(__('common.edit'));
});

Breadcrumbs::for('items-retired', function (BreadcrumbTrail $trail) {
    $trail->parent('inventory');
    $trail->push(__('inventory.retiredItems'), route('items-retired'));
});

// Home > Blog
Breadcrumbs::for('export', function (BreadcrumbTrail $trail) {
    $trail->parent('inventory');
    $trail->push('Export', route('export'));
});

// Home > Blog
Breadcrumbs::for('categories-index', function (BreadcrumbTrail $trail) {
    $trail->parent('inventory');
    $trail->push(__('inventory.categoriesTitle'), route('categories-index'));
});

Breadcrumbs::for('categories-add', function (BreadcrumbTrail $trail) {
    $trail->parent('categories-index');
    $trail->push(__('common.add'));
});

Breadcrumbs::for('categories-edit', function (BreadcrumbTrail $trail) {
    $trail->parent('categories-index');
    $trail->push(__('common.edit'));
});

// Home > Blog
Breadcrumbs::for('places-index', function (BreadcrumbTrail $trail) {
    $trail->parent('inventory');
    $trail->push(__('inventory.placesTitle'), route('places-index'));
});

Breadcrumbs::for('places-view', function (BreadcrumbTrail $trail) {
    $trail->parent('places-index');
    $trail->push(__('common.view'));
});

Breadcrumbs::for('places-add', function (BreadcrumbTrail $trail) {
    $trail->parent('places-index');
    $trail->push(__('common.add'));
});

Breadcrumbs::for('places-edit', function (BreadcrumbTrail $trail) {
    $trail->parent('places-index');
    $trail->push(__('common.edit'));
});

// Groups

Breadcrumbs::for('groups-index', function (BreadcrumbTrail $trail) {
    $trail->parent('inventory');
    $trail->push(__('inventory.groupsTitle'), route('groups-index'));
});

Breadcrumbs::for('groups-view', function (BreadcrumbTrail $trail) {
    $trail->parent('groups-index');
    $trail->push(__('common.view'));
});

Breadcrumbs::for('groups-add', function (BreadcrumbTrail $trail) {
    $trail->parent('groups-index');
    $trail->push(__('common.add'));
});

Breadcrumbs::for('groups-edit', function (BreadcrumbTrail $trail) {
    $trail->parent('groups-index');
    $trail->push(__('common.edit'));
});

Breadcrumbs::for('lending', function (BreadcrumbTrail $trail) {
    $trail->push(__('lending.lending'));
});

Breadcrumbs::for('lending-new', function (BreadcrumbTrail $trail) {
    $trail->parent('lending');
    $trail->push(trans('lending.lendingRequestTitle'), route('lending-new'));
});

Breadcrumbs::for('lending-my', function (BreadcrumbTrail $trail) {
    $trail->parent('lending');
    $trail->push('New', route('lending-my'));
});

Breadcrumbs::for('lending-all', function (BreadcrumbTrail $trail) {
    $trail->parent('lending');
    $trail->push('All', route('lending-all'));
});

Breadcrumbs::for('lending-past', function (BreadcrumbTrail $trail) {
    $trail->parent('lending');
    $trail->push('Past', route('lending-past'));
});

Breadcrumbs::for('lending-view', function (BreadcrumbTrail $trail) {
    $trail->parent('lending');
    $trail->push(__('common.view'));
});

Breadcrumbs::for('lending-edit', function (BreadcrumbTrail $trail) {
    $trail->parent('lending');
    $trail->push(__('common.edit'));
});

// Inventory Management

Breadcrumbs::for('inventory-management', function (BreadcrumbTrail $trail) {
    $trail->push(__('inventory.inventoryManagement'), route('items-index'));
});

Breadcrumbs::for('mass-actions', function (BreadcrumbTrail $trail) {
    $trail->parent('inventory-management');
    $trail->push(__('inventory.massActionsTitle'), route('mass-actions'));
});

Breadcrumbs::for('technical-inspection', function (BreadcrumbTrail $trail) {
    $trail->parent('inventory-management');
    $trail->push(__('inventory.technicalInspection'), route('technical-inspection'));
});


// Legal

Breadcrumbs::for('imprint', function (BreadcrumbTrail $trail) {
    $trail->push(__('common.imprint'));
});

Breadcrumbs::for('privacy', function (BreadcrumbTrail $trail) {
    $trail->push(__('common.privacyPolicy'));
});

Breadcrumbs::for('accessibility', function (BreadcrumbTrail $trail) {
    $trail->push(__('common.accessibility'));
});

Breadcrumbs::for('legal.edit', function (BreadcrumbTrail $trail) {
    $trail->push(__('common.edit'));
});