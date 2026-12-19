<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\Role;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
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

    protected static string|UnitEnum|null $navigationGroup = 'Kullanıcı Yönetimi';

    protected static ?string $modelLabel = 'Kullanıcı';

    protected static ?string $pluralModelLabel = 'Kullanıcılar';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 2])->columnSpanFull()->schema([
                Section::make('Kullanıcı bilgileri')->columnSpan(1)->schema([
                    TextInput::make('name')->label('Ad soyad')->required()->maxLength(255),
                    TextInput::make('email')->label('E-posta')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
                ]),
                Section::make('Erişim bilgileri')->columnSpan(1)->schema([
                    TextInput::make('password')->label('Şifre')->password()->revealable()->minLength(12)
                        ->required(fn (string $operation): bool => $operation === 'create')
                        ->dehydrated(fn (?string $state): bool => filled($state))
                        ->dehydrateStateUsing(fn (string $state): string => Hash::make($state)),
                    Select::make('roles')->label('Roller')->multiple()->searchable()
                        ->options(fn (): array => Role::query()->where('guard_name', 'web')->pluck('name', 'id')->all())
                        ->visible(fn (): bool => Gate::allows('users.assignRoles')),
                ]),
            ]),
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
                TextColumn::make('id')->label('Kayıt no')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('name')->label('Ad soyad')->searchable()->sortable()->toggleable(),
                TextColumn::make('email')->label('E-posta')->searchable()->sortable()->toggleable(),
                TextColumn::make('roles.name')->label('Roller')->badge()->toggleable(),
                TextColumn::make('email_verified_at')->label('E-posta doğrulama tarihi')->dateTime('d.m.Y H:i')->placeholder('Doğrulanmadı')
                    ->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Oluşturulma tarihi')->dateTime('d.m.Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')->label('Güncellenme tarihi')->dateTime('d.m.Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deleted_at')->label('Silinme tarihi')->dateTime('d.m.Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->columnManager()->reorderableColumns()->persistColumnsInSession()->persistFiltersInSession()
            ->columnManagerTriggerAction(fn (Action $action): Action => $action->button()->label('Sütunlar'))
            ->filtersTriggerAction(fn (Action $action): Action => $action->button()->label('Filtreler'))
            ->filtersResetAction(fn (Action $action): Action => $action->label('Filtreleri sıfırla'))
            ->filters([
                TrashedFilter::make()->label('Çöp kutusu')->placeholder('Silinmemiş kayıtlar')->trueLabel('Tüm kayıtlar')->falseLabel('Yalnızca silinen kayıtlar'),
                SelectFilter::make('roles')->label('Roller')->multiple()->searchable()->preload()
                    ->relationship('roles', 'name', modifyQueryUsing: fn (Builder $query): Builder => $query->where('guard_name', 'web')),
                TernaryFilter::make('email_verified_at')->label('E-posta doğrulaması')->nullable()
                    ->placeholder('Tümü')->trueLabel('Doğrulanmış')->falseLabel('Doğrulanmamış'),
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
                RestoreAction::make()->label('Geri yükle')->authorize(fn (User $record): bool => Gate::allows('restore', $record)),
                ForceDeleteAction::make()->label('Kalıcı sil')->authorize(fn (User $record): bool => Gate::allows('forceDelete', $record)),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageUsers::route('/')];
    }
}
