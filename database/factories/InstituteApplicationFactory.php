<?php

namespace Database\Factories;

use App\Models\InstituteApplication;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\InstituteApplication>
 */
class InstituteApplicationFactory extends Factory
{
    protected $model = InstituteApplication::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'instituteUserId' => \App\Models\User::factory(),  // Foreign key to login.loginId
            'instituteId' => \App\Models\Institute::factory(),  // Foreign key to tbl_institute.instituteId
            'status' => 0,
            'isInitiatedApplication' => 0,
            'isApprovedForVisit' => 0,
            'applicationType' => fake()->randomElement([1, 2]),  // 1 = New Registration, 2 = Renewal
        ];
    }
}
