<?php

namespace Tests\Feature;

use App\Filament\Resources\Milestones\Pages as MilestonePages;
use App\Filament\Resources\Projects\Pages as ProjectPages;
use App\Filament\Resources\Tasks\Pages as TaskPages;
use App\Filament\Resources\Users\Pages as UserPages;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ResourceCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($this->admin);
    }

    public function test_user_crud(): void
    {
        $this->createRecord(UserPages\CreateUser::class, [
            'name' => 'New User', 'email' => 'new@example.test', 'password' => 'first-password', 'is_admin' => false,
        ]);
        $user = User::where('email', 'new@example.test')->sole();
        $this->assertTrue(Hash::check('first-password', $user->password));

        $this->readRecord(UserPages\ListUsers::class, $user, 'New User');

        $this->updateRecord(UserPages\EditUser::class, $user, ['name' => 'Changed User', 'is_admin' => true]);
        $this->assertSame('Changed User', $user->name);
        $this->assertTrue($user->is_admin);
        $this->assertTrue(Hash::check('first-password', $user->password));

        $this->updateRecord(UserPages\EditUser::class, $user, ['password' => 'second-password']);
        $this->assertTrue(Hash::check('second-password', $user->password));

        $this->deleteRecord(UserPages\ListUsers::class, $user);
    }

    public function test_project_crud(): void
    {
        $this->createRecord(ProjectPages\CreateProject::class, $this->projectData());
        $project = Project::sole();
        $this->assertTrue($project->user->is($this->admin));

        $this->readRecord(ProjectPages\ListProjects::class, $project, 'Test Project');

        $this->updateRecord(ProjectPages\EditProject::class, $project, ['name' => 'Changed Project', 'status' => 'active', 'budget' => 750]);
        $this->assertSame(['Changed Project', 'active', '750.00'], [$project->name, $project->status->value, $project->budget]);

        $this->deleteRecord(ProjectPages\ListProjects::class, $project);
    }

    public function test_task_crud(): void
    {
        $project = Project::create($this->projectData());
        $this->createRecord(TaskPages\CreateTask::class, [
            'title' => 'Test Task', 'project_id' => $project->id, 'user_id' => $this->admin->id, 'status' => 'planned',
            'due_date' => '2027-03-01', 'completed' => false, 'description' => 'A task.',
        ]);
        $task = Task::sole();
        $this->assertTrue($task->project->is($project));

        $this->readRecord(TaskPages\ListTasks::class, $task, 'Test Task');

        $this->updateRecord(TaskPages\EditTask::class, $task, ['title' => 'Changed Task', 'status' => 'done', 'completed' => true]);
        $this->assertSame(['Changed Task', 'done', true], [$task->title, $task->status->value, $task->completed]);

        $this->deleteRecord(TaskPages\ListTasks::class, $task);
    }

    public function test_milestone_crud(): void
    {
        $project = Project::create($this->projectData());
        $this->createRecord(MilestonePages\CreateMilestone::class, [
            'title' => 'Test Milestone', 'project_id' => $project->id, 'due_date' => '2027-03-01',
            'completed' => false, 'description' => 'A milestone.',
        ]);
        $milestone = Milestone::sole();
        $this->assertTrue($milestone->project->is($project));

        $this->readRecord(MilestonePages\ListMilestones::class, $milestone, 'Test Milestone');

        $this->updateRecord(MilestonePages\EditMilestone::class, $milestone, ['title' => 'Changed Milestone', 'due_date' => '2027-04-01', 'completed' => true]);
        $this->assertSame(['Changed Milestone', '2027-04-01', true], [$milestone->title, $milestone->due_date->toDateString(), $milestone->completed]);

        $this->deleteRecord(MilestonePages\ListMilestones::class, $milestone);
    }

    public function test_required_fields_are_validated(): void
    {
        foreach ([
            UserPages\CreateUser::class => ['name', 'email', 'password'],
            ProjectPages\CreateProject::class => ['name', 'user_id', 'due_date', 'budget', 'description'],
            TaskPages\CreateTask::class => ['title', 'project_id', 'user_id', 'due_date', 'description'],
            MilestonePages\CreateMilestone::class => ['title', 'project_id', 'due_date', 'description'],
        ] as $page => $fields) {
            Livewire::test($page)->call('create')->assertHasFormErrors(array_fill_keys($fields, 'required'));
        }
    }

    public function test_email_must_be_unique_and_password_long_enough(): void
    {
        Livewire::test(UserPages\CreateUser::class)
            ->fillForm(['name' => 'Copy', 'email' => $this->admin->email, 'password' => 'short'])
            ->call('create')
            ->assertHasFormErrors(['email' => 'unique', 'password' => 'min']);
    }

    public function test_tables_show_the_required_columns(): void
    {
        foreach ([
            UserPages\ListUsers::class => ['name', 'email', 'is_admin', 'created_at', 'updated_at'],
            ProjectPages\ListProjects::class => ['name', 'user.name', 'status', 'due_date', 'budget', 'description'],
            TaskPages\ListTasks::class => ['title', 'project.name', 'user.name', 'status', 'due_date', 'completed', 'description'],
            MilestonePages\ListMilestones::class => ['title', 'project.name', 'due_date', 'completed', 'description', 'created_at'],
        ] as $page => $columns) {
            $this->assertSame($columns, array_keys(Livewire::test($page)->instance()->getTable()->getVisibleColumns()));
        }
    }

    private function projectData(): array
    {
        return [
            'name' => 'Test Project', 'user_id' => $this->admin->id, 'status' => 'planned',
            'due_date' => '2027-05-01', 'budget' => 500, 'description' => 'A project.',
        ];
    }

    private function createRecord(string $page, array $data): void
    {
        Livewire::test($page)->fillForm($data)->call('create')->assertHasNoFormErrors();
    }

    private function readRecord(string $page, Model $record, string $text): void
    {
        Livewire::test($page)->assertCanSeeTableRecords([$record])->assertSee($text);
    }

    private function updateRecord(string $page, Model $record, array $data): void
    {
        Livewire::test($page, ['record' => $record->getKey()])->fillForm($data)->call('save')->assertHasNoFormErrors();
        $record->refresh();
    }

    private function deleteRecord(string $page, Model $record): void
    {
        $table = Livewire::test($page)->mountAction(TestAction::make('delete')->table($record));
        $this->assertTrue($table->instance()->getMountedAction()->isConfirmationRequired());
        $this->assertModelExists($record);

        $table->callMountedAction();
        $this->assertModelMissing($record);
    }
}
