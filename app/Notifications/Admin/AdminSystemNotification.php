<?php

namespace App\Notifications\Admin;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class AdminSystemNotification extends Notification implements ShouldBroadcastNow
{
    use Queueable;

    public function __construct(
        public string $title,
        public string $message,
        public ?string $url = null,
        public string $icon = 'notifications',
        public string $color = 'primary',
        public string $type = 'general',
        public array $extra = []
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $channels = ['database'];

        // Only add broadcast if broadcasting is actively configured and not in testing/null
        $broadcaster = config('broadcasting.default');
        if ($broadcaster && !in_array($broadcaster, ['null', 'log']) && !app()->environment('testing')) {
            $channels[] = 'broadcast';
        }

        return $channels;
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title'   => $this->title,
            'message' => $this->message,
            'url'     => $this->url,
            'icon'    => $this->icon,
            'color'   => $this->color,
            'type'    => $this->type,
            'extra'   => $this->extra,
        ];
    }

    /**
     * Get the broadcastable representation of the notification.
     */
    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return (new BroadcastMessage([
            'id'         => $this->id,
            'title'      => $this->title,
            'message'    => $this->message,
            'url'        => $this->url,
            'icon'       => $this->icon,
            'color'      => $this->color,
            'type'       => $this->type,
            'time_ago'   => __('الآن'),
            'created_at' => now()->toIso8601String(),
        ]))->onConnection('sync');
    }
}
