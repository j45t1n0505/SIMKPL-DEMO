<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vessel;
use App\Models\VesselDocument;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VesselDocumentAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Storage::fake('local');
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $document = $this->documentWithFile();

        $this->get(route('documents.preview', $document))
            ->assertRedirect(route('filament.portal.auth.login'));

        $this->get(route('documents.download', $document))
            ->assertRedirect(route('filament.portal.auth.login'));
    }

    public function test_authenticated_user_without_permission_receives_forbidden(): void
    {
        $user = User::factory()->create();
        $document = $this->documentWithFile();

        $this->actingAs($user)
            ->get(route('documents.preview', $document))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('documents.download', $document))
            ->assertForbidden();
    }

    public function test_portal_user_can_preview_a_document_inline(): void
    {
        $user = $this->userWithRole('user');
        $document = $this->documentWithFile();

        $response = $this->actingAs($user)->get(route('documents.preview', $document));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('inline', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString($document->file_name, (string) $response->headers->get('Content-Disposition'));
    }

    public function test_portal_user_can_download_a_document_as_an_attachment(): void
    {
        $user = $this->userWithRole('user');
        $document = $this->documentWithFile();

        $response = $this->actingAs($user)->get(route('documents.download', $document));

        $response->assertOk();
        $response->assertDownload($document->file_name);
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
    }

    public function test_missing_file_returns_not_found(): void
    {
        $user = $this->userWithRole('user');
        $document = VesselDocument::factory()
            ->for(Vessel::factory())
            ->create(['file_path' => 'vessel-documents/missing.pdf']);

        $this->actingAs($user)
            ->get(route('documents.preview', $document))
            ->assertNotFound();

        $this->actingAs($user)
            ->get(route('documents.download', $document))
            ->assertNotFound();
    }

    public function test_soft_deleted_document_cannot_be_opened(): void
    {
        $user = $this->userWithRole('user');
        $document = $this->documentWithFile();
        $document->delete();

        $this->actingAs($user)
            ->get(route('documents.preview', $document))
            ->assertNotFound();
    }

    private function documentWithFile(): VesselDocument
    {
        $path = 'vessel-documents/1/sertifikat-uji.pdf';

        Storage::disk('local')->put($path, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF");

        $document = VesselDocument::factory()
            ->for(Vessel::factory())
            ->create([
                'file_path' => $path,
                'file_name' => 'sertifikat-uji.pdf',
                'mime_type' => 'application/pdf',
            ]);

        $this->assertGreaterThan(0, $document->file_size);

        return $document;
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($role);

        return $user;
    }
}
