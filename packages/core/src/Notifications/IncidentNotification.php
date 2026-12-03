<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use YusufSaif\LaravelOpsCore\Models\Incident;

final class IncidentNotification extends Notification
{
    /**
     * @param  list<string>  $channels
     */
    public function __construct(
        public readonly Incident $incident,
        public readonly string $trigger,
        public readonly array $channels = ['database'],
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return $this->channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $severity = strtoupper($this->incident->severity->value);
        $status = strtoupper($this->incident->status->value);

        $message = (new MailMessage)
            ->subject("[{$severity}] {$this->incident->code}: {$this->incident->title}")
            ->line("Status: {$status} | Trigger: {$this->trigger} | Occurrences: {$this->incident->occurrence_count}")
            ->line($this->incident->summary);

        if ($this->incident->guidance !== null) {
            $message->line("Guidance: {$this->incident->guidance}");
        }

        return $message;
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return $this->toArray($notifiable);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'incident_id' => $this->incident->id,
            'code' => $this->incident->code,
            'trigger' => $this->trigger,
            'severity' => $this->incident->severity->value,
            'status' => $this->incident->status->value,
            'title' => $this->incident->title,
            'summary' => $this->incident->summary,
            'guidance' => $this->incident->guidance,
            'occurrence_count' => $this->incident->occurrence_count,
        ];
    }
}
