<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Notifications;

use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Throwable;
use YusufSaif\LaravelOpsCore\Models\Incident;
use YusufSaif\LaravelOpsCore\Models\IncidentEvent;

final class NotificationDispatcher
{
    public function dispatch(Incident $incident, string $trigger, bool $bypassCooldown = false): void
    {
        if (! config('laravel-ops.notifications.enabled', true)) {
            return;
        }

        $channels = $this->resolveChannels($incident, $trigger);

        if ($channels === []) {
            return;
        }

        if (! $bypassCooldown && $this->isWithinCooldown($incident)) {
            return;
        }

        $notifiable = $this->resolveNotifiable($channels);

        if ($notifiable === null) {
            return;
        }

        try {
            Notification::send($notifiable, new IncidentNotification($incident, $trigger, $channels));

            $incident->forceFill(['last_notified_at' => now()->toImmutable()])->save();

            IncidentEvent::query()->create([
                'incident_id' => $incident->id,
                'type' => 'notified',
                'actor_type' => 'system',
                'note' => "Dispatched [{$trigger}] notification.",
                'metadata' => ['channels' => $channels, 'trigger' => $trigger],
                'created_at' => now()->toImmutable(),
            ]);
        } catch (Throwable) {
            // Never let notification transport failures crash health checks or collectors.
        }
    }

    /**
     * @return list<string>
     */
    private function resolveChannels(Incident $incident, string $trigger): array
    {
        $severityRoutes = config("laravel-ops.notifications.channels.{$incident->severity->value}", ['database']);

        return array_values(array_unique(array_filter((array) $severityRoutes)));
    }

    private function isWithinCooldown(Incident $incident): bool
    {
        if ($incident->last_notified_at === null) {
            return false;
        }

        $cooldownMinutes = (int) config('laravel-ops.notifications.cooldown_minutes', 60);

        if ($cooldownMinutes <= 0) {
            return false;
        }

        return $incident->last_notified_at->addMinutes($cooldownMinutes)->isFuture();
    }

    /**
     * @param  list<string>  $channels
     */
    private function resolveNotifiable(array $channels): mixed
    {
        $resolver = config('laravel-ops.notifications.notifiable_resolver');

        if (is_callable($resolver)) {
            return $resolver($channels);
        }

        $notifiable = new AnonymousNotifiable;
        $hasRoute = false;

        $mailTo = config('laravel-ops.notifications.routes.mail');
        if (in_array('mail', $channels, true) && is_string($mailTo) && $mailTo !== '') {
            $notifiable->route('mail', $mailTo);
            $hasRoute = true;
        }

        $slackWebhook = config('laravel-ops.notifications.routes.slack');
        if (in_array('slack', $channels, true) && is_string($slackWebhook) && $slackWebhook !== '') {
            $notifiable->route('slack', $slackWebhook);
            $hasRoute = true;
        }

        return $hasRoute ? $notifiable : null;
    }
}
