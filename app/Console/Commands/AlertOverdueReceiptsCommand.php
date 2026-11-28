<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domains\Payments\Actions\AlertOverdueReceiptsAction;
use Illuminate\Console\Command;

final class AlertOverdueReceiptsCommand extends Command
{
    protected $signature = 'methaq:alert-overdue-receipts';

    protected $description = 'Email the administrator once for each bank-transfer receipt waiting longer than the review reminder';

    public function handle(AlertOverdueReceiptsAction $alert): int
    {
        $count = $alert->execute();
        $this->info("{$count} administrator alert(s) sent.");

        return self::SUCCESS;
    }
}
