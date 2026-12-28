<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The 6 digit "Lupa PIN" code for the admin. With MAIL_MAILER=log the mail lands in storage/logs/laravel.log.
 */
class PinResetCodeNotification extends Notification
{
    use Queueable;

    public function __construct(public string $code, public int $minutes) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Kode untuk membuat PIN admin baru')
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Kode untuk membuat PIN admin baru: '.$this->code)
            ->line("Kode berlaku {$this->minutes} menit. Abaikan email ini kalau kamu tidak memintanya.")
            ->salutation('Salam, Omakase Insight');
    }
}
