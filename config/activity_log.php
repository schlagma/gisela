<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Retention
    |--------------------------------------------------------------------------
    |
    | Days an activity log entry is kept before model:prune deletes it, which
    | the scheduler runs every night. Empty keeps entries forever.
    |
    */

    'retention_days' => is_numeric(env('ACTIVITY_LOG_RETENTION_DAYS')) ? (int) env('ACTIVITY_LOG_RETENTION_DAYS') : null,

    /*
    | Days a login or logout (auth.*) is kept, usually shorter than the rest.
    | Empty applies retention_days to them too.
    */

    'auth_retention_days' => is_numeric(env('ACTIVITY_LOG_AUTH_RETENTION_DAYS')) ? (int) env('ACTIVITY_LOG_AUTH_RETENTION_DAYS') : null,

];
