<?php

namespace App\Modules\Notifications\Services;

use App\Modules\Core\TenantContext;
use App\Modules\Guests\Models\Guest;
use App\Modules\Notifications\Models\NotificationLog;
use App\Modules\Notifications\Services\Channels\LogSmsProvider;
use App\Modules\Notifications\Services\Channels\LogWhatsAppProvider;
use App\Modules\Notifications\Services\Channels\SmsProvider;
use App\Modules\Notifications\Services\Channels\WhatsAppProvider;
use App\Modules\Properties\Models\HotelProperty;
use App\Modules\Reservations\Models\Reservation;
use Illuminate\Support\Facades\Mail;

class NotificationService
{
    public function __construct(
        private SmsProvider $sms,
        private WhatsAppProvider $whatsapp,
    ) {}

    /**
     * Send a templated notification to a reservation's guest on the
     * channels that have a reachable address. Every attempt is logged.
     * Never throws — callers in reservation/payment flows stay best-effort.
     */
    public function notifyReservation(string $templateKey, Reservation $reservation, array $extra = []): void
    {
        try {
            $guest = $reservation->guest;
            if (! $guest) {
                return;
            }
            $property = HotelProperty::withoutGlobalScopes()->find($reservation->property_id);
            $rendered = NotificationTemplates::render($templateKey, array_merge($this->placeholders($reservation, $guest, $property), $extra));
            if (! $rendered) {
                return;
            }
            if ($rendered['marketing'] && ! $guest->marketing_consent) {
                $this->log($reservation, $guest, 'email', $templateKey, $guest->email ?? '-', $rendered['subject'], $rendered['email'], 'skipped', 'log', 'Marketing consent not given.');

                return;
            }
            if ($guest->email) {
                $this->sendEmail($reservation, $guest, $templateKey, $rendered);
            }
            if ($guest->mobile) {
                $this->sendSms($reservation, $guest, $templateKey, $rendered);
                $this->sendWhatsApp($reservation, $guest, $templateKey, $rendered);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function sendPreArrivalReminders(): int
    {
        $count = 0;
        $reservations = Reservation::withoutGlobalScopes()
            ->with('guest')
            ->where('booking_status', 'confirmed')
            ->whereDate('arrival_date', now()->addDay()->toDateString())
            ->get();
        foreach ($reservations as $reservation) {
            TenantContext::set($reservation->tenant_id, $reservation->property_id);
            $this->notifyReservation('pre_arrival_reminder', $reservation);
            $count++;
        }
        TenantContext::clear();

        return $count;
    }

    public function sendPaymentReminders(): int
    {
        $count = 0;
        $reservations = Reservation::withoutGlobalScopes()
            ->with('guest')
            ->whereIn('booking_status', ['pending', 'confirmed', 'checked_in'])
            ->where('balance_amount', '>', 0)
            ->whereDate('arrival_date', '<=', now()->addDays(2)->toDateString())
            ->get();
        foreach ($reservations as $reservation) {
            TenantContext::set($reservation->tenant_id, $reservation->property_id);
            $this->notifyReservation('payment_reminder', $reservation);
            $count++;
        }
        TenantContext::clear();

        return $count;
    }

    private function placeholders(Reservation $reservation, ?Guest $guest, ?HotelProperty $property): array
    {
        return [
            'guest_name' => $guest?->full_name ?? 'Guest',
            'hotel' => $property?->name ?? 'our hotel',
            'reservation_number' => $reservation->reservation_number,
            'arrival' => $reservation->arrival_date?->format('d M Y'),
            'departure' => $reservation->departure_date?->format('d M Y'),
            'nights' => $reservation->nights,
            'amount' => isset($reservation->advance_payment) ? number_format((float) $reservation->advance_payment, 2) : '0',
            'balance' => number_format((float) $reservation->balance_amount, 2),
        ];
    }

    private function sendEmail(Reservation $reservation, Guest $guest, string $templateKey, array $rendered): void
    {
        try {
            Mail::raw($rendered['email'], fn ($m) => $m->to($guest->email)->subject($rendered['subject']));
            $this->log($reservation, $guest, 'email', $templateKey, $guest->email, $rendered['subject'], $rendered['email'], 'sent', 'smtp');
        } catch (\Throwable $e) {
            $this->log($reservation, $guest, 'email', $templateKey, $guest->email, $rendered['subject'], $rendered['email'], 'failed', 'smtp', $e->getMessage());
        }
    }

    private function sendSms(Reservation $reservation, Guest $guest, string $templateKey, array $rendered): void
    {
        $result = $this->sms->send($guest->mobile, $rendered['message']);
        $this->log($reservation, $guest, 'sms', $templateKey, $guest->mobile, null, $rendered['message'], $result['success'] ? 'sent' : 'failed', $this->sms->name(), $result['error']);
    }

    private function sendWhatsApp(Reservation $reservation, Guest $guest, string $templateKey, array $rendered): void
    {
        $result = $this->whatsapp->send($guest->mobile, $rendered['message'], $templateKey);
        $this->log($reservation, $guest, 'whatsapp', $templateKey, $guest->mobile, null, $rendered['message'], $result['success'] ? 'sent' : 'failed', $this->whatsapp->name(), $result['error']);
    }

    private function log(Reservation $reservation, ?Guest $guest, string $channel, string $templateKey, string $recipient, ?string $subject, string $body, string $status, string $provider, ?string $error = null): void
    {
        NotificationLog::withoutGlobalScopes()->create([
            'tenant_id' => $reservation->tenant_id, 'property_id' => $reservation->property_id,
            'guest_id' => $guest?->id, 'reservation_id' => $reservation->id,
            'channel' => $channel, 'template' => $templateKey, 'recipient' => $recipient,
            'subject' => $subject, 'body' => $body, 'status' => $status, 'provider' => $provider,
            'error_message' => $error,
        ]);
    }

    public static function providers(): array
    {
        return [new LogSmsProvider, new LogWhatsAppProvider];
    }
}
