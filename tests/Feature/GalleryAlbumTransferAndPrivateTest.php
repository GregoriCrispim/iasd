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

class GalleryAlbumTransferAndPrivateTest extends TestCase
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
            'email' => $role.'+transfer@example.com',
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
            'is_private' => false,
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

    public function test_admin_can_move_selected_photos_to_existing_album(): void
    {
        $admin = $this->userWithRole('admin');
        [$source, $photo] = $this->albumWithPhoto('Origem', $admin, 'a.jpg');
        [$target] = $this->albumWithPhoto('Destino', $admin, 'b.jpg');

        $this->actingAs($admin, 'admin')
            ->postJson(route('admin.galeria.photos.transfer', $source), [
                'photo_ids' => [$photo->id],
                'action' => 'move',
                'destination_mode' => 'existing',
                'target_album_id' => $target->id,
            ])
            ->assertOk()
            ->assertJsonPath('action', 'move');

        $this->assertDatabaseHas('gallery_photos', [
            'id' => $photo->id,
            'gallery_album_id' => $target->id,
        ]);
        $this->assertDatabaseHas('gallery_face_descriptors', [
            'gallery_photo_id' => $photo->id,
            'gallery_album_id' => $target->id,
        ]);
        $this->assertTrue(Storage::disk('galeria')->exists($target->id.'/a.jpg'));
    }

    public function test_admin_can_copy_photos_into_new_album(): void
    {
        $admin = $this->userWithRole('admin');
        [$source, $photo] = $this->albumWithPhoto('Origem', $admin, 'copia.jpg');

        $response = $this->actingAs($admin, 'admin')
            ->postJson(route('admin.galeria.photos.transfer', $source), [
                'photo_ids' => [$photo->id],
                'action' => 'copy',
                'destination_mode' => 'new',
                'new_album_title' => 'Novo álbum',
                'new_album_event_date' => '2026-12-01',
                'new_album_is_published' => '0',
            ])
            ->assertOk()
            ->assertJsonPath('action', 'copy');

        $targetId = (int) $response->json('target.id');
        $this->assertDatabaseHas('gallery_albums', [
            'id' => $targetId,
            'title' => 'Novo álbum',
        ]);
        $this->assertDatabaseHas('gallery_photos', [
            'id' => $photo->id,
            'gallery_album_id' => $source->id,
        ]);
        $this->assertSame(1, GalleryPhoto::query()->where('gallery_album_id', $targetId)->count());
    }

    public function test_private_album_is_hidden_from_public_index_and_requires_password(): void
    {
        $admin = $this->userWithRole('admin');
        $album = GalleryAlbum::create([
            'title' => 'Ensaio privado',
            'slug' => 'ensaio-privado-'.uniqid(),
            'is_published' => false,
            'is_private' => true,
            'private_token' => 'tokenprivado123456789012345678901234567',
            'created_by' => $admin->id,
        ]);
        $album->setPrivatePassword('segredo123');
        $album->save();

        $this->get(route('galeria'))
            ->assertOk()
            ->assertDontSee('Ensaio privado', false);

        $this->get(route('galeria.privado.show', $album->private_token))
            ->assertOk()
            ->assertSee('Informe a senha');

        $this->post(route('galeria.privado.unlock', $album->private_token), [
            'password' => 'errada',
        ])->assertSessionHasErrors('password');

        $this->post(route('galeria.privado.unlock', $album->private_token), [
            'password' => 'segredo123',
        ])->assertRedirect(route('galeria.privado.show', $album->private_token));

        $this->get(route('galeria.privado.show', $album->private_token))
            ->assertOk()
            ->assertSee('Ensaio privado');
    }

    public function test_creating_private_album_generates_token_and_hides_from_listing(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.galeria.store'), [
                'title' => 'Casamento privado',
                'event_date' => '2026-12-08',
                'is_published' => '1',
                'is_private' => '1',
                'private_password' => 'chave123',
            ])
            ->assertRedirect();

        $album = GalleryAlbum::query()->where('title', 'Casamento privado')->first();
        $this->assertNotNull($album);
        $this->assertTrue($album->is_private);
        $this->assertFalse($album->is_published);
        $this->assertNotEmpty($album->private_token);
        $this->assertTrue($album->checkPrivatePassword('chave123'));
    }

    public function test_colaborador_cannot_disable_private_album_or_change_password(): void
    {
        $admin = $this->userWithRole('admin');
        $colaborador = $this->userWithRole('fotografia_colaborador');

        $album = GalleryAlbum::create([
            'title' => 'Privado do colaborador',
            'slug' => 'privado-colab-'.uniqid(),
            'is_published' => false,
            'is_private' => true,
            'private_token' => 'tokencolab123456789012345678901234567890',
            'created_by' => $colaborador->id,
        ]);
        $album->setPrivatePassword('antiga123');
        $album->save();

        $this->actingAs($colaborador, 'admin')
            ->put(route('admin.galeria.update', $album), [
                '_form' => 'edit',
                '_album_id' => $album->id,
                'title' => 'Privado do colaborador',
                'is_published' => '1',
                'is_private' => '0',
                'private_password' => 'nova4567',
            ])
            ->assertRedirect();

        $album->refresh();
        $this->assertTrue($album->is_private);
        $this->assertFalse($album->is_published);
        $this->assertTrue($album->checkPrivatePassword('antiga123'));
        $this->assertFalse($album->checkPrivatePassword('nova4567'));
    }

    public function test_fotografia_lider_can_update_private_password(): void
    {
        $lider = $this->userWithRole('fotografia_lider');
        $album = GalleryAlbum::create([
            'title' => 'Privado do líder',
            'slug' => 'privado-lider-'.uniqid(),
            'is_published' => false,
            'is_private' => true,
            'private_token' => 'tokenlider123456789012345678901234567890',
            'created_by' => $lider->id,
        ]);
        $album->setPrivatePassword('antiga123');
        $album->save();

        $this->actingAs($lider, 'admin')
            ->put(route('admin.galeria.update', $album), [
                '_form' => 'edit',
                '_album_id' => $album->id,
                'title' => 'Privado do líder',
                'is_published' => '0',
                'is_private' => '1',
                'private_password' => 'nova4567',
            ])
            ->assertRedirect();

        $album->refresh();
        $this->assertTrue($album->is_private);
        $this->assertTrue($album->checkPrivatePassword('nova4567'));
    }
}
