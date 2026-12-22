# Project Tracker Management System

An admin panel for managing users, projects, tasks and milestones. Built as an IT10 final project.

## Technologies

- PHP 8.3 or newer
- Laravel 13
- Filament 5
- SQLite

## Resources

| Resource | Table columns | Relationships |
| --- | --- | --- |
| Users | Name, Email, Is Admin, Created At, Updated At | Has many projects and tasks |
| Projects | Project Name, User, Status, Due Date, Budget, Description | Belongs to a user; has many tasks and milestones |
| Tasks | Task Title, Project, User, Status, Due Date, Completed, Description | Belongs to a project and a user |
| Milestones | Milestone Title, Project, Due Date, Completed, Description, Created At | Belongs to a project |

Records that other records depend on cannot be deleted. Reassign or delete the linked records first.

## Installation

```sh
git clone https://github.com/SuperMario-ct/IT10FINALPROJECT.git
cd IT10FINALPROJECT
composer install
```

Copy the environment file, then generate the application key:

```sh
php -r "copy('.env.example', '.env');"
php artisan key:generate
```

## Database

The project uses SQLite, which `.env.example` already selects with `DB_CONNECTION=sqlite`. Create the database file, then run the migrations:

```sh
php -r "touch('database/database.sqlite');"
php artisan migrate
```

## Administrator account

Create an account, then grant it admin access. Each command asks for the details it needs.

```sh
php artisan make:filament-user
php artisan admin:grant
```

Only administrators can open the panel.

## Sample data

```sh
php artisan db:seed --class=SampleDataSeeder
```

This adds three connected users, projects, tasks and milestones. It is safe to run again. Sample users get random passwords and are not administrators.

## Run the application

```sh
php artisan serve
```

Open http://127.0.0.1:8000/admin and sign in.

## Run the tests

```sh
php artisan test
```

The tests use an in-memory SQLite database, so your local data is not changed.
