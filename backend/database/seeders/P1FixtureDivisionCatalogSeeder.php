<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class P1FixtureDivisionCatalogSeeder extends Seeder
{
    public function run(): void
    {
        DB::connection()->transaction(function () {
            $this->write('DEV-CREATIVE', 'Fixture Creative', 1, 1);
            $this->write('DEV-NONCREATIVE', 'Fixture Non-Creative', 0, 1);
        });
    }

    public function write(string $code, string $label, mixed $isCreative, mixed $isActive): void
    {
        if (trim($code) === '' || mb_strlen($code) > 32 || mb_strlen($label) > 128
            || ! in_array($isCreative, [0, 1], true) || ! in_array($isActive, [0, 1], true)) {
            throw new InvalidArgumentException('Invalid division fixture.');
        }

        DB::table('division_catalog')->upsert([[
            'code' => $code,
            'label' => $label,
            'is_creative' => $isCreative,
            'is_active' => $isActive,
        ]], ['code'], ['label', 'is_active']);
    }
}
