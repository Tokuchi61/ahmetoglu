<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\Role;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Yetki Yönetimi';

    protected static ?string $modelLabel = 'Kullanıcı';

    protected static ?string $pluralModelLabel = 'Kullanıcılar';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Ad soyad')->required()->maxLength(255),
            TextInput::make('email')->label('E-posta')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
            TextInput::make('password')->label('Şifre')->password()->revealable()->minLength(12)
                ->required(fn (string $operation): bool => $operation === 'create')
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->dehydrateStateUsing(fn (string $state): string => Hash::make($state)),
            Select::make('roles')->label('Roller')->multiple()->searchable()
                ->options(fn (): array => Role::query()->where('guard_name', 'web')->pluck('name', 'id')->all())
                ->visible(fn (): bool => Gate::allows('users.assignRoles')),
        ]);
    }

    /** @param array<string, mixed> $data */
    public static function saveUser(array $data, ?User $record = null): User
    {
        Gate::authorize($record ? 'update' : 'create', $record ?? User::class);

        return DB::transaction(function () use ($data, $record): User {
            if (array_key_exists('roles', $data)) {
                Gate::authorize('users.assignRoles');
            }

            $user = $record ?? new User;
            $user->fill(collect($data)->only(['name', 'email', 'password'])->all());
            $user->save();

            if (array_key_exists('roles', $data)) {
                $user->syncRoles(Role::query()->where('guard_name', 'web')->whereKey($data['roles'])->get());
            }

            return $user;
        });
    }

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn (Builder $query): Builder => $query->with('roles'))
            ->columns([
                TextColumn::make('name')->label('Ad soyad')->searchable()->sortable(),
                TextColumn::make('email')->label('E-posta')->searchable()->sortable(),
                TextColumn::make('roles.name')->label('Roller')->badge(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    ->mutateRecordDataUsing(fn (array $data, User $record): array => [...$data, 'password' => null, 'roles' => $record->roles()->pluck('roles.id')->all()])
                    ->using(function (User $record, array $data, EditAction $action): User {
                        try {
                            return static::saveUser($data, $record);
                        } catch (ValidationException $exception) {
                            $statePath = 'mountedActions.'.$action->getNestingIndex().'.data.';

                            throw ValidationException::withMessages(
                                collect($exception->errors())->mapWithKeys(fn (array $messages, string $field): array => [$statePath.$field => $messages])->all(),
                            );
                        }
                    }),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageUsers::route('/')];
    }
}
