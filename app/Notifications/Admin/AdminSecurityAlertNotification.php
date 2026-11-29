<?php

declare(strict_types=1);

namespace App\Notifications\Admin;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AdminSecurityAlertNotification extends Notification
{
    use Queueable;

    /**
     * @param  array<int, string>  $details
     * @param  array<string, mixed>  $extra
     */
    public function __construct(
        public string $title,
        public string $message,
        public string $eventType,
        public array $details = [],
        public ?string $actionUrl = null,
        public ?string $actionLabel = null,
        public array $extra = []
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if (! empty($notifiable->email)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage())
            ->subject('[تنبيه أمني - Dlinic] ' . $this->title)
            ->greeting('مرحباً ' . ($notifiable->name ?? 'مسؤول النظام') . '،')
            ->line($this->message);

        foreach ($this->details as $line) {
            $mail->line('• ' . $line);
        }

        if ($this->actionUrl) {
            $mail->action($this->actionLabel ?: 'مراجعة لوحة التحكم', $this->actionUrl);
        }

        $mail->line('إذا لم تقم بهذا الإجراء أو لاحظت نشاطاً غير معتاد، يرجى مراجعة سجلات النشاط وتغيير كلمات المرور ومفاتيح الربط فوراً.');

        return $mail;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->actionUrl,
            'icon' => 'security',
            'color' => 'danger',
            'type' => 'security_alert',
            'event_type' => $this->eventType,
            'details' => $this->details,
            'extra' => $this->extra,
        ];
    }
}
