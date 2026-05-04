<?php

namespace Database\Factories;

use App\Models\EvaluationSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EvaluationSection>
 */
class EvaluationSectionFactory extends Factory
{
    protected $model = EvaluationSection::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'rubricId' => \App\Models\EvaluationRubric::factory(),
            'code' => fake()->unique()->lexify('???'),
            'title' => fake()->words(3, true) . ' Section',
            'displayOrder' => fake()->numberBetween(1, 10),
            'isScored' => true,
        ];
    }
}
