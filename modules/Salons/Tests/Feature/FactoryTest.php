<?php

namespace Modules\Salons\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Salons\Models\Branch;
use Modules\Salons\Models\Salon;
use Tests\TestCase;

class FactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_salon_and_branch_factories_make_valid_records()
    {
        $salon = Salon::factory()->create();
        $branches = Branch::factory()->count(3)->for($salon)->create();

        $this->assertTrue($salon->is_active);
        $this->assertCount(3, $salon->branches);
        $this->assertTrue($branches->every(fn (Branch $branch) => $branch->salon_id === $salon->id));
        $this->assertFalse(Salon::factory()->inactive()->create()->is_active);
    }

    public function test_a_branch_without_a_salon_gets_its_own()
    {
        $branch = Branch::factory()->create();

        $this->assertNotNull(Salon::find($branch->salon_id));
    }
}
