<?php

namespace App\Notifications;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SetPasswordInvitation extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Product $product, public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset', ['token' => $this->token, 'email' => $notifiable->email, 'invite' => 1]);
        $hours = (int) config('auth.passwords.users.expire') / 60;

        return (new MailMessage)
            ->subject('You have been invited to '.$this->product->name)
            ->greeting('Hello '.$notifiable->name.',')
            ->line('You have been given access to '.$this->product->name.'. Set a password for your Anysio account to sign in.')
            ->action('Set my password', $url)
            ->line('This link expires in '.max(1, (int) $hours).' hour(s). If it expires, use "Forgot your password?" on the sign-in page.')
            ->line('If you did not expect this email, you can ignore it.');
    }
}
