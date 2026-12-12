<?php

declare(strict_types=1);

namespace AndreLindner\Slotwise\Domain;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Site\Entity\Site;

/**
 * Texts of the e-mails to customers: subject, text before and after the appointment details.
 * Editable in the backend per kind as a record (tx_slotwise_mailtext) with the rich text editor; without a record the default texts apply.
 * Placeholders: {name}, {service}, {date}, {time}, {company} – or their translated names, e.g. {behandlung}, {datum}, {uhrzeit}, {firma} in German.
 */
final class MailTexts
{
    /** Kinds of customer e-mails with their label references */
    public const KINDS = [
        'requested' => L10n::FILE . 'mail.kind.requested',
        'confirmed' => L10n::FILE . 'mail.kind.confirmed',
        'declined' => L10n::FILE . 'mail.kind.declined',
        'moved' => L10n::FILE . 'mail.kind.moved',
        'cancelled' => L10n::FILE . 'mail.kind.cancelled',
    ];

    /** Placeholder keys; the e-mail texts may use the English key or its translation */
    public const PLACEHOLDER_KEYS = ['name', 'service', 'date', 'time', 'company'];

    public static function kindLabel(string $kind): string
    {
        return isset(self::KINDS[$kind]) ? L10n::t('mail.kind.' . $kind) : $kind;
    }

    /** Placeholders in the current language, e.g. "{name} {behandlung} {datum} {uhrzeit} {firma}" */
    public static function placeholders(): array
    {
        return array_map(fn(string $key) => '{' . L10n::t('mail.placeholder.' . $key) . '}', self::PLACEHOLDER_KEYS);
    }

    public function __construct(private readonly ConnectionPool $pool) {}

    /** Default texts of a kind, in the current language */
    public static function defaults(string $kind): array
    {
        $kind = isset(self::KINDS[$kind]) ? $kind : 'confirmed';
        return [
            'subject' => L10n::t('mail.default.' . $kind . '.subject'),
            'intro' => L10n::t('mail.default.' . $kind . '.intro'),
            'outro' => L10n::t('mail.default.outro'),
        ];
    }

    /** Maintained record of a kind or null */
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

    /** Creates the record (with the default texts of the site language) if it is missing; returns the uid */
    public function ensure(int $pid, string $kind, Site $site): int
    {
        $existing = $this->record($pid, $kind);
        if ($existing !== null) {
            return (int)$existing['uid'];
        }
        $now = time();
        $db = $this->pool->getConnectionForTable('tx_slotwise_mailtext');
        $db->insert('tx_slotwise_mailtext', ['pid' => $pid, 'kind' => $kind, 'tstamp' => $now, 'crdate' => $now] + L10n::forSite($site, fn() => self::defaults($kind)));
        return (int)$db->lastInsertId();
    }

    /** Back to default: delete the record */
    public function reset(int $pid, string $kind): void
    {
        $this->pool->getConnectionForTable('tx_slotwise_mailtext')
            ->update('tx_slotwise_mailtext', ['deleted' => 1, 'tstamp' => time()], ['pid' => $pid, 'kind' => $kind, 'deleted' => 0]);
    }

    /**
     * Final texts of an e-mail, in the current language.
     * @param array $values Placeholder values by key: name, service, date, time, company
     * @return array{subject: string, intro: string, outro: string, introText: string, outroText: string}
     */
    public function render(int $pid, string $kind, array $values, Site $site): array
    {
        $defaults = self::defaults($kind);
        $record = $this->record($pid, $kind) ?? [];
        $pick = fn(string $field) => self::isEmpty((string)($record[$field] ?? '')) ? $defaults[$field] : (string)$record[$field];
        $plain = [];
        foreach (self::PLACEHOLDER_KEYS as $key) {
            $plain['{' . $key . '}'] = (string)($values[$key] ?? '');
            $plain['{' . L10n::t('mail.placeholder.' . $key) . '}'] = (string)($values[$key] ?? '');
        }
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

    /** Empty, even if the editor left only empty paragraphs or non-breaking spaces */
    private static function isEmpty(string $html): bool
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(str_replace("\u{a0}", ' ', $text)) === '';
    }

    /** Converts page links of the editor (t3://page?uid=…) into absolute URLs */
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

    /** Editor HTML as plain text for the text part of the e-mail */
    public static function toText(string $html): string
    {
        $text = preg_replace('/<a\s[^>]*href="(?:mailto:)?([^"]+)"[^>]*>(.*?)<\/a>/is', '$2 ($1)', $html);
        $text = preg_replace(['/<br\s*\/?>/i', '/<\/(p|div|h\d)>/i', '/<li[^>]*>/i'], ["\n", "\n\n", '- '], $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace(["/[ \t]+\n/", "/\n{3,}/"], ["\n", "\n\n"], str_replace("\u{a0}", ' ', $text));
        return trim($text);
    }
}
