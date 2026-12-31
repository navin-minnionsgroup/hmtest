<?php

namespace App\Modules\Notifications\Services;

/**
 * Message templates (spec §22). Placeholders: {guest_name} {hotel}
 * {reservation_number} {arrival} {departure} {amount} {balance} {nights}
 * Marketing templates respect guest marketing_consent; transactional
 * templates (booking/payment) always send.
 */
class NotificationTemplates
{
    public const MARKETING = ['feedback_request', 'pre_arrival_reminder'];

    /** @return array<string, array{subject: string, email: string, message: string, marketing: bool}> */
    public static function all(): array
    {
        return [
            'booking_confirmation' => [
                'subject' => 'Booking confirmed — {reservation_number}',
                'email' => "Dear {guest_name},\n\nYour booking at {hotel} is confirmed.\nReservation: {reservation_number}\nCheck-in: {arrival} · Check-out: {departure} ({nights} night(s))\nBalance payable: ₹{balance}\n\nWe look forward to welcoming you.",
                'message' => 'Hi {guest_name}, your booking {reservation_number} at {hotel} ({arrival} to {departure}) is confirmed. Balance ₹{balance}.',
                'marketing' => false,
            ],
            'booking_modification' => [
                'subject' => 'Booking updated — {reservation_number}',
                'email' => "Dear {guest_name},\n\nYour booking at {hotel} has been updated.\nReservation: {reservation_number}\nNew dates: {arrival} to {departure}\nBalance payable: ₹{balance}",
                'message' => 'Hi {guest_name}, booking {reservation_number} updated: {arrival} to {departure}. Balance ₹{balance}.',
                'marketing' => false,
            ],
            'booking_cancellation' => [
                'subject' => 'Booking cancelled — {reservation_number}',
                'email' => "Dear {guest_name},\n\nYour booking {reservation_number} at {hotel} ({arrival} to {departure}) has been cancelled.\nIf you paid an advance, our team will process the refund per policy.",
                'message' => 'Hi {guest_name}, booking {reservation_number} at {hotel} has been cancelled.',
                'marketing' => false,
            ],
            'payment_receipt' => [
                'subject' => 'Payment received — {reservation_number}',
                'email' => "Dear {guest_name},\n\nWe received ₹{amount} towards reservation {reservation_number} at {hotel}.\nRemaining balance: ₹{balance}.",
                'message' => 'Hi {guest_name}, we received ₹{amount} for {reservation_number}. Balance ₹{balance}.',
                'marketing' => false,
            ],
            'pre_arrival_reminder' => [
                'subject' => 'See you soon — {reservation_number}',
                'email' => "Dear {guest_name},\n\nA reminder that your stay at {hotel} begins {arrival} (check-out {departure}).\nReservation {reservation_number}. We look forward to welcoming you!",
                'message' => 'Hi {guest_name}, reminder: {hotel} stay {reservation_number} starts {arrival}. See you soon!',
                'marketing' => true,
            ],
            'checkin_message' => [
                'subject' => 'Welcome to {hotel} — {reservation_number}',
                'email' => "Dear {guest_name},\n\nWelcome to {hotel}! Your room is ready. Reservation {reservation_number}, check-out {departure}.",
                'message' => 'Welcome to {hotel}, {guest_name}! Room ready for {reservation_number}.',
                'marketing' => false,
            ],
            'checkout_message' => [
                'subject' => 'Thank you for staying at {hotel}',
                'email' => "Dear {guest_name},\n\nThank you for staying at {hotel}. Reservation {reservation_number} has been checked out. We hope to welcome you again.",
                'message' => 'Thank you for staying at {hotel}, {guest_name} ({reservation_number}).',
                'marketing' => false,
            ],
            'feedback_request' => [
                'subject' => 'How was your stay at {hotel}?',
                'email' => "Dear {guest_name},\n\nThank you for staying at {hotel} (reservation {reservation_number}). We would love your feedback — reply to this email to share your experience.",
                'message' => 'Hi {guest_name}, thanks for staying at {hotel}! We would love your feedback on reservation {reservation_number}.',
                'marketing' => true,
            ],
            'payment_reminder' => [
                'subject' => 'Payment reminder — {reservation_number}',
                'email' => "Dear {guest_name},\n\nA gentle reminder: ₹{balance} is outstanding for reservation {reservation_number} at {hotel}. Please settle it at check-out or contact us.",
                'message' => 'Hi {guest_name}, ₹{balance} outstanding for {reservation_number} at {hotel}.',
                'marketing' => false,
            ],
        ];
    }

    public static function render(string $templateKey, array $placeholders): ?array
    {
        $template = self::all()[$templateKey] ?? null;
        if (! $template) {
            return null;
        }
        $replace = function (string $text) use ($placeholders) {
            foreach ($placeholders as $key => $value) {
                $text = str_replace('{'.$key.'}', (string) ($value ?? ''), $text);
            }

            return $text;
        };

        return [
            'subject' => $replace($template['subject']),
            'email' => $replace($template['email']),
            'message' => $replace($template['message']),
            'marketing' => $template['marketing'],
        ];
    }
}
