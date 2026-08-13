<?php

namespace Database\Factories;

use App\Models\TranslationKey;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TranslationKey>
 */
class TranslationKeyFactory extends Factory
{
    protected $model = TranslationKey::class;

    public function definition(): array
    {
        return [
            'key' => implode('.', $this->faker->words($this->faker->numberBetween(2, 4))).'.'.$this->faker->unique()->numberBetween(1, 10_000_000),
            'description' => $this->faker->optional()->sentence(),
        ];
    }
}
