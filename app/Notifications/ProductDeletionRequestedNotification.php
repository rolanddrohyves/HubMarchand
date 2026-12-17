<?php

namespace App\Notifications;

use App\Models\Product;
use App\Models\Store;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProductDeletionRequestedNotification extends Notification
{
    public function __construct(
        public Store $store,
        public Product $product,
        public string $reason,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Demande de suppression d’un article')
            ->greeting('Bonjour '.$notifiable->name.',')
            ->line('La boutique '.$this->store->name.' demande la suppression de l’article '.$this->product->name.'.')
            ->line('Motif : '.$this->reason)
            ->action('Examiner la demande', route('super-admin.product-deletion-requests'));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Demande de suppression d’article',
            'message' => 'La boutique '.$this->store->name.' demande la suppression de l’article '.$this->product->name.'. Motif : '.$this->reason,
            'url' => route('super-admin.product-deletion-requests'),
            'store_id' => $this->store->id,
            'product_id' => $this->product->id,
        ];
    }
}
