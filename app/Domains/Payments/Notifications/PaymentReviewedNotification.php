<?php

declare(strict_types=1);

namespace App\Domains\Payments\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the event owner how an administrator decided her receipt. Sent only after the decision
 * is committed; queued so a mail failure never undoes or blocks the administrator's decision.
 */
final class PaymentReviewedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $eventTitle,
        public readonly string $paymentUrl,
        public readonly bool $approved,
        public readonly ?string $reason = null,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject($this->approved ? 'تم اعتماد الدفع | ميثاق' : 'لم يُعتمد الدفع بعد | ميثاق')
            ->greeting('مرحباً')
            ->salutation('فريق ميثاق');

        if ($this->approved) {
            return $message
                ->line('تم اعتماد الدفع للدعوة «'.$this->eventTitle.'».')
                ->line('يمكن نشر الدعوة الآن من صفحة الدفع. النشر عبر واتساب اختياري.')
                ->action('فتح صفحة الدفع', $this->paymentUrl);
        }

        return $message
            ->line('لم نتمكن من اعتماد القسيمة الخاصة بالدعوة «'.$this->eventTitle.'».')
            ->line('السبب: '.($this->reason ?? 'لم نتمكن من اعتماد القسيمة السابقة.'))
            ->line('يمكن رفع قسيمة جديدة من صفحة الدفع.')
            ->action('فتح صفحة الدفع', $this->paymentUrl);
    }
}
