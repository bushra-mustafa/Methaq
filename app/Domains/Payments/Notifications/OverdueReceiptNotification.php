<?php

declare(strict_types=1);

namespace App\Domains\Payments\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Administrator alert for a bank-transfer receipt that has waited longer than the review reminder. Sent on demand to the review address. */
final class OverdueReceiptNotification extends Notification
{
    /** @param  list<string>  $lines */
    public function __construct(public readonly array $lines, public readonly string $reviewUrl) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)->subject('قسيمة تنتظر المراجعة | ميثاق');
        foreach ($this->lines as $line) {
            $message->line($line);
        }

        return $message->action('مراجعة القسائم', $this->reviewUrl);
    }
}
