<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** An administrator may publish an unpaid event: it is settled by a zero-amount completed order (gateway admin_grant). */
return new class extends Migration
{
    public function up(): void
    {
        $this->constrain("'stripe', 'tap', 'manual_transfer', 'free_offer', 'admin_grant'", "'free_offer', 'admin_grant'");
    }

    public function down(): void
    {
        $this->constrain("'stripe', 'tap', 'manual_transfer', 'free_offer'", "'free_offer'");
    }

    private function constrain(string $gateways, string $zeroAmountGateways): void
    {
        DB::statement('ALTER TABLE `orders` DROP CHECK `orders_gateway_check`');
        DB::statement("ALTER TABLE `orders` ADD CONSTRAINT `orders_gateway_check` CHECK (gateway IN ({$gateways}))");
        DB::statement('ALTER TABLE `orders` DROP CHECK `orders_amount_check`');
        DB::statement("ALTER TABLE `orders` ADD CONSTRAINT `orders_amount_check` CHECK (amount > 0 OR (gateway IN ({$zeroAmountGateways}) AND amount = 0))");
    }
};
