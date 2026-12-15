<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class PreviewCatalogSeeder extends Seeder
{
    public function run(): void
    {
        (new DemoDataSeeder)->previewCatalog();
    }
}
