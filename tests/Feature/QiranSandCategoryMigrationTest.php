<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Editor\Enums\TemplatePreset;
use App\Domains\Editor\Models\Template;
use App\Domains\Events\Enums\EventCategory;
use Database\Seeders\TemplateLibrarySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class QiranSandCategoryMigrationTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Template migration tests require the isolated MySQL test database.');
        }

        if (! str_ends_with(DB::connection()->getDatabaseName(), '_test')) {
            throw new \RuntimeException('Refusing to refresh a database without the _test suffix.');
        }
    }

    public function test_seeder_files_the_sand_marriage_contract_under_marriage_contracts(): void
    {
        $this->seed(TemplateLibrarySeeder::class);

        $this->assertSame(EventCategory::MarriageContract, Template::query()->where('slug', TemplatePreset::QiranSand->value)->sole()->category);
    }

    public function test_migration_moves_only_the_existing_sand_marriage_contract_template(): void
    {
        $this->seed(TemplateLibrarySeeder::class);
        $sand = Template::query()->where('slug', TemplatePreset::QiranSand->value)->sole();
        $powder = Template::query()->where('slug', TemplatePreset::PowderGold->value)->sole();
        DB::table('templates')->where('id', $sand->getKey())->update(['category' => EventCategory::Wedding->value]);
        DB::table('templates')->where('id', $powder->getKey())->update(['category' => EventCategory::Wedding->value]);

        $migration = require database_path('migrations/2026_11_28_100212_update_qiran_sand_template_category.php');
        $migration->up();

        $this->assertSame(EventCategory::MarriageContract, Template::query()->whereKey($sand->getKey())->sole()->category);
        $this->assertSame(EventCategory::Wedding, Template::query()->whereKey($powder->getKey())->sole()->category);

        DB::table('templates')->where('id', $sand->getKey())->update(['category' => EventCategory::Wedding->value]);
        $migration->down();
        $this->assertSame(EventCategory::Wedding, Template::query()->whereKey($sand->getKey())->sole()->category);
    }
}
