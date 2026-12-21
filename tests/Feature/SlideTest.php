<?php

use App\Filament\Resources\Slides\Pages\CreateSlide;
use App\Filament\Resources\Slides\Pages\EditSlide;
use App\Filament\Resources\Slides\Pages\ListSlides;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Slide;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    app()->setLocale('tr');
});

test('slide permissions grant only the named ability', function (string $ability) {
    $user = User::factory()->create();
    $permission = Permission::findOrCreate('slides.'.$ability);
    $user->givePermissionTo($permission);
    $slide = Slide::factory()->create();
    if (in_array($ability, ['restore', 'forceDelete'])) {
        $slide->delete();
    }
    $subject = in_array($ability, ['viewAny', 'create']) ? Slide::class : $slide;

    expect(Gate::forUser($user)->allows($ability, $subject))->toBeTrue();
    $user->revokePermissionTo($permission);
    expect(Gate::forUser($user->fresh())->allows($ability, $subject))->toBeFalse();
})->with(['viewAny', 'view', 'create', 'update', 'delete', 'restore', 'forceDelete']);

test('read only users cannot access create or edit slides or write actions', function () {
    $user = User::factory()->create();
    foreach (['panel.access', 'slides.viewAny', 'slides.view'] as $name) {
        $user->givePermissionTo(Permission::findOrCreate($name));
    }
    $slide = Slide::factory()->create();
    $this->actingAs($user);
    $this->get('/admin/slides/create')->assertForbidden();
    $this->get('/admin/slides/'.$slide->id.'/edit')->assertForbidden();
    Livewire::test(ListSlides::class)->assertActionHidden('create')
        ->assertActionHidden(TestAction::make('edit')->table($slide))
        ->assertActionHidden(TestAction::make('delete')->table($slide));
});

test('slide trash filters restoration and permanent deletion preserve permissions', function () {
    $user = User::factory()->create();
    foreach (['slides.viewAny', 'slides.delete', 'slides.restore', 'slides.forceDelete'] as $name) {
        $user->givePermissionTo(Permission::findOrCreate($name));
    }
    $this->actingAs($user);
    $slide = Slide::factory()->create(['is_active' => true]);
    Livewire::test(ListSlides::class)->callAction(TestAction::make('delete')->table($slide));
    $this->assertSoftDeleted($slide);
    Livewire::test(ListSlides::class)->assertCanNotSeeTableRecords([$slide])->filterTable('trashed', false)
        ->assertCanSeeTableRecords([$slide])->callAction(TestAction::make('restore')->table($slide));
    $this->assertNotSoftDeleted($slide);
    $slide->fresh()->delete();
    Livewire::test(ListSlides::class)->filterTable('trashed', false)->callAction(TestAction::make('forceDelete')->table($slide));
    $this->assertModelMissing($slide);
});

test('slide filters and sorting use the requested publication state', function () {
    $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN)));
    $first = Slide::factory()->create(['title' => 'A Sayfa', 'is_active' => true]);
    $second = Slide::factory()->create(['title' => 'Z Sayfa', 'is_active' => false]);
    Livewire::test(ListSlides::class)->sortTable('title', 'desc')->assertCanSeeTableRecords([$second, $first], inOrder: true)
        ->filterTable('is_active', true)->assertCanSeeTableRecords([$first])->assertCanNotSeeTableRecords([$second]);
    Livewire::test(ListSlides::class)->assertCanNotSeeTableRecords([$second])->resetTableFilters()->assertCanSeeTableRecords([$first, $second]);
});

test('home shows only ordered published slides and hides controls when unnecessary', function () {
    $this->get('/')->assertOk()->assertDontSee('data-slide-controls', false);
    Slide::query()->delete();
    $this->get('/')->assertOk()->assertDontSee('data-home-slider', false);
    Slide::factory()->create(['title' => 'Son slayt', 'sort_order' => 3]);
    Slide::factory()->create(['title' => 'İlk slayt', 'sort_order' => 1]);
    Slide::factory()->create(['title' => 'Gizli slayt', 'is_active' => false]);
    $this->get('/')->assertOk()->assertSeeInOrder(['İlk slayt', 'Son slayt'])->assertDontSee('Gizli slayt')->assertSee('Sonraki slayt');
});

test('admin creates and edits a slide with a safe link and image', function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN)));
    Livewire::test(CreateSlide::class)->fillForm(['title' => 'Yeni slayt', 'primary_label' => 'İncele', 'primary_url' => 'javascript:alert(1)'])
        ->call('create')->assertHasFormErrors(['primary_url']);
    Livewire::test(CreateSlide::class)->fillForm(['title' => 'Yeni slayt', 'primary_label' => 'İncele', 'primary_url' => '/urunler', 'background' => UploadedFile::fake()->image('panel.jpg')])
        ->call('create')->assertHasNoFormErrors();
    $slide = Slide::whereTitle('Yeni slayt')->firstOrFail();
    $image = $slide->getFirstMedia('background');
    expect($image)->not->toBeNull();
    $background = $slide->backgroundImage();
    expect($background['srcset'])->not->toBeEmpty();
    $this->get('/')->assertSee($background['src'], false)->assertSee($background['srcset'], false)->assertDontSee($image->getUrl(), false)->assertSee('Yeni slayt');
    $image->update(['generated_conversions' => []]);
    $fallback = $slide->refresh()->backgroundImage();
    $this->get('/')->assertOk()->assertSee($fallback['src'], false)->assertDontSee($image->getUrl('mobile'), false);
    Livewire::test(EditSlide::class, ['record' => $slide->id])->fillForm(['title' => 'Düzenlenen slayt', 'is_active' => false])->call('save')->assertHasNoFormErrors();
    expect($slide->refresh()->title)->toBe('Düzenlenen slayt');
    $this->get('/')->assertDontSee('Düzenlenen slayt');
});

test('slide recovery requires separate web permissions', function () {
    $user = User::factory()->create();
    $slide = Slide::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate('slides.delete', 'web'));
    $slide->delete();
    Permission::findOrCreate('slides.restore', 'api');
    expect($user->can('restore', $slide))->toBeFalse()
        ->and($user->can('forceDelete', $slide))->toBeFalse();
    $user->givePermissionTo(Permission::findOrCreate('slides.restore', 'web'));
    expect($user->can('restore', $slide))->toBeTrue()
        ->and($user->can('forceDelete', $slide))->toBeFalse();
});

test('slide media survives trash and is removed on permanent deletion', function () {
    Storage::fake('public');
    $slide = Slide::factory()->create();
    $image = $slide->addMedia(UploadedFile::fake()->image('panel.jpg'))->toMediaCollection('background');
    $path = $image->getPathRelativeToRoot();
    $slide->delete();
    Storage::disk('public')->assertExists($path);
    $slide->restore();
    expect($slide->fresh()->getFirstMedia('background')->id)->toBe($image->id);
    $slide->delete();
    $slide->forceDelete();
    Storage::disk('public')->assertMissing($path);
});
