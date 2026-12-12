<?php

declare(strict_types=1);

namespace AndreLindner\Slotwise\Service;

use AndreLindner\Slotwise\Domain\Store;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Core\Crypto\HashService;
use TYPO3\CMS\Core\RateLimiter\RateLimiterFactory;

/**
 * Schutz des Buchungsformulars vor Missbrauch, ohne Captcha und ohne Cookies.
 *
 * Jede Buchung löst eine E-Mail an die eingegebene Adresse aus. Ohne Schutz ließe sich das Formular nutzen,
 * um über unseren Absender Mails an fremde Adressen zu schicken. Deshalb:
 *  1. Honeypot: verstecktes Feld, das nur Bots ausfüllen (im Controller)
 *  2. Zeitstempel mit Signatur: das Formular muss vorher geladen worden sein (sonst still verworfen),
 *     mindestens 3 Sekunden und höchstens 2 Stunden vor dem Absenden (sonst Hinweis)
 *  3. keine Links im Namen und in der Nachricht (der Name steht in der Mail an die eingegebene Adresse)
 *  4. Begrenzung je IP-Adresse (3/Stunde, 8/Tag), je E-Mail-Adresse (3/Tag) und insgesamt (20/Stunde über alle Besucher);
 *     TYPO3-Rate-Limiter, anpassbar über $GLOBALS['TYPO3_CONF_VARS']['SYS']['rateLimiter'][<id>]['limit'|'interval']
 *     mit <id> = slotwise-booking-ip, slotwise-booking-ip-day, slotwise-booking-email, slotwise-booking-all
 *  Termine, die das Team im Backend einträgt, laufen nicht hierüber und sind nicht begrenzt.
 *  5. höchstens 3 offene künftige Termine je E-Mail-Adresse
 */
final class SpamGuard
{
    /** Ergebnis: Anfrage still verwerfen (Bot), so tun als sei alles gut */
    public const SILENT = 'silent';

    private const MIN_SECONDS = 3;
    private const MAX_SECONDS = 7200;
    private const MAX_OPEN_PER_EMAIL = 3;
    private const HMAC_SECRET = 'slotwise-booking-form';

    public function __construct(
        private readonly HashService $hashService,
        private readonly RateLimiterFactory $rateLimiterFactory,
        private readonly Store $store,
        private readonly LoggerInterface $logger,
    ) {}

    /** Wert für das versteckte Feld „ts“; nach einem Fehler bleibt der gültige Wert erhalten */
    public function formToken(string $previous = ''): string
    {
        [$time, $mac] = array_pad(explode('-', $previous, 2), 2, '');
        if (ctype_digit($time) && time() - (int)$time <= self::MAX_SECONDS && hash_equals($this->hashService->hmac($time, self::HMAC_SECRET), $mac)) {
            return $previous;
        }
        $time = (string)time();
        return $time . '-' . $this->hashService->hmac($time, self::HMAC_SECRET);
    }

    /**
     * Prüft eine Buchung vor dem Speichern.
     * @return array<string, string> Feld => Fehlermeldung; ['_' => self::SILENT] heißt verwerfen ohne Hinweis
     */
    public function check(ServerRequestInterface $request, int $pid, string $token, array $values): array
    {
        $ip = $this->ip($request);

        // 2. Zeitstempel
        [$time, $mac] = array_pad(explode('-', $token, 2), 2, '');
        if (!ctype_digit($time) || !hash_equals($this->hashService->hmac($time, self::HMAC_SECRET), $mac)) {
            $this->log('ohne gültigen Formular-Zeitstempel', $ip);
            return ['_' => self::SILENT];
        }
        $age = time() - (int)$time;
        if ($age < self::MIN_SECONDS) {
            $this->log('zu schnell abgeschickt (' . $age . ' s)', $ip);
            return ['form' => 'Bitte prüfen Sie Ihre Angaben kurz und senden Sie das Formular dann noch einmal ab.'];
        }
        if ($age > self::MAX_SECONDS) {
            return ['form' => 'Das Formular war zu lange geöffnet. Bitte prüfen Sie Ihre Angaben und senden Sie es noch einmal ab.'];
        }

        // 3. Inhalte
        $errors = [];
        if ($this->hasLink($values['name']) || str_contains($values['name'], '@') || mb_strlen($values['name']) > 80) {
            $errors['name'] = 'Bitte geben Sie nur Ihren Namen an.';
        }
        if ($this->hasLink($values['note'])) {
            $errors['note'] = 'Bitte keine Links in der Nachricht.';
        }
        if ($errors !== []) {
            return $errors;
        }

        // 4. Begrenzung je IP und je E-Mail-Adresse (zählt nur Formulare, die bis hierher gekommen sind)
        $email = mb_strtolower(trim($values['email']));
        $limits = [
            ['id' => 'slotwise-booking-ip', 'policy' => 'sliding_window', 'limit' => 3, 'interval' => '1 hour', 'key' => $ip],
            ['id' => 'slotwise-booking-ip-day', 'policy' => 'sliding_window', 'limit' => 8, 'interval' => '1 day', 'key' => $ip],
            ['id' => 'slotwise-booking-email', 'policy' => 'sliding_window', 'limit' => 3, 'interval' => '1 day', 'key' => hash('sha256', $email)],
            // Gesamtbremse über alle Besucher, z. B. bei Angriffen von vielen Adressen aus
            ['id' => 'slotwise-booking-all', 'policy' => 'sliding_window', 'limit' => 20, 'interval' => '1 hour', 'key' => 'all'],
        ];
        foreach ($limits as $limit) {
            $key = $limit['key'];
            unset($limit['key']);
            if (!$this->rateLimiterFactory->createLimiter($limit, $key)->consume()->isAccepted()) {
                $this->log('Limit ' . $limit['id'] . ' erreicht', $ip);
                return ['form' => 'Von Ihnen sind in kurzer Zeit schon mehrere Anfragen eingegangen. Bitte rufen Sie uns an, wir finden gemeinsam einen Termin.'];
            }
        }

        // 5. offene Termine je E-Mail-Adresse
        if ($this->store->openBookingsByEmail($pid, $email) >= self::MAX_OPEN_PER_EMAIL) {
            return ['form' => 'Für diese E-Mail-Adresse sind bereits mehrere Termine offen. Für weitere Termine rufen Sie uns bitte an.'];
        }
        return [];
    }

    private function hasLink(string $text): bool
    {
        return (bool)preg_match('#(https?:|ftp:|www\.|://|\[url|<a\s|\b[a-z0-9-]+\.(com|net|org|ru|cn|xyz|top|info|biz|io|shop|online|site)\b)#i', $text);
    }

    private function ip(ServerRequestInterface $request): string
    {
        return (string)($request->getAttribute('normalizedParams')?->getRemoteAddress() ?? $request->getServerParams()['REMOTE_ADDR'] ?? '');
    }

    /** Ohne volle IP im Log (Datenschutz): nur gekürzte Adresse */
    private function log(string $reason, string $ip): void
    {
        $short = str_contains($ip, ':') ? implode(':', array_slice(explode(':', $ip), 0, 3)) . '::' : preg_replace('/\.\d+$/', '.0', $ip);
        $this->logger->warning('Terminbuchung abgewiesen: ' . $reason . ' (' . $short . ')');
    }
}
