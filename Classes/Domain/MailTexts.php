<?php

declare(strict_types=1);

namespace AndreLindner\Slotwise\Domain;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Site\Entity\Site;

/**
 * Texte der E-Mails an Kunden: Betreff, Text vor und nach den Termindaten.
 * Im Backend je Mailart als Datensatz (tx_slotwise_mailtext) mit HTML-Editor pflegbar; ohne Datensatz gelten die Standardtexte.
 * Platzhalter: {name}, {behandlung}, {datum}, {uhrzeit}, {firma}
 */
final class MailTexts
{
    public const KINDS = [
        'requested' => 'Anfrage eingegangen',
        'confirmed' => 'Termin bestätigt',
        'declined' => 'Termin abgesagt (durch uns)',
        'moved' => 'Termin geändert',
        'cancelled' => 'Storniert (durch Kunden)',
    ];

    public const PLACEHOLDERS = ['{name}', '{behandlung}', '{datum}', '{uhrzeit}', '{firma}'];

    private const OUTRO = '<p>Viele Grüße<br>{firma}</p>';

    private const DEFAULTS = [
        'requested' => ['Ihre Terminanfrage ist eingegangen – {firma}',
            '<p>Hallo {name},</p><p>danke für Ihre Terminanfrage. Wir halten die Zeit für Sie frei und melden uns mit einer Bestätigung.</p>'],
        'confirmed' => ['Ihr Termin ist bestätigt – {firma}',
            '<p>Hallo {name},</p><p>Ihr Termin ist fest. Wir freuen uns auf Sie!</p>'],
        'declined' => ['Ihr Termin kann leider nicht stattfinden – {firma}',
            '<p>Hallo {name},</p><p>leider können wir den folgenden Termin nicht anbieten. Bitte wählen Sie online eine andere Zeit oder rufen Sie uns an.</p>'],
        'moved' => ['Ihr Termin wurde geändert – {firma}',
            '<p>Hallo {name},</p><p>wir haben Ihren Termin geändert. Hier sind die neuen Angaben:</p>'],
        'cancelled' => ['Ihr Termin ist storniert – {firma}',
            '<p>Hallo {name},</p><p>Ihr Termin ist wie gewünscht storniert.</p>'],
    ];

    public function __construct(private readonly ConnectionPool $pool) {}

    /** Standardtexte einer Mailart */
    public static function defaults(string $kind): array
    {
        [$subject, $intro] = self::DEFAULTS[$kind] ?? self::DEFAULTS['confirmed'];
        return ['subject' => $subject, 'intro' => $intro, 'outro' => self::OUTRO];
    }

    /** Gepflegter Datensatz einer Mailart oder null */
    public function record(int $pid, string $kind): ?array
    {
        $qb = $this->pool->getQueryBuilderForTable('tx_slotwise_mailtext');
        $row = $qb->select('*')->from('tx_slotwise_mailtext')
            ->where(
                $qb->expr()->eq('pid', $qb->createNamedParameter($pid, Connection::PARAM_INT)),
                $qb->expr()->eq('kind', $qb->createNamedParameter($kind)),
            )->orderBy('uid')->setMaxResults(1)->executeQuery()->fetchAssociative();
        return $row ?: null;
    }

    /** Datensatz anlegen (mit den Standardtexten), falls er fehlt; liefert die uid */
    public function ensure(int $pid, string $kind): int
    {
        $existing = $this->record($pid, $kind);
        if ($existing !== null) {
            return (int)$existing['uid'];
        }
        $now = time();
        $db = $this->pool->getConnectionForTable('tx_slotwise_mailtext');
        $db->insert('tx_slotwise_mailtext', ['pid' => $pid, 'kind' => $kind, 'tstamp' => $now, 'crdate' => $now] + self::defaults($kind));
        return (int)$db->lastInsertId();
    }

    /** Zurück auf Standard: Datensatz löschen */
    public function reset(int $pid, string $kind): void
    {
        $this->pool->getConnectionForTable('tx_slotwise_mailtext')
            ->update('tx_slotwise_mailtext', ['deleted' => 1, 'tstamp' => time()], ['pid' => $pid, 'kind' => $kind, 'deleted' => 0]);
    }

    /**
     * Fertige Texte für eine Mail.
     * @param array $values Platzhalterwerte ohne Klammern: name, behandlung, datum, uhrzeit, firma
     * @return array{subject: string, intro: string, outro: string, introText: string, outroText: string}
     */
    public function render(int $pid, string $kind, array $values, Site $site): array
    {
        $defaults = self::defaults($kind);
        $record = $this->record($pid, $kind) ?? [];
        $pick = fn(string $field) => self::isEmpty((string)($record[$field] ?? '')) ? $defaults[$field] : (string)$record[$field];
        $plain = array_combine(self::PLACEHOLDERS, array_map(fn($k) => (string)($values[$k] ?? ''), ['name', 'behandlung', 'datum', 'uhrzeit', 'firma']));
        $html = array_map(fn($v) => htmlspecialchars($v, ENT_QUOTES), $plain);
        $intro = $this->resolveLinks(strtr($pick('intro'), $html), $site);
        $outro = $this->resolveLinks(strtr($pick('outro'), $html), $site);
        $subject = trim(preg_replace('/\s+/', ' ', strtr($pick('subject'), $plain)));
        return [
            'subject' => $subject,
            'intro' => $intro,
            'outro' => $outro,
            'introText' => self::toText($intro),
            'outroText' => self::toText($outro),
        ];
    }

    /** Leer, auch wenn der Editor nur leere Absätze oder geschützte Leerzeichen hinterlassen hat */
    private static function isEmpty(string $html): bool
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(str_replace("\u{a0}", ' ', $text)) === '';
    }

    /** Seitenlinks des Editors (t3://page?uid=…) in absolute Adressen umwandeln */
    private function resolveLinks(string $html, Site $site): string
    {
        return preg_replace_callback('/href="t3:\/\/page\?uid=(\d+)[^"]*"/', function (array $m) use ($site): string {
            try {
                return 'href="' . htmlspecialchars((string)$site->getRouter()->generateUri((int)$m[1])) . '"';
            } catch (\Throwable) {
                return 'href="' . htmlspecialchars((string)$site->getBase()) . '"';
            }
        }, $html) ?? $html;
    }

    /** HTML des Editors als Text für den Textteil der Mail */
    public static function toText(string $html): string
    {
        $text = preg_replace('/<a\s[^>]*href="(?:mailto:)?([^"]+)"[^>]*>(.*?)<\/a>/is', '$2 ($1)', $html);
        $text = preg_replace(['/<br\s*\/?>/i', '/<\/(p|div|h\d)>/i', '/<li[^>]*>/i'], ["\n", "\n\n", '- '], $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace(["/[ \t]+\n/", "/\n{3,}/"], ["\n", "\n\n"], str_replace("\u{a0}", ' ', $text));
        return trim($text);
    }
}
