<?php

namespace App\Filament\Resources\Projects\Schemas;

use App\Enums\Status;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ProjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Project Name')
                    ->required()
                    ->maxLength(255),
                Select::make('user_id')
                    ->label('User')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('status')
                    ->options(Status::class)
                    ->default(Status::Planned)
                    ->required(),
                DatePicker::make('due_date')
                    ->label('Due Date')
                    ->required(),
                TextInput::make('budget')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(999999999)
                    ->required(),
                Textarea::make('description')
                    ->required()
                    ->maxLength(2000)
                    ->columnSpanFull(),
            ]);
    }
}
