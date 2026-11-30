<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'username' => fake()->unique()->userName(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'groups' => json_encode([]),
            'keycloak_id' => (string) Str::uuid(),
            'keycloak_token' => Str::random(40),
            'keycloak_refresh_token' => Str::random(40),
            'id_token' => Str::random(40),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Assign the user to the given Keycloak groups.
     *
     * @param  list<string>  $groups
     */
    public function withGroups(array $groups): static
    {
        return $this->state(fn (array $attributes) => [
            'groups' => json_encode($groups),
        ]);
    }
}
