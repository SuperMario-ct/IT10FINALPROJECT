<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SampleDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            foreach ($this->samples() as $sample) {
                $user = User::firstOrCreate(
                    ['email' => $sample['user']['email']],
                    ['name' => $sample['user']['name'], 'password' => Str::password(32), 'is_admin' => false],
                );

                $project = $user->projects()->firstOrCreate(
                    ['name' => $sample['project']['name']],
                    $sample['project'],
                );

                $project->tasks()->firstOrCreate(
                    ['title' => $sample['task']['title']],
                    $sample['task'] + ['user_id' => $user->id],
                );

                $project->milestones()->firstOrCreate(
                    ['title' => $sample['milestone']['title']],
                    $sample['milestone'],
                );
            }
        });
    }

    private function samples(): array
    {
        return [
            [
                'user' => ['name' => 'Juan Dela Cruz', 'email' => 'juan.delacruz@example.test'],
                'project' => [
                    'name' => 'Student Attendance System',
                    'status' => 'active',
                    'due_date' => today()->addDays(30)->toDateString(),
                    'budget' => 15000,
                    'description' => 'A system for recording and monitoring student attendance.',
                ],
                'task' => [
                    'title' => 'Create attendance form',
                    'status' => 'active',
                    'due_date' => today()->addDays(14)->toDateString(),
                    'completed' => false,
                    'description' => 'Develop a form for recording daily student attendance.',
                ],
                'milestone' => [
                    'title' => 'Attendance module completed',
                    'due_date' => today()->addDays(21)->toDateString(),
                    'completed' => false,
                    'description' => 'Complete the attendance recording and monitoring module.',
                ],
            ],
            [
                'user' => ['name' => 'Maria Garcia', 'email' => 'maria.garcia@example.test'],
                'project' => [
                    'name' => 'Online Ordering System',
                    'status' => 'planned',
                    'due_date' => today()->addDays(60)->toDateString(),
                    'budget' => 20000,
                    'description' => 'An online platform for browsing products and placing customer orders.',
                ],
                'task' => [
                    'title' => 'Design product catalog',
                    'status' => 'planned',
                    'due_date' => today()->addDays(35)->toDateString(),
                    'completed' => false,
                    'description' => 'Design a product catalog displaying product names, prices, and availability.',
                ],
                'milestone' => [
                    'title' => 'Product catalog approved',
                    'due_date' => today()->addDays(42)->toDateString(),
                    'completed' => false,
                    'description' => 'Complete and approve the product catalog design.',
                ],
            ],
            [
                'user' => ['name' => 'Carlo Mendoza', 'email' => 'carlo.mendoza@example.test'],
                'project' => [
                    'name' => 'Inventory Management System',
                    'status' => 'done',
                    'due_date' => today()->subDays(7)->toDateString(),
                    'budget' => 10000,
                    'description' => 'A system for managing inventory, monitoring stock levels, and recording transactions.',
                ],
                'task' => [
                    'title' => 'Implement stock monitoring',
                    'status' => 'done',
                    'due_date' => today()->subDays(21)->toDateString(),
                    'completed' => true,
                    'description' => 'Implement stock monitoring and low-stock notifications.',
                ],
                'milestone' => [
                    'title' => 'Inventory system completed',
                    'due_date' => today()->subDays(10)->toDateString(),
                    'completed' => true,
                    'description' => 'Complete and verify all inventory management functions.',
                ],
            ],
        ];
    }
}
