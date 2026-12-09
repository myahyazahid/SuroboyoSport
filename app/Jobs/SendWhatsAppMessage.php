<?php

namespace App\Jobs;

use App\Enums\WaMessageStatus;
use App\Models\WaMessage;
use App\Services\WhatsApp\WhatsAppGateway;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/** Kirim satu WA di latar belakang. Gagal → dicoba lagi 3x dengan jeda makin panjang. */
class SendWhatsAppMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public function __construct(public WaMessage $message)
    {
        $this->afterCommit();
    }

    /** @return list<int> detik jeda sebelum percobaan ke-2, 3, 4 */
    public function backoff(): array
    {
        return [30, 120, 600];
    }

    public function handle(WhatsAppGateway $gateway): void
    {
        if ($this->message->status === WaMessageStatus::Sent) {
            return;
        }

        $this->message->increment('attempts');

        try {
            $id = $gateway->send($this->message->recipient, $this->message->body);
        } catch (Throwable $e) {
            $this->message->update(['error' => mb_substr($e->getMessage(), 0, 1000)]);

            throw $e;
        }

        $this->message->update([
            'status' => WaMessageStatus::Sent,
            'provider_message_id' => $id,
            'error' => null,
            'sent_at' => now(),
        ]);
    }

    public function failed(?Throwable $e): void
    {
        $this->message->update([
            'status' => WaMessageStatus::Failed,
            'error' => mb_substr((string) $e?->getMessage(), 0, 1000) ?: $this->message->error,
        ]);
    }
}
