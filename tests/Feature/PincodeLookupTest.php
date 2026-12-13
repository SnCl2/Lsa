<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Issue 14: getPostOfficeByPincode used to re-read and re-parse the whole
 * storage/app/public/pin_codes.json on every request. It now serves lookups
 * from a parsed, cached index keyed on the file's mtime+size (so a replaced
 * file re-warms). These tests pin the endpoint's output and confirm the index
 * is cached rather than re-parsed.
 */
class PincodeLookupTest extends TestCase
{
    use RefreshDatabase;

    private string $path;

    protected function setUp(): void
    {
        parent::setUp();
        $this->path = storage_path('app/public/pin_codes.json');
        $this->writeFixture();
    }

    protected function tearDown(): void
    {
        Cache::flush();
        File::delete($this->path);
        parent::tearDown();
    }

    private function writeFixture(): void
    {
        // One pincode with duplicate office names (exercises array_unique),
        // one pincode with a single office.
        File::put($this->path, implode("\n", [
            json_encode(['PINCODE' => '110001', 'OFFICE NAME' => 'Delhi Cantonments PO']),
            json_encode(['PINCODE' => '110001', 'OFFICE NAME' => 'Delhi Cantonments PO']),
            json_encode(['PINCODE' => '110001', 'OFFICE NAME' => 'Karam Pocha Sub Post Office']),
            json_encode(['PINCODE' => '110002', 'OFFICE NAME' => 'Civil Lines PO']),
            '', // blank line must be skipped
        ]));
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::firstOrCreate(['name' => 'Super Admin'])->id);
        return $user;
    }

    public function test_known_pincode_returns_its_unique_offices()
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->getJson(
            route('api.pincode.lookup', ['pincode' => '110001'])
        );

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonPath('post_offices.0', 'Delhi Cantonments PO')
            ->assertJsonPath('post_offices.1', 'Karam Pocha Sub Post Office');

        // Duplicates collapsed; a second known pincode also resolves.
        $this->assertCount(2, $response->json('post_offices'));
        $this->assertSame(
            ['Civil Lines PO'],
            $this->actingAs($admin)
                ->getJson(route('api.pincode.lookup', ['pincode' => '110002']))
                ->json('post_offices')
        );
    }

    public function test_unknown_pincode_is_a_404()
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->getJson(
            route('api.pincode.lookup', ['pincode' => '999999'])
        );

        $response->assertStatus(404)
            ->assertJson(['error' => 'No post office found for this pincode']);
    }

    public function test_missing_file_is_a_404()
    {
        File::delete($this->path);
        $admin = $this->admin();

        $response = $this->actingAs($admin)->getJson(
            route('api.pincode.lookup', ['pincode' => '110001'])
        );

        $response->assertStatus(404)
            ->assertJson(['error' => 'Pincode data not found']);
    }

    public function test_the_parsed_index_is_cached()
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->getJson(route('api.pincode.lookup', ['pincode' => '110001']));

        // The endpoint now reads a parsed index, not the raw file, so after a
        // lookup there must be a cache entry holding it. The key is derived
        // from the file's mtime+size, exactly as the controller computes it.
        $signature = filemtime($this->path) . ':' . filesize($this->path);
        $this->assertTrue(
            Cache::has('pin_codes_index:' . md5($signature))
        );
    }
}
