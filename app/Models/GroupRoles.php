<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GroupRoles extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'group_roles';

    /**
     * @var array
     */
    protected $fillable = [
        'group',
        'role',
    ];
}
