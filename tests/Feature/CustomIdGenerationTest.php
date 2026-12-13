<?php

namespace Tests\Feature;

use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomIdGenerationTest extends TestCase
{
    use RefreshDatabase;

    /** Create N works for one valuer with sequential custom_ids (month-prefixed). */
    private function seedWorks(string $valuer, int $count): void
    {
        $prefix = strtoupper(now()->format('M'));
        for ($i = 1; $i <= $count; $i++) {
            Work::factory()->create([
                'valuer' => $valuer,
                'custom_id' => $prefix . '-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
            ]);
        }
    }

    public function test_next_id_continues_past_20_works()
    {
        // 22 works: the old 20-row window missed #21/#22 and regenerated DEC-01.
        $this->seedWorks('a', 22);

        $this->assertSame(
            strtoupper(now()->format('M')) . '-23',
            Work::generateNextCustomId('a')
        );
    }

    public function test_next_id_is_unique_per_valuer()
    {
        $this->seedWorks('a', 3);
        $this->seedWorks('b', 1);

        $this->assertSame(
            strtoupper(now()->format('M')) . '-04',
            Work::generateNextCustomId('a')
        );
        $this->assertSame(
            strtoupper(now()->format('M')) . '-02',
            Work::generateNextCustomId('b')
        );
    }

    public function test_new_work_gets_generated_custom_id_on_create()
    {
        $this->seedWorks('a', 2);

        $work = Work::factory()->create(['valuer' => 'a']);

        $this->assertSame(
            strtoupper(now()->format('M')) . '-03',
            $work->custom_id
        );
    }

    public function test_duplicate_custom_id_per_valuer_is_rejected_by_constraint()
    {
        $this->seedWorks('a', 1);

        $prefix = strtoupper(now()->format('M'));
        $this->expectException(\Illuminate\Database\QueryException::class);
        // Same valuer + same custom_id must now fail at the DB level.
        Work::factory()->create(['valuer' => 'a', 'custom_id' => $prefix . '-01']);
    }

    public function test_same_custom_id_is_allowed_across_valuers()
    {
        $prefix = strtoupper(now()->format('M'));
        Work::factory()->create(['valuer' => 'a', 'custom_id' => $prefix . '-01']);

        // The constraint is composite: valuer b may reuse the number.
        $work = Work::factory()->create(['valuer' => 'b', 'custom_id' => $prefix . '-01']);

        $this->assertSame($prefix . '-01', $work->custom_id);
    }
}
