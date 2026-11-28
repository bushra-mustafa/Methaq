<?php

declare(strict_types=1);

use App\Domains\Editor\Enums\TemplatePreset;
use App\Domains\Events\Enums\EventCategory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('templates')
            ->where('slug', TemplatePreset::QiranSand->value)
            ->where('name', 'عقد قران رملي')
            ->update(['category' => EventCategory::MarriageContract->value]);
    }

    public function down(): void
    {
        DB::table('templates')
            ->where('slug', TemplatePreset::QiranSand->value)
            ->where('name', 'عقد قران رملي')
            ->update(['category' => EventCategory::Wedding->value]);
    }
};
