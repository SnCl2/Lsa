<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentRouteAccessTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::firstOrCreate(['name' => $role])->id);
        return $user;
    }

    public function test_unauthenticated_cannot_open_document_form()
    {
        $work = Work::factory()->create();

        $this->get(route('documents.create', $work->id))
            ->assertStatus(302)
            ->assertRedirect(route('login'));
    }

    public function test_unauthenticated_cannot_upload_document()
    {
        $work = Work::factory()->create();

        $this->post(route('documents.store', $work->id), [
            'document_name' => 'Nope',
        ])->assertStatus(302)->assertRedirect(route('login'));

        $this->assertDatabaseCount('documents', 0);
    }

    public function test_unauthenticated_cannot_delete_document()
    {
        $work = Work::factory()->create();
        $document = $work->documents()->create([
            'document_name' => 'Proof',
            'date_of_issue' => '2026-01-01',
        ]);

        $this->delete(route('documents.destroy', $document->id))
            ->assertStatus(302)
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('documents', ['id' => $document->id]);
    }

    public function test_bank_branch_cannot_manage_documents()
    {
        $user = $this->userWithRole('Bank Branch');
        $work = Work::factory()->create();

        $this->actingAs($user)->get(route('documents.create', $work->id))->assertStatus(403);
        $this->actingAs($user)->post(route('documents.store', $work->id), [])->assertStatus(403);

        $document = $work->documents()->create(['document_name' => 'Proof']);
        $this->actingAs($user)->delete(route('documents.destroy', $document->id))->assertStatus(403);
        $this->assertDatabaseHas('documents', ['id' => $document->id]);
    }

    public function test_accountant_cannot_manage_documents()
    {
        $user = $this->userWithRole('Accountant');
        $work = Work::factory()->create();

        $this->actingAs($user)->get(route('documents.create', $work->id))->assertStatus(403);
    }

    public function test_surveyor_can_open_document_form()
    {
        $user = $this->userWithRole('Surveyor');
        $work = Work::factory()->create();

        $this->actingAs($user)->get(route('documents.create', $work->id))->assertStatus(200);
    }

    public function test_surveyor_can_upload_and_delete_document()
    {
        $user = $this->userWithRole('Surveyor');
        $work = Work::factory()->create();

        $image = \Illuminate\Http\UploadedFile::fake()->image('proof.png');

        $this->actingAs($user)
            ->post(route('documents.store', $work->id), [
                'document_name' => 'Ownership proof',
                'date_of_issue' => '2026-01-01',
                'image' => $image,
            ])
            ->assertRedirect(route('documents.create', $work->id));

        $this->assertDatabaseHas('documents', [
            'work_id' => $work->id,
            'document_name' => 'Ownership proof',
        ]);

        $document = $work->documents()->first();

        $this->actingAs($user)
            ->delete(route('documents.destroy', $document->id))
            ->assertRedirect(route('documents.create', $work->id));

        $this->assertDatabaseMissing('documents', ['id' => $document->id]);
    }
}
