<?php

namespace App\Notifications;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProductAccessGranted extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Product $product) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('You now have access to '.$this->product->name)
            ->greeting('Hello '.$notifiable->name.',')
            ->line('You can now use '.$this->product->name.' with your existing Anysio account.')
            ->action('Open '.$this->product->name, $this->product->launchUrl() ?? route('dashboard'));
    }
}
