<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use LogicException;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password = null;

    public function definition(): array
    {
        return [
            'name' => fake()->firstName(),
            'lastname' => fake()->lastName(),
            'phone' => fake()->numerify('##########'),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= '1234',
        ];
    }

    public function configure(): static
    {
        return $this->withRole('vendedor');
    }

    public function administrator(): static
    {
        return $this->withRole('administrador');
    }

    public function vendedor(): static
    {
        return $this->withRole('vendedor');
    }

    public function domiciliario(): static
    {
        return $this->withRole('domiciliario');
    }

    private function withRole(string $roleName): static
    {
        return $this->afterMaking(function (User $user) use ($roleName): void {
            $role = Role::query()->where('name', $roleName)->first();

            if ($role === null) {
                throw new LogicException(
                    "Debes crear el rol '{$roleName}' antes de generar usuarios."
                );
            }

            $user->role()->associate($role);
        });
    }
}
