<?php

/*
|--------------------------------------------------------------------------
| Permissions
|--------------------------------------------------------------------------
|
| Maps every action of the application to the roles allowed to perform it.
| Gates and policies only check these actions, never roles directly.
|
| Global roles come from the groups at the OpenID Connect provider, see the
| "groups" option in config/app.php:
|
|   admin            Administrators
|   hv               Budget officers (Haushaltsverantwortliche)
|   kv               Cash officers (Kassenverantwortliche)
|   ab               Lending officers of all groups (Ausleihbeauftragte)
|
| Contextual roles depend on the record the action is performed on:
|
|   lending_officer  Holds one of the roles of the group owning the lending
|                    request or item (see group roles). Without a record,
|                    holds such a role for any group.
|   applicant        Submitted the lending request.
|
*/

$editors = ['admin', 'hv', 'kv', 'ab', 'lending_officer'];

return [

    'lendings' => [
        'view-managed' => $editors,
        'view' => ['admin', 'hv', 'kv', 'lending_officer', 'applicant'],
        'update' => ['admin', 'hv', 'kv', 'lending_officer'],
        'update-items' => ['admin', 'hv', 'kv', 'lending_officer'],
        'assign-user' => ['admin'],
        'approve-as-lending-officer' => ['admin', 'lending_officer'],
        'approve-as-budget-officer' => ['admin', 'hv'],
        'reject' => ['admin', 'hv', 'lending_officer'],
        'set-deposit' => ['admin', 'hv'],
        'confirm-deposit-paid' => ['admin', 'kv'],
        'issue' => ['admin', 'lending_officer'],
        'take-back' => ['admin', 'lending_officer'],
        'withdraw' => ['applicant'],
        'export-pdf' => ['admin', 'hv', 'lending_officer'],
        'view-history' => ['admin'],
        'delete' => ['admin'],
    ],

    'items' => [
        'create' => ['admin', 'hv'],
        'update' => ['admin', 'hv'],
        'retire' => ['admin', 'hv'],
        'view-history' => ['admin'],
        'view-lendings' => ['admin', 'hv', 'kv', 'lending_officer'],
        'mass-actions' => ['admin', 'hv'],
        'technical-inspection' => $editors,
        'export' => $editors,
        'stocktaking' => ['admin', 'hv'],
    ],

    'groups' => [
        'create' => ['admin', 'hv'],
        'update' => ['admin', 'hv'],
        'update-roles' => ['admin'],
        'delete' => ['admin', 'hv'],
        'view-roles' => $editors,
    ],

    'places' => [
        'create' => ['admin', 'hv'],
        'update' => ['admin', 'hv'],
        'delete' => ['admin', 'hv'],
    ],

    'categories' => [
        'create' => ['admin', 'hv'],
        'update' => ['admin', 'hv'],
        'delete' => ['admin', 'hv'],
    ],

    'legal' => [
        'update' => ['admin'],
    ],

    'activity-log' => [
        'view' => ['admin'],
    ],

];
