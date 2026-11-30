<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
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
            'sub' => (string) Str::uuid(),
            'username' => fake()->unique()->userName(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'groups' => json_encode([]),
            'id_token' => Str::random(40),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Assign the user to the given groups of the OpenID Connect provider.
     *
     * @param  list<string>  $groups
     */
    public function withGroups(array $groups): static
    {
        return $this->state(fn (array $attributes): array => [
            'groups' => json_encode($groups),
        ]);
    }
}
