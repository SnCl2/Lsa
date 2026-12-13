<?php

namespace Tests\Feature;

use App\Models\Inspection;
use App\Models\Role;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class UploadLimitsTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role, string $email): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->roles()->attach(Role::firstOrCreate(['name' => $role])->id);
        return $user;
    }

    private function baseWorkPayload(): array
    {
        return [
            'name_of_applicant' => 'Alice Applicant',
            'number_of_applicants' => '1',
        ];
    }

    private function baseInspectionPayload(): array
    {
        return [
            'bank_branch' => 'SBI Central',
            'phone_no' => '9876543210',
            'representative' => 'Mr. Rep',
            'applicant_name' => 'Alice Applicant',
            'address' => '12 Street',
            'property_type' => 'Flat',
            'nature_property' => 'Residential',
            'lift_available' => 'No',
            'garage_available' => 'No',
            'occupied_by' => 'Owner',
            'flooring_type' => 'Tiles',
            'wiring_type' => 'Concealed',
            'plot_demarcated' => 'Yes',
        ];
    }

    public function test_work_store_rejects_pdf_larger_than_5mb()
    {
        $admin = $this->userWithRole('Super Admin', 'upl1@example.com');
        $this->assertSame(0, Work::count());

        $response = $this->actingAs($admin)->post(route('works.store'), [
            ...$this->baseWorkPayload(),
            'pdf_1' => UploadedFile::fake()->create('report.pdf', 6000, 'application/pdf'), // 6MB > 5MB
        ]);

        $response->assertSessionHasErrors('error');
        $this->assertStringContainsString('pdf 1', session('errors')->first('error'));
        $this->assertSame(0, Work::count());
    }

    public function test_work_store_accepts_pdf_within_the_5mb_limit()
    {
        $admin = $this->userWithRole('Super Admin', 'upl2@example.com');

        $this->actingAs($admin)->post(route('works.store'), [
            ...$this->baseWorkPayload(),
            'pdf_1' => UploadedFile::fake()->create('report.pdf', 1, 'application/pdf'), // 1KB
        ]);

        $work = Work::where('name_of_applicant', 'Alice Applicant')->first();
        $this->assertNotNull($work, 'A 1KB pdf must create the work.');
        $this->assertNotEmpty($work->pdf_1, 'The pdf path must be stored on the work.');
    }

    public function test_inspection_store_rejects_image_larger_than_2mb()
    {
        if (!extension_loaded('gd')) {
            $this->markTestSkipped('GD is required to generate a real oversized JPEG.');
        }

        $jpeg = $this->largeRealJpeg();
        $admin = $this->userWithRole('Super Admin', 'upl3@example.com');
        $work = Work::factory()->create(['status' => 'New File']);
        $this->assertSame(0, Inspection::count());

        $response = $this->actingAs($admin)->post(route('inspections.store', $work->id), [
            ...$this->baseInspectionPayload(),
            'uploaded_images' => [new UploadedFile($jpeg, 'photo.jpg', null, null, true)],
        ]);

        $response->assertSessionHasErrors('error');
        $this->assertSame(0, Inspection::count());
    }

    public function test_inspection_store_accepts_small_image()
    {
        if (!extension_loaded('gd')) {
            $this->markTestSkipped('GD is required to generate a real JPEG.');
        }

        $jpeg = $this->smallRealJpeg();
        $admin = $this->userWithRole('Super Admin', 'upl4@example.com');
        $work = Work::factory()->create(['status' => 'New File']);

        $this->actingAs($admin)->post(route('inspections.store', $work->id), [
            ...$this->baseInspectionPayload(),
            'uploaded_images' => [new UploadedFile($jpeg, 'photo.jpg', null, null, true)],
        ]);

        $inspection = Inspection::first();
        $this->assertNotNull($inspection, 'A small jpeg must create the inspection.');
        $this->assertCount(1, $inspection->uploaded_images);
    }

    /** A real, decodable JPEG over 2MB (the oversized-image case). */
    private function largeRealJpeg(): string
    {
        $img = imagecreatetruecolor(1200, 1200);
        // Random noise does not compress: 1200x1200 at Q100 weighs several MB.
        for ($y = 0; $y < 1200; $y++) {
            for ($x = 0; $x < 1200; $x++) {
                imagesetpixel($img, $x, $y, (int) random_int(0, 16777215));
            }
        }
        $path = tempnam(sys_get_temp_dir(), 'upl_').'.jpg';
        imagejpeg($img, $path, 100);
        imagedestroy($img);

        if (filesize($path) < 2048 * 1024) {
            unlink($path);
            $this->markTestSkipped('Generated JPEG came out under 2MB; cannot exercise the limit.');
        }

        return $path;
    }

    /** A small, decodable JPEG (the happy path). */
    private function smallRealJpeg(): string
    {
        $img = imagecreatetruecolor(10, 10);
        imagefilledrectangle($img, 0, 0, 9, 9, 0x336699);
        $path = tempnam(sys_get_temp_dir(), 'upl_small_').'.jpg';
        imagejpeg($img, $path, 80);
        imagedestroy($img);

        return $path;
    }
}
