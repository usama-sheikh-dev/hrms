<?php

namespace Database\Factories;

use App\Models\EvaluationCriterion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EvaluationCriterion>
 */
class EvaluationCriterionFactory extends Factory
{
    protected $model = EvaluationCriterion::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sectionId' => \App\Models\EvaluationSection::factory(),
            'code' => fake()->unique()->lexify('?.?'),
            'title' => fake()->words(4, true) . ' Criterion',
            'maxMarks' => fake()->numberBetween(1, 10),
            'scoringType' => fake()->randomElement(['select', 'boolean', 'numeric_range', 'computed', 'manual']),
            'isMandatory' => false,
            'dataSource' => null,
            'computationRule' => null,
            'displayOrder' => fake()->numberBetween(1, 20),
        ];
    }
}
