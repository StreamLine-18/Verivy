<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProjectFactory extends Factory
{
    protected $model = Project::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'project_number' => 'PRJ-' . $this->faker->unique()->randomNumber(5),
            'title' => $this->faker->sentence(),
            'description' => $this->faker->paragraph(),
            'year' => date('Y'),
            'status' => $this->faker->randomElement(['Draft', 'Submitted', 'Under Review', 'Revision', 'Approved', 'Rejected']),
        ];
    }
}
