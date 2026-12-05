<?php

namespace Tests\Feature;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DepartmentCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_department_code_is_unique_even_if_display_name_changes(): void
    {
        DB::table('departments')->insert(['code' => 'fixture-creative', 'name' => 'Synthetic Creative']);
        DB::table('departments')->where('code', 'fixture-creative')->update(['name' => 'Renamed Fixture']);

        $this->assertDatabaseHas('departments', ['code' => 'fixture-creative', 'name' => 'Renamed Fixture']);
        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('departments')->insert(['code' => 'fixture-creative', 'name' => 'Duplicate Fixture']);
    }
}
