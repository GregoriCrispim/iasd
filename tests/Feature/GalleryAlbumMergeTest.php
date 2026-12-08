<?php

namespace Tests\Feature;

use App\Models\GalleryAlbum;
use App\Models\GalleryFaceDescriptor;
use App\Models\GalleryPhoto;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GalleryAlbumMergeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['super_admin', 'admin', 'fotografia_lider', 'fotografia_colaborador', 'member'] as $role) {
            Role::query()->firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        Storage::fake('galeria');
    }

    private function userWithRole(string $role): User
    {
        $user = User::create([
            'name' => ucfirst($role),
            'email' => $role.'@example.com',
            'password' => 'senha12345',
            'is_active' => true,
        ]);
        $user->syncRoles([$role]);

        return $user;
    }

    private function albumWithPhoto(string $title, User $uploader, string $filename = 'foto.jpg'): array
    {
        $album = GalleryAlbum::create([
            'title' => $title,
            'slug' => strtolower(str_replace(' ', '-', $title)).'-'.uniqid(),
            'is_published' => true,
            'created_by' => $uploader->id,
        ]);

        $path = $album->id.'/'.$filename;
        $thumb = 'thumbs/'.$album->id.'/'.pathinfo($filename, PATHINFO_FILENAME).'.webp';
        Storage::disk('galeria')->put($path, 'master-'.$filename);
        Storage::disk('galeria')->put($thumb, 'thumb-'.$filename);

        $photo = GalleryPhoto::create([
            'gallery_album_id' => $album->id,
            'path' => $path,
            'original_filename' => $filename,
            'mime_type' => 'image/jpeg',
            'size_bytes' => 20,
            'sort_order' => 1,
            'faces_status' => 'ready',
            'uploaded_by' => $uploader->id,
            'meta_json' => [
                'variants' => [
                    'thumb' => $thumb,
                ],
            ],
        ]);

        $album->update(['cover_photo_id' => $photo->id]);

        GalleryFaceDescriptor::create([
            'gallery_album_id' => $album->id,
            'gallery_photo_id' => $photo->id,
            'face_index' => 0,
            'model_version' => 'test',
            'descriptor' => 'encrypted-descriptor',
        ]);

        return [$album->fresh(), $photo->fresh()];
    }

    public function test_admin_can_merge_source_album_into_target_album(): void
    {
        $admin = $this->userWithRole('admin');
        [$source, $sourcePhoto] = $this->albumWithPhoto('Origem', $admin, 'origem.jpg');
        [$target, $targetPhoto] = $this->albumWithPhoto('Destino', $admin, 'destino.jpg');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.galeria.merge'), [
                'source_album_id' => $source->id,
                'target_album_id' => $target->id,
            ])
            ->assertRedirect(route('admin.galeria.show', $target));

        $this->assertDatabaseMissing('gallery_albums', ['id' => $source->id]);
        $this->assertDatabaseHas('gallery_photos', [
            'id' => $sourcePhoto->id,
            'gallery_album_id' => $target->id,
        ]);
        $this->assertDatabaseHas('gallery_photos', [
            'id' => $targetPhoto->id,
            'gallery_album_id' => $target->id,
        ]);
        $this->assertSame(2, $target->fresh()->photos()->count());
        $this->assertDatabaseHas('gallery_face_descriptors', [
            'gallery_photo_id' => $sourcePhoto->id,
            'gallery_album_id' => $target->id,
        ]);

        $moved = $sourcePhoto->fresh();
        $this->assertSame($target->id.'/origem.jpg', $moved->path);
        $this->assertTrue(Storage::disk('galeria')->exists($moved->path));
        $this->assertTrue(Storage::disk('galeria')->exists($moved->meta_json['variants']['thumb']));
        $this->assertFalse(Storage::disk('galeria')->exists($source->id.'/origem.jpg'));
        $this->assertSame($targetPhoto->id, $target->fresh()->cover_photo_id);
    }

    public function test_fotografia_lider_can_merge_albums(): void
    {
        $lider = $this->userWithRole('fotografia_lider');
        [$source] = $this->albumWithPhoto('A', $lider, 'a.jpg');
        [$target] = $this->albumWithPhoto('B', $lider, 'b.jpg');

        $this->actingAs($lider, 'admin')
            ->post(route('admin.galeria.merge'), [
                'source_album_id' => $source->id,
                'target_album_id' => $target->id,
            ])
            ->assertRedirect(route('admin.galeria.show', $target));

        $this->assertDatabaseMissing('gallery_albums', ['id' => $source->id]);
    }

    public function test_fotografia_colaborador_cannot_merge_albums(): void
    {
        $colaborador = $this->userWithRole('fotografia_colaborador');
        [$source] = $this->albumWithPhoto('A', $colaborador, 'a.jpg');
        [$target] = $this->albumWithPhoto('B', $colaborador, 'b.jpg');

        $this->actingAs($colaborador, 'admin')
            ->post(route('admin.galeria.merge'), [
                'source_album_id' => $source->id,
                'target_album_id' => $target->id,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('gallery_albums', ['id' => $source->id]);
    }

    public function test_merge_rejects_same_album_ids(): void
    {
        $admin = $this->userWithRole('super_admin');
        [$album] = $this->albumWithPhoto('Único', $admin, 'unico.jpg');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.galeria.index'))
            ->post(route('admin.galeria.merge'), [
                'source_album_id' => $album->id,
                'target_album_id' => $album->id,
            ])
            ->assertRedirect(route('admin.galeria.index'))
            ->assertSessionHasErrors('source_album_id');
    }
}
