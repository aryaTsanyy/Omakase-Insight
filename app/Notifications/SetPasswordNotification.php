<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * "Tautan atur kata sandi" for a member account the admin created (no public register).
 * The link opens the password reset page of Breeze with a broker token; with MAIL_MAILER=log
 * the mail lands in storage/logs/laravel.log.
 */
class SetPasswordNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public string $token) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject('Atur kata sandi akun member Omakase Insight')
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Akun member Omakase Insight kamu sudah dibuat. Atur kata sandi pertama lewat tombol di bawah, lalu masuk dengan email ini.')
            ->action('Atur kata sandi', $this->url($notifiable))
            ->line("Tautan berlaku {$minutes} menit. Kalau sudah lewat, minta owner mengirim ulang tautannya.")
            ->salutation('Salam, Omakase Insight');
    }

    /**
     * The set-password page for this token and email.
     */
    public function url(object $notifiable): string
    {
        return route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);
    }
}
