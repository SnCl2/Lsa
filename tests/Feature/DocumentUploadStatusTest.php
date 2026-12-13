<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class DocumentUploadStatusTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role, string $email): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->roles()->attach(Role::firstOrCreate(['name' => $role])->id);
        return $user;
    }

    private function uploadPdf(User $user, Work $work)
    {
        $file = UploadedFile::fake()->create('report.pdf', 1, 'application/pdf');

        return $this->actingAs($user)->post(
            route('works.uploadDocuments', $work->id),
            ['final_report_pdf' => $file]
        );
    }

    public function test_reporter_upload_moves_work_to_checking()
    {
        $user = $this->userWithRole('Reporter', 'reporter-up@example.com');
        $work = Work::factory()->create(['status' => 'Reporting']);

        $this->uploadPdf($user, $work)->assertRedirect();

        $this->assertSame('Checking', $work->fresh()->status);
        $this->assertNotEmpty($work->fresh()->final_report_pdf);
    }

    public function test_checker_upload_moves_work_to_on_delivery()
    {
        $user = $this->userWithRole('Checker', 'checker-up@example.com');
        $work = Work::factory()->create(['status' => 'Checking']);

        $this->uploadPdf($user, $work)->assertRedirect();

        $this->assertSame('On Delivery', $work->fresh()->status);
    }

    public function test_surveyor_upload_does_not_change_status()
    {
        $user = $this->userWithRole('Surveyor', 'surveyor-up@example.com');
        $work = Work::factory()->create(['status' => 'Surveying']);

        $this->uploadPdf($user, $work)->assertRedirect();

        $this->assertSame('Surveying', $work->fresh()->status);
    }

    public function test_multi_role_user_with_reporter_prefers_checking()
    {
        $user = $this->userWithRole('Checker', 'both-up@example.com');
        $user->roles()->attach(Role::firstOrCreate(['name' => 'Reporter'])->id);
        $work = Work::factory()->create(['status' => 'Checking']);

        $this->uploadPdf($user, $work)->assertRedirect();

        $this->assertSame('Checking', $work->fresh()->status);
    }

    /**
     * documentUpload blocks ANY user holding the Bank Branch role, matching the
     * four toggle endpoints (isBankBranchBlock). A Bank Branch user who is ALSO
     * a Super Admin is still blocked — the old sole-role check would let them
     * through.
     */
    public function test_sole_role_bank_branch_cannot_upload_document()
    {
        $user = $this->userWithRole('Bank Branch', 'bank-branch-up@example.com');
        $work = Work::factory()->create(['status' => 'Checking']);

        $this->uploadPdf($user, $work)->assertRedirect();

        $this->assertEmpty($work->fresh()->final_report_pdf);
    }

    public function test_multi_role_bank_branch_cannot_upload_document()
    {
        $user = $this->userWithRole('Bank Branch', 'bank-branch-super-up@example.com');
        $user->roles()->attach(Role::firstOrCreate(['name' => 'Super Admin'])->id);
        $work = Work::factory()->create(['status' => 'Checking']);

        $this->uploadPdf($user, $work)->assertRedirect();

        $this->assertEmpty($work->fresh()->final_report_pdf);
    }
}
