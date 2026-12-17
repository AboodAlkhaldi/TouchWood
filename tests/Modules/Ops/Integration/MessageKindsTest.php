<?php

declare(strict_types=1);

use Modules\Ops\Public\Enums\MessageChannel;
use Modules\Ops\Public\Enums\MessageKind;

/*
| The message kinds (ops.md §1.5, §1.6): every row of the spec once, with the channels it fixes, and
| its wording in Arabic and English (§1.1) - the bell's title and line, the email's subject and lines,
| and the SMS where a kind has one. C18's words are in security.php, checked with the security messages.
| Step 7's three (§1.7-§1.9): a notice and a staff message, written by staff, and the newsletter's
| confirmation, an email with no bell.
*/

it('lists every row of §1.5 and §1.6, once', function () {
    $codes = array_map(static fn (MessageKind $kind): string => $kind->code(), MessageKind::cases());

    expect($codes)->toBe([
        'C1', 'C2', 'C3', 'C4', 'C5', 'C6', 'C6b', 'C7', 'C8', 'C8', 'C8b', 'C9', 'C9b', 'C10', 'C11', 'C12', 'C13', 'C14', 'C15', 'C16', 'C17', 'C17b', 'C18',
        'S1', 'S2', 'S3', 'S4', 'S5', 'S5b', 'S6', 'S7', 'S7b', 'S8', 'S9', 'S10', 'S10b', 'S10c', 'S11',
        'D1', 'D2', 'D3',
        '§1.7', '§1.8', '§1.9', '§9.8',
    ]);
});

it('fixes each kind\'s channels as the spec does', function () {
    foreach (MessageKind::cases() as $kind) {
        $expected = match ($kind) {
            // Codes by WhatsApp, links by email, no bell entry (§1.5 C18; §9.8). SMS stays for the rows written before it.
            MessageKind::Security => [MessageChannel::Email, MessageChannel::Sms, MessageChannel::Whatsapp],
            // The critical WhatsApp to super admins (§1.6; §9.3 #12; §9.8 point 9).
            MessageKind::GatewayKeyExpiring, MessageKind::GatewayKeyRejected => [MessageChannel::Bell, MessageChannel::Email, MessageChannel::Sms, MessageChannel::Whatsapp],
            // The WhatsApp number's reply to a person who writes to it (§9.8 point 5): no bell, no email.
            MessageKind::AutoReply => [MessageChannel::Whatsapp],
            // The order updates by WhatsApp beside the bell and the email, to a verified phone (§9.10).
            MessageKind::OrderTaken, MessageKind::OrderShipped, MessageKind::OrderDelivered => [MessageChannel::Bell, MessageChannel::Email, MessageChannel::Whatsapp],
            // A guest's confirmation: no bell (§1.9). A dealership's emails: an outside address, no bell (§1.12).
            MessageKind::NewsletterConfirmation, MessageKind::DealershipNewOrder, MessageKind::DealershipCancelled, MessageKind::DealershipChanged => [MessageChannel::Email],
            // A failure never sends a message about itself, and the critical SMS is the gateway key's (§1.6 S10, S10b);
            // a queued email refused for everybody, the same (S10c; owner, Content round 3 #20).
            MessageKind::SecurityEmailFailed, MessageKind::SecuritySmsFailed, MessageKind::QueuedEmailRefused => [MessageChannel::Bell],
            default => [MessageChannel::Bell, MessageChannel::Email],
        };

        expect($kind->channels())->toBe($expected, $kind->value)
            ->and($kind->isForStaff())->toBe(str_starts_with($kind->code(), 'S'), $kind->value)
            ->and($kind->isForDealership())->toBe(str_starts_with($kind->code(), 'D'), $kind->value);
    }
});

it('words every kind in Arabic and English, with the same placeholders in both', function (string $locale) {
    $other = $locale === 'ar' ? 'en' : 'ar';

    foreach (MessageKind::cases() as $kind) {
        // Words elsewhere: C18's at ops::security, the auto-reply's at ops::security.auto_reply (checked in WhatsAppTest).
        if ($kind === MessageKind::Security || $kind === MessageKind::AutoReply) {
            continue;
        }

        $words = trans("ops::messages.{$kind->value}", [], $locale);
        $theirs = trans("ops::messages.{$kind->value}", [], $other);
        expect($words)->toBeArray("{$kind->value} has no {$locale} words");
        assert(is_array($words) && is_array($theirs));

        // The bell's title and line only where the kind has a bell, the email's subject where it has an email.
        $hasEmail = in_array(MessageChannel::Email, $kind->channels(), true);

        foreach ([...($kind->hasBell() ? ['title', 'line'] : []), ...($hasEmail ? ['subject'] : [])] as $key) {
            $text = $words[$key] ?? null;
            expect(is_string($text) && trim($text) !== '')->toBeTrue("{$kind->value}.{$key} ({$locale})");
        }

        $lines = $words['lines'] ?? null;
        expect(is_array($lines) && $lines !== [])->toBe($hasEmail, "{$kind->value}.lines ({$locale})");
        expect(isset($words['sms']))->toBe(in_array(MessageChannel::Sms, $kind->channels(), true), "{$kind->value}: an SMS text only where the kind sends one");

        preg_match_all('/:([a-z_]+)/', (string) json_encode($words, JSON_UNESCAPED_UNICODE), $mine);
        preg_match_all('/:([a-z_]+)/', (string) json_encode($theirs, JSON_UNESCAPED_UNICODE), $those);
        $mine = array_values(array_unique($mine[1]));
        $those = array_values(array_unique($those[1]));
        sort($mine);
        sort($those);

        expect($mine)->toBe($those, "{$kind->value}: the same placeholders in Arabic and English");
    }
})->with(['ar', 'en']);
