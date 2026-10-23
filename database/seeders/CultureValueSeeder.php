<?php

namespace Database\Seeders;

use App\Models\CultureValue;
use Illuminate\Database\Seeder;

class CultureValueSeeder extends Seeder
{
    public const VALUES = ['Colaboração', 'Protagonismo', 'Qualidade', 'Cuidado com as pessoas'];

    /**
     * Seed the company's culture values.
     */
    public function run(): void
    {
        foreach (self::VALUES as $position => $name) {
            CultureValue::updateOrCreate(['name' => $name], ['position' => $position]);
        }
    }
}
