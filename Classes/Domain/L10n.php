<?php

declare(strict_types=1);

namespace AndreLindner\Slotwise\Domain;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Http\ApplicationType;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Labels from EXT:slotwise/Resources/Private/Language/locallang.xlf.
 *
 * Language: the site language in the frontend, the user's language in the backend.
 * Customer e-mails are always rendered in the site's default language via {@see self::forSite()}.
 */
final class L10n
{
    public const FILE = 'LLL:EXT:slotwise/Resources/Private/Language/locallang.xlf:';

    private static ?LanguageService $override = null;

    /** Translated label; arguments are inserted with sprintf (%s, %1$s, %d) */
    public static function t(string $key, string|int|float ...$arguments): string
    {
        $label = self::language()->sL(self::FILE . $key);
        if ($label === '') {
            $label = $key;
        }
        return $arguments === [] ? $label : vsprintf($label, $arguments);
    }

    /** Runs $callback with all labels in the default language of $site (e-mails to customers) */
    public static function forSite(Site $site, callable $callback): mixed
    {
        $previous = self::$override;
        self::$override = GeneralUtility::makeInstance(LanguageServiceFactory::class)
            ->createFromSiteLanguage($site->getDefaultLanguage());
        try {
            return $callback();
        } finally {
            self::$override = $previous;
        }
    }

    /** Two-letter language code for Fluid's f:translate(languageKey: …) in e-mails */
    public static function languageKey(Site $site): string
    {
        return $site->getDefaultLanguage()->getLocale()->getLanguageCode();
    }

    private static function language(): LanguageService
    {
        if (self::$override !== null) {
            return self::$override;
        }
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;
        if ($request instanceof ServerRequestInterface && ApplicationType::fromRequest($request)->isFrontend()) {
            $language = $request->getAttribute('language');
            if ($language instanceof SiteLanguage) {
                return GeneralUtility::makeInstance(LanguageServiceFactory::class)->createFromSiteLanguage($language);
            }
        }
        if (($GLOBALS['LANG'] ?? null) instanceof LanguageService) {
            return $GLOBALS['LANG'];
        }
        return GeneralUtility::makeInstance(LanguageServiceFactory::class)->create('en');
    }
}
