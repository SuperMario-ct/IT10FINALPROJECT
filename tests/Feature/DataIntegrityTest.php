<?php

namespace Tests\Feature;

use App\Filament\Resources\Projects\Pages\EditProject;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\SampleDataSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DataIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($this->admin);
        $this->seed(SampleDataSeeder::class);
    }

    public function test_sample_records_are_connected(): void
    {
        foreach (Project::with(['user', 'tasks', 'milestones'])->get() as $project) {
            $this->assertCount(1, $project->tasks);
            $this->assertCount(1, $project->milestones);
            $this->assertTrue($project->tasks->first()->user->is($project->user));
            $this->assertTrue($project->milestones->first()->project->is($project));
            $this->assertTrue($project->user->projects->contains($project));
            $this->assertCount(1, $project->user->tasks);
            $this->assertSame($project->status->value === 'done', $project->due_date->isPast());
        }
    }

    public function test_seeding_again_keeps_existing_records(): void
    {
        $adminBefore = $this->admin->refresh()->getAttributes();
        $user = User::where('email', 'juan.delacruz@example.test')->sole();
        $user->update(['name' => 'Juan Edited']);

        $this->seed(SampleDataSeeder::class);

        $this->assertDatabaseCount('users', 4);
        $this->assertDatabaseCount('projects', 3);
        $this->assertDatabaseCount('tasks', 3);
        $this->assertDatabaseCount('milestones', 3);
        $this->assertSame('Juan Edited', $user->refresh()->name);
        $this->assertSame($adminBefore, $this->admin->refresh()->getAttributes());
    }

    public function test_records_with_dependents_cannot_be_deleted_in_the_panel(): void
    {
        Livewire::test(ListUsers::class)
            ->assertActionHidden(TestAction::make('delete')->table(Project::first()->user));

        Livewire::test(ListProjects::class)
            ->assertActionHidden(TestAction::make('delete')->table(Project::first()));

        Livewire::test(EditProject::class, ['record' => Project::first()->getKey()])
            ->assertActionHidden('delete');
    }

    public function test_foreign_keys_block_deleting_a_user_with_projects(): void
    {
        $this->expectException(QueryException::class);
        Project::first()->user->delete();
    }

    public function test_foreign_keys_block_deleting_a_project_with_milestones(): void
    {
        Task::query()->delete();
        $this->expectException(QueryException::class);
        Project::first()->delete();
    }

    public function test_foreign_keys_block_missing_projects(): void
    {
        $this->expectException(QueryException::class);
        Milestone::first()->update(['project_id' => 999]);
    }

    public function test_admins_cannot_delete_or_demote_themselves(): void
    {
        Livewire::test(ListUsers::class)
            ->assertActionHidden(TestAction::make('delete')->table($this->admin));

        Livewire::test(EditUser::class, ['record' => $this->admin->getKey()])
            ->assertActionHidden('delete')
            ->assertFormFieldDisabled('is_admin')
            ->fillForm(['name' => 'Renamed', 'is_admin' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->admin->refresh();
        $this->assertSame('Renamed', $this->admin->name);
        $this->assertTrue($this->admin->is_admin);
    }
}
