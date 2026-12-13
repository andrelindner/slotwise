<?php

declare(strict_types=1);

namespace AndreLindner\Slotwise\Domain;

use TYPO3\CMS\Core\Registry;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Einstellungen aus dem Site Set „andrelindner/slotwise“ (slotwise.*).
 *
 * Einzelne Werte (OVERRIDABLE) lassen sich im Backend-Modul „Termine → Einstellungen“ überschreiben,
 * ohne die Site-Konfiguration zu ändern. Die Überschreibungen liegen in sys_registry
 * (Namespace tx_slotwise, Schlüssel „override:<Site-Identifier>“).
 */
final class Config
{
    public const MODE_REQUEST = 'request';
    public const MODE_INSTANT = 'instant';

    /** Werte, die im Backend-Modul überschrieben werden dürfen: Schlüssel => [min, max] */
    public const OVERRIDABLE = ['cancelHours' => [0, 168]];
    private const REGISTRY_NAMESPACE = 'tx_slotwise';

    /** Farben der E-Mails: Einstellung => Standardwert */
    public const MAIL_COLORS = [
        'mailBackgroundColor' => '#f2f2f0',
        'mailHeaderColor' => '#2b2b2b',
        'mailHeaderTextColor' => '#ffffff',
        'mailButtonColor' => '#2b2b2b',
        'mailButtonTextColor' => '#ffffff',
        'mailLinkColor' => '#1a56a8',
    ];

    private function __construct(
        public readonly Site $site,
        private readonly array $values,
    ) {}

    public static function fromSite(Site $site): self
    {
        $settings = $site->getSettings();
        $values = [];
        foreach ([
            'storagePid', 'mode', 'interval', 'leadTime', 'horizonDays', 'cancelHours', 'notifyEmail',
            'senderEmail', 'senderName', 'chooseResource', 'resourceLabel', 'phoneRequired', 'bookingPage', 'privacyPage', 'imprintPage',
            'timezone', 'location', 'phone', 'retentionDays', 'buffer',
        ] as $key) {
            $values[$key] = $settings->get('slotwise.' . $key);
        }
        foreach (array_keys(self::MAIL_COLORS) as $key) {
            $values[$key] = $settings->get('slotwise.' . $key);
        }
        foreach (self::overrides($site) as $key => $value) {
            if (isset(self::OVERRIDABLE[$key])) {
                $values[$key] = $value;
            }
        }
        return new self($site, $values);
    }

    /** Im Backend gesetzte Überschreibungen dieser Site */
    public static function overrides(Site $site): array
    {
        $stored = GeneralUtility::makeInstance(Registry::class)->get(self::REGISTRY_NAMESPACE, 'override:' . $site->getIdentifier(), []);
        return is_array($stored) ? $stored : [];
    }

    /** Überschreibung setzen (Wert wird auf den erlaubten Bereich begrenzt) oder mit null entfernen */
    public static function setOverride(Site $site, string $key, ?int $value): void
    {
        if (!isset(self::OVERRIDABLE[$key])) {
            throw new \InvalidArgumentException('Not overridable: ' . $key, 1765440000);
        }
        $overrides = self::overrides($site);
        if ($value === null) {
            unset($overrides[$key]);
        } else {
            [$min, $max] = self::OVERRIDABLE[$key];
            $overrides[$key] = max($min, min($max, $value));
        }
        $registry = GeneralUtility::makeInstance(Registry::class);
        $overrides === []
            ? $registry->remove(self::REGISTRY_NAMESPACE, 'override:' . $site->getIdentifier())
            : $registry->set(self::REGISTRY_NAMESPACE, 'override:' . $site->getIdentifier(), $overrides);
    }

    /** Wert aus der Site-Konfiguration, ohne Überschreibung */
    public function siteValue(string $key): mixed
    {
        return $this->site->getSettings()->get('slotwise.' . $key);
    }

