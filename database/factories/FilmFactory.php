<?php

namespace Database\Factories;

use App\Models\Film;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Film>
 */
class FilmFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_film' => fake()->unique()->numberBetween(1000, 999999),
            'titre_film' => fake()->sentence(3),
            'affiche_film' => null,
            'date_sortie' => fake()->date(),
            'synopsis' => fake()->paragraph(),
            'genre' => fake()->randomElement(['Drame', 'Comédie', 'Science-fiction', 'Animation']),
            'duree' => fake()->numberBetween(80, 180),
            'nationalite' => fake()->country(),
            'restriction' => 'Tout public',
            'langue_film' => 'Français',
            'id_real' => null,
        ];
    }
}
