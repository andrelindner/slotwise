<?php

declare(strict_types=1);

namespace AndreLindner\Slotwise\Service;

use AndreLindner\Slotwise\Domain\Config;
use AndreLindner\Slotwise\Domain\Format;
use AndreLindner\Slotwise\Domain\MailTexts;
use AndreLindner\Slotwise\Domain\Status;
use AndreLindner\Slotwise\Domain\Store;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mime\Address;
use TYPO3\CMS\Core\Mail\FluidEmail;
use TYPO3\CMS\Core\Mail\MailerInterface;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Fluid\View\TemplatePaths;

/**
 * E-Mails an Kunden und Betrieb.
 */
final class Notifier
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly Store $store,
        private readonly LoggerInterface $logger,
        private readonly MailTexts $mailTexts,
    ) {}

    /** Neue Buchung oder Anfrage */
    public function created(Config $config, array $booking): void
    {
        $instant = (int)$booking['status'] === Status::CONFIRMED;
        $this->toCustomer($config, $booking, $instant ? 'confirmed' : 'requested',
            $instant ? 'Ihr Termin ist gebucht' : 'Ihre Terminanfrage ist eingegangen');
        $this->toBusiness($config, $booking, $instant ? 'new' : 'request',
            ($instant ? 'Neue Buchung: ' : 'Neue Terminanfrage: '));
    }

    /** Bestätigt oder abgesagt durch den Betrieb */
    public function statusChanged(Config $config, array $booking): void
    {
        match ((int)$booking['status']) {
            Status::CONFIRMED => $this->toCustomer($config, $booking, 'confirmed', 'Ihr Termin ist bestätigt'),
            Status::DECLINED => $this->toCustomer($config, $booking, 'declined', 'Ihr Termin kann leider nicht stattfinden'),
            default => null,
        };
    }

    /** Zeit oder Ressource im Backend geändert */
    public function moved(Config $config, array $booking): void
    {
        $this->toCustomer($config, $booking, 'moved', 'Ihr Termin wurde geändert');
    }

    public function cancelledByCustomer(Config $config, array $booking): void
    {
        $this->toCustomer($config, $booking, 'cancelled', 'Ihr Termin ist storniert');
        $this->toBusiness($config, $booking, 'cancelled', 'Storniert: ');
    }

    private function toCustomer(Config $config, array $booking, string $kind, string $subject): void
    {
        if (!filter_var($booking['email'], FILTER_VALIDATE_EMAIL)) {
            return;
        }
        $ics = in_array($kind, ['confirmed', 'requested', 'moved'], true) ? $this->ics($config, $booking, $kind === 'requested' || ($kind === 'moved' && (int)$booking['status'] === Status::REQUESTED)) : null;
        $texts = $this->texts($config, $booking, $kind);
        $this->send($config, 'Customer', [$booking['email']], $texts['subject'], $kind, $booking, $config->notifyEmails()[0] ?? null, $ics, $texts);
    }

    /**
     * HTML einer Kunden-Mail mit Beispieldaten, für die Vorschau im Backend.
     * @return array{subject: string, html: string}
     */
    public function preview(Config $config, string $kind): array
    {
        $tz = $config->timezone();
        $start = (new \DateTimeImmutable('tomorrow 14:00', $tz))->getTimestamp();
        $booking = [
            'uid' => 0, 'pid' => $config->storagePid(), 'page' => 0, 'start' => $start, 'end' => $start + 3600, 'buffer' => 0,
            'status' => $kind === 'requested' ? Status::REQUESTED : Status::CONFIRMED, 'service' => 0, 'variant' => 0,
            'resource' => 0, 'service_title' => 'Rückenmassage, 60 Min.', 'name' => 'Maria Muster',
            'email' => 'maria@example.org', 'phone' => '0170 1234567', 'note' => '', 'token' => 'vorschau', 'admin_token' => 'vorschau',
        ];
        $texts = $this->texts($config, $booking, $kind);
        $email = $this->build($config, 'Customer', $kind, $booking, $texts)->subject($texts['subject']);
        return ['subject' => $texts['subject'], 'html' => (string)$email->getHtmlBody(true)];
    }

    private function texts(Config $config, array $booking, string $kind): array
    {
        $when = Format::booking($booking, $config->timezone());
        return $this->mailTexts->render($config->storagePid(), $kind, [
            'name' => (string)$booking['name'],
            'behandlung' => (string)$booking['service_title'],
            'datum' => (string)$when['date'],
            'uhrzeit' => (string)$when['start'] . ' Uhr',
            'firma' => (string)($config->site->getConfiguration()['websiteTitle'] ?? ''),
        ], $config->site);
    }

    private function toBusiness(Config $config, array $booking, string $kind, string $prefix): void
    {
        $to = $config->notifyEmails();
        $resource = $this->store->row('tx_slotwise_resource', (int)$booking['resource']);
        if (!empty($resource['email'])) {
            $to[] = $resource['email'];
        }
        $to = array_values(array_unique(array_filter($to, fn($a) => filter_var($a, FILTER_VALIDATE_EMAIL))));
        if ($to === []) {
            return;
        }
        $when = Format::booking($booking, $config->timezone());
        $replyTo = filter_var($booking['email'], FILTER_VALIDATE_EMAIL) ? $booking['email'] : null;
        $this->send($config, 'Business', $to, $prefix . $when['date'] . ', ' . $when['start'] . ' Uhr – ' . $booking['name'], $kind, $booking, $replyTo, null);
    }

    private function send(Config $config, string $template, array $to, string $subject, string $kind, array $booking, ?string $replyTo, ?string $ics, array $texts = []): void
    {
        $sender = $config->senderEmail();
        if ($sender === '') {
            $this->logger->warning('Terminbuchung: keine Absenderadresse (slotwise.senderEmail) eingestellt, E-Mail nicht versendet');
            return;
        }
        $email = $this->build($config, $template, $kind, $booking, $texts)
            ->from(new Address($sender, $config->senderName()))
            ->to(...$to)
            ->subject($subject)
            ->assign('subject', $subject);
        if ($replyTo) {
            $email->replyTo($replyTo);
        }
        if ($ics !== null) {
            $email->attach($ics, 'termin.ics', 'text/calendar; charset=utf-8; method=PUBLISH');
        }
        try {
            $this->mailer->send($email);
        } catch (\Throwable $e) {
            $this->logger->error('Terminbuchung: E-Mail an ' . implode(', ', $to) . ' fehlgeschlagen: ' . $e->getMessage());
        }
    }

    private function build(Config $config, string $template, string $kind, array $booking, array $texts): FluidEmail
    {
        $resource = $this->store->row('tx_slotwise_resource', (int)$booking['resource']);
        $paths = new TemplatePaths();
        $paths->setTemplateRootPaths(['EXT:slotwise/Resources/Private/Email/Templates/']);
        $paths->setLayoutRootPaths(['EXT:slotwise/Resources/Private/Email/Layouts/']);
        $paths->setPartialRootPaths(['EXT:slotwise/Resources/Private/Email/Partials/']);
        return (new FluidEmail($paths))
            ->format(FluidEmail::FORMAT_BOTH)
            ->setTemplate($template)
            ->assignMultiple([
                'kind' => $kind,
                'booking' => Format::booking($booking, $config->timezone(), (string)($resource['title'] ?? '')),
                'links' => $this->links($config, $booking),
                'config' => $config->toArray(),
                'siteTitle' => $config->site->getConfiguration()['websiteTitle'] ?? '',
                'texts' => $texts,
                'subject' => $texts['subject'] ?? '',
            ]);
    }

    private function links(Config $config, array $booking): array
    {
        $page = (int)$booking['page'] ?: $this->bookingPage($config, (int)$booking['pid']);
        $uri = fn(array $args) => (string)$config->site->getRouter()->generateUri($page, [
            'tx_slotwise_booking' => ['controller' => 'Booking'] + $args,
        ]);
        return [
            'cancel' => $uri(['action' => 'cancel', 'token' => $booking['token']]),
            'manage' => $uri(['action' => 'manage', 'token' => $booking['admin_token']]),
            'imprint' => $this->pageUri($config, $config->imprintPage()),
            'privacy' => $this->pageUri($config, $config->privacyPage()),
        ];
    }

    /**
     * Seite mit dem Plugin für Buchungen ohne eigene Seite (im Backend eingetragen):
     * Einstellung slotwise.bookingPage, sonst die erste Plugin-Seite dieser Site, zuletzt der Ordner.
     */
    private function bookingPage(Config $config, int $fallback): int
    {
        if ($config->bookingPage() > 0) {
            return $config->bookingPage();
        }
        $siteFinder = GeneralUtility::makeInstance(SiteFinder::class);
        foreach ($this->store->pluginPages() as $page) {
            try {
                if ($siteFinder->getSiteByPageId($page)->getIdentifier() === $config->site->getIdentifier()) {
                    return $page;
                }
            } catch (\Throwable) {
            }
        }
        return $fallback;
    }

    /** Absolute Adresse einer Seite, leer wenn nicht eingestellt oder nicht erreichbar */
    private function pageUri(Config $config, int $page): string
    {
        if ($page <= 0) {
            return '';
        }
        try {
            return (string)$config->site->getRouter()->generateUri($page);
        } catch (\Throwable) {
            return '';
        }
    }

    private function ics(Config $config, array $booking, bool $tentative): string
    {
        $utc = fn(int $ts) => gmdate('Ymd\THis\Z', $ts);
        $esc = fn(string $s) => str_replace(["\\", ';', ',', "\n"], ["\\\\", '\;', '\,', '\n'], $s);
        $title = ($config->site->getConfiguration()['websiteTitle'] ?? '') . ': ' . $booking['service_title'];
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Slotwise//TYPO3//DE',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:' . $booking['token'] . '@' . $config->site->getBase()->getHost(),
            'DTSTAMP:' . $utc(time()),
            'DTSTART:' . $utc((int)$booking['start']),
            'DTEND:' . $utc((int)$booking['end']),
            'SUMMARY:' . $esc(($tentative ? 'Angefragt – ' : '') . $title),
            'LOCATION:' . $esc($config->location()),
            'STATUS:' . ($tentative ? 'TENTATIVE' : 'CONFIRMED'),
            'END:VEVENT',
            'END:VCALENDAR',
        ];
        return implode("\r\n", $lines) . "\r\n";
    }
}
