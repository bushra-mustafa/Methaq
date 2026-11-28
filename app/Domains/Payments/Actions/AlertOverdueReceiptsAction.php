<?php

declare(strict_types=1);

namespace App\Domains\Payments\Actions;

use App\Domains\Payments\Models\Order;
use App\Domains\Payments\Notifications\OverdueReceiptNotification;
use App\Domains\Payments\Services\LydAmount;
use App\Domains\Payments\Services\PaymentReviewSettings;
use App\Domains\Payments\Services\TransferReference;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Emails the administrator once for each bank-transfer receipt that has waited longer than the
 * review reminder. Each order is claimed before sending, so a repeated run never alerts twice.
 * Without a configured address nothing is claimed, so the alerts start once the address is set.
 */
final class AlertOverdueReceiptsAction
{
    public function __construct(private readonly PaymentReviewSettings $settings) {}

    /** @return int how many administrator alerts were sent */
    public function execute(): int
    {
        $address = trim((string) config('methaq.payment.review_alert_email', ''));
        if ($address === '') {
            Log::warning('Overdue receipt alerts skipped: METHAQ_REVIEW_ALERT_EMAIL is not set.');

            return 0;
        }

        $sent = 0;
        $orders = $this->settings->overdue()->whereNull('review_alerted_at')->with('event')->orderBy('id')->get();

        foreach ($orders as $order) {
            $claimed = Order::query()->whereKey($order->getKey())->whereNull('review_alerted_at')
                ->update(['review_alerted_at' => now(), 'updated_at' => now()]);
            if ($claimed !== 1) {
                continue;
            }

            try {
                Notification::route('mail', $address)->notify(new OverdueReceiptNotification($this->lines($order), url('/admin/orders')));
                $sent++;
            } catch (Throwable $exception) {
                report($exception);
                Order::query()->whereKey($order->getKey())->update(['review_alerted_at' => null, 'updated_at' => now()]);
            }
        }

        return $sent;
    }

    /** @return list<string> */
    private function lines(Order $order): array
    {
        return array_values(array_filter([
            'قسيمة تحويل بانتظار المراجعة منذ أكثر من '.$this->settings->hours().' ساعة.',
            'رقم الطلب: '.$order->getKey(),
            'رقم المناسبة: '.$order->event_id,
            'قيمة الطلب: '.LydAmount::format((int) $order->amount),
            $order->transfer_reference !== null ? 'المرجع المذكور: '.TransferReference::forEvent($order->event) : null,
        ]));
    }
}
