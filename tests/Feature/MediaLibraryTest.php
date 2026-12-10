<?php

use Godrade\Trame\Media\MediaProvider;
use Godrade\Trame\Media\SpatieMediaProvider;
use Godrade\Trame\Models\Media;
use Godrade\Trame\Models\MediaLibrary;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

function uploadImage(string $name): int
{
    return app(MediaProvider::class)->store(UploadedFile::fake()->image($name, 40, 40))->id;
}

describe('local disk library', function () {
    beforeEach(function () {
        Storage::fake('public');
        Gate::define('trame.view', fn ($user = null) => true);
        Gate::define('trame.edit', fn ($user = null) => true);
        $this->actingAs(trameUser());
    });

    it('filters the list by file name, case-insensitively and literally', function () {
        uploadImage('Summer-Beach.jpg');
        uploadImage('winter.jpg');
        uploadImage('100%_sure.jpg');

        $names = fn (string $q) => collect($this->getJson(route('trame.api.media.index', ['q' => $q]))->assertOk()->json('data'))->pluck('name')->all();

        expect($names('beach'))->toBe(['Summer-Beach.jpg'])
            ->and($names('%'))->toBe(['100%_sure.jpg'])
            ->and($names('zzz'))->toBe([])
            ->and($names(''))->toHaveCount(3);
    });

    it('reports the page size and total with a search', function () {
        uploadImage('a.jpg');
        uploadImage('b.jpg');

        $this->getJson(route('trame.api.media.index', ['q' => 'a.jpg']))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('per_page', 30);
    });

    it('deletes a media with its files', function () {
        $id = uploadImage('gone.jpg');
        $path = Media::query()->findOrFail($id)->path;
        Storage::disk('public')->assertExists($path);

        $this->deleteJson(route('trame.api.media.destroy', ['media' => $id]))->assertNoContent();

        expect(Media::query()->find($id))->toBeNull();
        Storage::disk('public')->assertMissing($path);
        $this->getJson(route('trame.api.media.show', ['media' => $id]))->assertNotFound();
        $this->deleteJson(route('trame.api.media.destroy', ['media' => $id]))->assertNotFound();
        $this->deleteJson(route('trame.api.media.destroy', ['media' => 'abc']))->assertNotFound();
    });

    it('refuses deletion to a viewer without edit rights', function () {
        Gate::define('trame.edit', fn ($user = null) => false);
        $id = uploadImage('kept.jpg');

        $this->deleteJson(route('trame.api.media.destroy', ['media' => $id]))->assertForbidden();

        expect(Media::query()->find($id))->not->toBeNull();
    });
});

describe('spatie library', function () {
    beforeEach(function () {
        (include __DIR__.'/../../vendor/spatie/laravel-medialibrary/database/migrations/create_media_table.php.stub')->up();

        Storage::fake('public');
        config(['media-library.disk_name' => 'public', 'trame.media.provider' => SpatieMediaProvider::class]);
        app()->forgetInstance(MediaProvider::class);
    });

    it('searches on the name and the file name', function () {
        $provider = app(MediaProvider::class);
        $provider->store(UploadedFile::fake()->image('holiday.png', 10, 10));
        $provider->store(UploadedFile::fake()->image('office.png', 10, 10));

        $result = $provider->list(1, 30, 'HOLI');

        expect($result['total'])->toBe(1)
            ->and($result['data'][0]->name)->toBe('holiday.png')
            ->and($provider->list(1, 30, 'png')['total'])->toBe(2);
    });

    it('deletes only media of the Trame library', function () {
        $provider = app(MediaProvider::class);
        $own = $provider->store(UploadedFile::fake()->image('own.png', 10, 10))->id;
        $foreign = MediaLibrary::named('other')->addMedia(UploadedFile::fake()->image('other.png', 10, 10))->toMediaCollection('trame');
        $avatar = MediaLibrary::named()->addMedia(UploadedFile::fake()->image('avatar.png', 10, 10))->toMediaCollection('avatars');

        expect($provider->delete($foreign->id))->toBeFalse()
            ->and($provider->delete($avatar->id))->toBeFalse()
            ->and($provider->delete($own))->toBeTrue()
            ->and($provider->find($own))->toBeNull()
            ->and($foreign->fresh())->not->toBeNull()
            ->and($avatar->fresh())->not->toBeNull();
    });
});
