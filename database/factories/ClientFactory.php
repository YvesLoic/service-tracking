<?php

namespace Database\Factories;

use App\Enums\ClientType;
use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    protected $model = Client::class;

    public function definition(): array
    {
        return [
            'raison_sociale' => fake()->company(),
            'type' => fake()->randomElement(ClientType::cases()),
            'adresse' => fake()->address(),
            'ville' => fake()->city(),
            'email' => fake()->companyEmail(),
            'telephone' => fake()->phoneNumber(),
            'contact_name' => fake()->name(),
            'notes' => fake()->optional()->sentence(),
        ];
    }

    public function grandCompte(): static
    {
        return $this->state(fn () => ['type' => ClientType::GrandCompte]);
    }
}
