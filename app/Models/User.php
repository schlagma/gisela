<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use InvalidArgumentException;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'sub',
        'username',
        'name',
        'email',
        'groups',
        'id_token',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'remember_token',
        'id_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [];
    }

    /**
     * IDs of the groups in which the user holds a lending officer role.
     *
     * @var list<int>|null
     */
    protected ?array $lendingOfficerGroupIds = null;

    /**
     * The groups of the user at the OpenID Connect provider.
     *
     * @return list<string>
     */
    public function groups(): array
    {
        return json_decode($this->groups ?? '[]', true) ?: [];
    }

    /**
     * The roles of the user, optionally in the context of the group owning a record.
     * See config/permissions.php for the available roles.
     *
     * @param  int|string|null  $groupId  Group owning the record; null to check all groups
     * @return list<string>
     */
    public function roles(int|string|null $groupId = null): array
    {
        $roles = $this->globalRoles();

        $lendingOfficerGroupIds = $this->lendingOfficerGroupIds();
        if ($groupId === null ? $lendingOfficerGroupIds !== [] : in_array((int) $groupId, $lendingOfficerGroupIds, true)) {
            $roles[] = 'lending_officer';
        }

        return $roles;
    }

    /**
     * The roles of the user resulting from the groups at the provider, independent of any record.
     *
     * @return list<string>
     */
    public function globalRoles(): array
    {
        return array_keys(array_intersect(config('app.groups'), $this->groups()));
    }

    public function hasRole(string $role, int|string|null $groupId = null): bool
    {
        return in_array($role, $this->roles($groupId), true);
    }

    /**
     * Whether one of the user's roles allows the action.
     *
     * @param  string  $permission  Action from config/permissions.php, e.g. "lendings.reject"
     * @param  int|string|null  $groupId  Group owning the record; null to check all groups
     * @param  list<string>  $additionalRoles  Roles resulting from the record, e.g. "applicant"
     */
    public function hasPermission(string $permission, int|string|null $groupId = null, array $additionalRoles = []): bool
    {
        $allowedRoles = config('permissions.'.$permission);

        if (! is_array($allowedRoles) || ! array_is_list($allowedRoles)) {
            throw new InvalidArgumentException("Unknown permission [{$permission}].");
        }

        return array_intersect($allowedRoles, [...$this->roles($groupId), ...$additionalRoles]) !== [];
    }

    /**
     * IDs of the groups in which the user holds a lending officer role.
     *
     * @return list<int>
     */
    public function lendingOfficerGroupIds(): array
    {
        return $this->lendingOfficerGroupIds ??= GroupRoles::whereIn('role', $this->groups())
            ->pluck('group')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }
}
