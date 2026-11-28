<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The transfer details the owner states with a receipt, so an administrator can match the bank
 * movement to the order. The receipt check constraint from the manual-transfer migration is untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('transfer_reference', 16)->nullable()->after('reviewed_at');
            $table->date('transfer_date')->nullable()->after('transfer_reference');
            $table->unsignedBigInteger('transferred_amount_minor')->nullable()->after('transfer_date');
            $table->foreignId('bank_account_id')->nullable()->after('transferred_amount_minor')->constrained('bank_accounts')->restrictOnDelete();
            $table->dateTime('review_alerted_at', 6)->nullable()->after('bank_account_id');
            $table->index('transfer_reference');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['transfer_reference']);
            $table->dropConstrainedForeignId('bank_account_id');
            $table->dropColumn(['transfer_reference', 'transfer_date', 'transferred_amount_minor', 'review_alerted_at']);
        });
    }
};
