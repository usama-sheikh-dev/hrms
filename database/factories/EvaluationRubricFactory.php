<?php

namespace Database\Factories;

use App\Models\EvaluationRubric;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EvaluationRubric>
 */
class EvaluationRubricFactory extends Factory
{
    protected $model = EvaluationRubric::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'TEST_' . strtoupper(fake()->unique()->word()),
            'name' => fake()->words(3, true) . ' Rubric',
            'version' => '1.0',
            'isActive' => false,
            'effectiveFrom' => now(),
            'gradeBands' => [
                'A' => ['min' => 85, 'max' => 100],
                'B' => ['min' => 75, 'max' => 84],
                'C' => ['min' => 65, 'max' => 74],
                'D' => ['min' => 50, 'max' => 64],
                'F' => ['min' => 0, 'max' => 49],
            ],
            'recommendedMinMarks' => 50,
        ];
    }
}
