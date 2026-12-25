<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ClaimSubmitted extends Notification
{
    use Queueable;

    public string $claimantName;
    public string $itemName;
    public int $itemId;

    public function __construct(string $claimantName, string $itemName, int $itemId)
    {
        $this->claimantName = $claimantName;
        $this->itemName = $itemName;
        $this->itemId = $itemId;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Pengajuan Klaim Barang Baru',
            'message' => $this->claimantName . ' mengajukan klaim untuk barang: ' . $this->itemName,
            'url' => route('lost-found.show', $this->itemId),
        ];
    }
}