    public function storagePid(): int { return (int)($this->values['storagePid'] ?? 0); }
    public function isInstant(): bool { return ($this->values['mode'] ?? '') === self::MODE_INSTANT; }
    public function interval(): int { return max(5, (int)($this->values['interval'] ?? 15)); }
    public function leadMinutes(): int { return max(0, (int)($this->values['leadTime'] ?? 120)); }
    public function horizonDays(): int { return max(1, (int)($this->values['horizonDays'] ?? 60)); }
    public function cancelHours(): int { return max(0, (int)($this->values['cancelHours'] ?? 24)); }
    public function chooseResource(): bool { return (bool)($this->values['chooseResource'] ?? false); }
    public function resourceLabel(): string { return (string)($this->values['resourceLabel'] ?: L10n::t('resourceLabel.default')); }
    public function phoneRequired(): bool { return (bool)($this->values['phoneRequired'] ?? true); }
    public function bookingPage(): int { return (int)($this->values['bookingPage'] ?? 0); }
    public function privacyPage(): int { return (int)($this->values['privacyPage'] ?? 0); }
    public function imprintPage(): int { return (int)($this->values['imprintPage'] ?? 0); }
    public function location(): string { return (string)($this->values['location'] ?? ''); }
    public function phone(): string { return (string)($this->values['phone'] ?? ''); }
    /** Pufferzeit nach einer Leistung in Minuten: eigener Wert der Leistung, sonst Standard */
    public function bufferFor(array $service): int
    {
        $own = $service['buffer'] ?? null;
        return max(0, $own === null || $own === '' ? (int)($this->values['buffer'] ?? 15) : (int)$own);
    }

    public function retentionDays(): int { return max(1, (int)($this->values['retentionDays'] ?? 180)); }

    /** @return string[] */
    public function notifyEmails(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string)($this->values['notifyEmail'] ?? '')))));
    }

    public function senderEmail(): string
    {
        return (string)($this->values['senderEmail'] ?: ($GLOBALS['TYPO3_CONF_VARS']['MAIL']['defaultMailFromAddress'] ?? '') ?: ($this->notifyEmails()[0] ?? ''));
    }

    public function senderName(): string
    {
        return (string)($this->values['senderName'] ?: ($GLOBALS['TYPO3_CONF_VARS']['MAIL']['defaultMailFromName'] ?? ''));
    }

    public function timezone(): \DateTimeZone
    {
        try {
            return new \DateTimeZone((string)($this->values['timezone'] ?: 'Europe/Berlin'));
        } catch (\Exception) {
            return new \DateTimeZone('Europe/Berlin');
        }
    }

    /**
     * Farben für die E-Mail-Templates (Schlüssel ohne Präfix „mail“ und Suffix „Color“, z. B. headerText).
     * Nur Hex-, rgb()- und rgba()-Werte, damit nichts anderes in die style-Attribute gelangt.
     */
    public function mailColors(): array
    {
        $colors = [];
        foreach (self::MAIL_COLORS as $key => $default) {
            $value = trim((string)($this->values[$key] ?? ''));
            if (!preg_match('/^(#[0-9a-f]{3,8}|rgba?\([0-9., %]+\))$/i', $value)) {
                $value = $default;
            }
            $colors[lcfirst(substr($key, 4, -5))] = $value;
        }
        // Dunkelmodus-Regeln als fertiges CSS, weil Fluid geschweifte Klammern im <style>-Block sonst als Array liest
        $colors['darkCss'] = sprintf(
            '.tm-head { background: %1$s !important; color: %2$s !important; } .tm-link { color: %2$s !important; } .tm-btn { background: %3$s !important; color: %4$s !important; }',
            $colors['header'], $colors['headerText'], $colors['button'], $colors['buttonText']
        );
        return $colors;
    }

        /** Für Templates */
    public function toArray(): array
    {
        return [
            'instant' => $this->isInstant(),
            'chooseResource' => $this->chooseResource(),
            'resourceLabel' => $this->resourceLabel(),
            'phoneRequired' => $this->phoneRequired(),
            'privacyPage' => $this->privacyPage(),
            'cancelHours' => $this->cancelHours(),
            'phone' => $this->phone(),
            'phoneRaw' => preg_replace('/[^0-9+]/', '', $this->phone()),
            // Für E-Mails: geschützte Leerzeichen, damit die Nummer nicht umbricht
            'phoneHtml' => str_replace(' ', '&nbsp;', htmlspecialchars($this->phone())),
            'location' => $this->location(),
        ];
    }
}
