<?php

declare(strict_types=1);

namespace AndreLindner\Slotwise\Controller;

use AndreLindner\Slotwise\Domain\Catalog;
use AndreLindner\Slotwise\Domain\Config;
use AndreLindner\Slotwise\Domain\Format;
use AndreLindner\Slotwise\Domain\MailTexts;
use AndreLindner\Slotwise\Domain\Status;
use AndreLindner\Slotwise\Domain\Store;
use AndreLindner\Slotwise\Service\Notifier;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\Template\ModuleTemplate;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\Http\RedirectResponse;
use TYPO3\CMS\Core\Messaging\FlashMessage;
use TYPO3\CMS\Core\Messaging\FlashMessageService;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;

/**
 * Verwaltung im Modul „Termine“: Leistungen mit Dauer und Preis, Team und Räume mit Arbeitszeiten, Urlaub und Schließtage.
 * Bewusst einfache Formulare statt der TYPO3-Datensatzbearbeitung.
 */
#[AsController]
final class ManageController
{
    private const WEEKDAYS = [1 => 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag', 'Sonntag'];
    private const DEFAULT_HOURS = [1 => ['10:00', '20:00'], 2 => ['10:00', '20:00'], 3 => ['10:00', '20:00'], 4 => ['10:00', '20:00'],
        5 => ['10:00', '20:00'], 6 => ['10:00', '20:00'], 7 => ['', '']];

    public function __construct(
        private readonly ModuleTemplateFactory $moduleTemplateFactory,
        private readonly UriBuilder $uriBuilder,
        private readonly PageRenderer $pageRenderer,
        private readonly SiteFinder $siteFinder,
        private readonly FlashMessageService $flashMessageService,
        private readonly ModuleMenu $menu,
        private readonly Catalog $catalog,
        private readonly Store $store,
        private readonly MailTexts $mailTexts,
        private readonly Notifier $notifier,
    ) {}

    // --- Leistungen ---------------------------------------------------------------------------

    public function servicesAction(ServerRequestInterface $request): ResponseInterface
    {
        [$view, $config] = $this->prepare($request, 'services', 'tx_slotwise_service');
        if ($config === null) {
            return $view;
        }
        $resources = $this->catalog->resources($config->storagePid());
        $names = array_column($resources, 'title', 'uid');
        $services = [];
        foreach ($this->catalog->services($config->storagePid()) as $service) {
            $durations = array_map(fn($v) => Format::variantLabel($v), $service['variants']);
            $prices = array_filter(array_map(fn($v) => (string)$v['price'], $service['variants']));
            $services[] = [
                'uid' => (int)$service['uid'],
                'title' => $service['title'],
                'description' => $service['description'],
                'active' => !(int)$service['hidden'],
                'durations' => implode(' · ', $durations),
                'prices' => $this->priceRange($prices),
                'who' => $service['resourceIds'] === [] ? 'alle' : implode(', ', array_filter(array_map(fn($id) => $names[$id] ?? null, $service['resourceIds']))),
                'editUrl' => $this->url('slotwise.serviceEdit', ['uid' => (int)$service['uid']]),
            ];
        }
        return $view->assignMultiple([
            'services' => $services,
            'newUrl' => $this->url('slotwise.serviceEdit'),
            'moveUrl' => $this->url('slotwise.move', ['table' => 'service']),
            'defaultBuffer' => $config->bufferFor([]),
        ])->renderResponse('Manage/Services');
    }

    public function serviceEditAction(ServerRequestInterface $request): ResponseInterface
    {
        [$view, $config] = $this->prepare($request, 'services', 'tx_slotwise_service');
        if ($config === null) {
            return $view;
        }
        $uid = (int)($request->getQueryParams()['uid'] ?? 0);
        $service = $uid > 0 ? $this->catalog->service($config->storagePid(), $uid) : null;
        if ($uid > 0 && $service === null) {
            return $this->redirect('slotwise.services', 'Die Leistung wurde nicht gefunden.', ContextualFeedbackSeverity::ERROR);
        }
        $values = $service === null
            ? ['uid' => 0, 'title' => '', 'description' => '', 'buffer' => '', 'active' => 1, 'resourceIds' => [],
                'variants' => [['uid' => 0, 'duration' => 60, 'price' => '', 'label' => '']]]
            : ['uid' => $uid, 'title' => $service['title'], 'description' => (string)$service['description'],
                'buffer' => $service['buffer'] === null ? '' : (string)$service['buffer'], 'active' => (int)!$service['hidden'],
                'resourceIds' => $service['resourceIds'],
                'variants' => array_map(fn($v) => ['uid' => (int)$v['uid'], 'duration' => (int)$v['duration'], 'price' => (string)$v['price'], 'label' => (string)$v['label']], $service['variants'])];
        return $this->renderServiceForm($view, $config, $values, '');
    }

    public function serviceSaveAction(ServerRequestInterface $request): ResponseInterface
    {
        [$view, $config] = $this->prepare($request, 'services', 'tx_slotwise_service');
        if ($config === null) {
            return $view;
        }
        $in = (array)(($request->getParsedBody() ?? [])['service'] ?? []);
        $pid = $config->storagePid();
        $resourceIds = array_map('intval', array_column($this->catalog->resources($pid), 'uid'));
        $chosen = array_values(array_intersect($resourceIds, array_map('intval', (array)($in['resources'] ?? []))));
        $variants = [];
        foreach ((array)($in['variants'] ?? []) as $row) {
            $duration = (int)($row['duration'] ?? 0);
            if ($duration <= 0) {
                continue;
            }
            $variants[] = [
                'uid' => (int)($row['uid'] ?? 0),
                'duration' => $duration,
                'price' => $this->normalizePrice((string)($row['price'] ?? '')),
                'label' => mb_substr(trim((string)($row['label'] ?? '')), 0, 255),
            ];
        }
        $values = [
            'uid' => (int)($in['uid'] ?? 0),
            'title' => trim((string)($in['title'] ?? '')),
            'description' => trim((string)($in['description'] ?? '')),
            'buffer' => trim((string)($in['buffer'] ?? '')),
            'active' => !empty($in['active']) ? 1 : 0,
            'resourceIds' => $chosen,
            'variants' => $variants,
        ];
        $error = match (true) {
            $values['title'] === '' => 'Bitte einen Namen für die Leistung angeben.',
            $variants === [] => 'Bitte mindestens eine Dauer angeben.',
            // Leere Auswahl würde als „alle“ gespeichert – zum Abschalten gibt es „aktiv“
            $resourceIds !== [] && $chosen === [] => 'Bitte mindestens eine Auswahl bei „' . $config->resourceLabel() . '“ treffen. Zum Abschalten der Leistung den Haken „aktiv“ entfernen.',
            array_filter($variants, fn($v) => $v['duration'] < 5 || $v['duration'] > 600) !== [] => 'Die Dauer muss zwischen 5 und 600 Minuten liegen.',
            $values['buffer'] !== '' && (!ctype_digit($values['buffer']) || (int)$values['buffer'] > 240) => 'Die Pufferzeit muss eine Zahl zwischen 0 und 240 sein (oder leer).',
            default => '',
        };
        if ($values['uid'] > 0 && $this->catalog->service($pid, $values['uid']) === null) {
            return $this->redirect('slotwise.services', 'Die Leistung wurde nicht gefunden.', ContextualFeedbackSeverity::ERROR);
        }
        if ($error !== '') {
            if ($values['variants'] === []) {
                $values['variants'] = [['uid' => 0, 'duration' => '', 'price' => '', 'label' => '']];
            }
            return $this->renderServiceForm($view, $config, $values, $error);
        }
        // Alle angehakt = „alle“, damit neue Teammitglieder automatisch dazukommen
        $resources = count($chosen) === count($resourceIds) ? '' : implode(',', $chosen);
        $this->catalog->saveService($pid, $values['uid'], [
            'title' => mb_substr($values['title'], 0, 255),
            'description' => $values['description'],
            'buffer' => $values['buffer'] === '' ? null : (int)$values['buffer'],
            'hidden' => $values['active'] ? 0 : 1,
            'resources' => $resources,
        ], $variants);
        return $this->redirect('slotwise.services', '„' . $values['title'] . '“ gespeichert.');
    }

    public function serviceDeleteAction(ServerRequestInterface $request): ResponseInterface
    {
        [$view, $config] = $this->prepare($request, 'services', 'tx_slotwise_service');
        if ($config === null) {
            return $view;
        }
        $uid = (int)(($request->getParsedBody() ?? [])['uid'] ?? 0);
        $service = $this->catalog->service($config->storagePid(), $uid);
        if ($service !== null) {
            $this->catalog->deleteService($config->storagePid(), $uid);
        }
        return $this->redirect('slotwise.services', $service ? '„' . $service['title'] . '“ gelöscht. Bestehende Termine bleiben erhalten.' : 'Nicht gefunden.');
    }

    // --- Team und Räume -----------------------------------------------------------------------

    public function teamAction(ServerRequestInterface $request): ResponseInterface
    {
        [$view, $config] = $this->prepare($request, 'team', 'tx_slotwise_resource');
        if ($config === null) {
            return $view;
        }
        $resources = [];
        foreach ($this->catalog->resources($config->storagePid()) as $resource) {
            $resources[] = [
                'uid' => (int)$resource['uid'],
                'title' => $resource['title'],
                'email' => $resource['email'],
                'active' => !(int)$resource['hidden'],
                'hours' => $this->hoursSummary($resource['hours']),
                'editUrl' => $this->url('slotwise.resourceEdit', ['uid' => (int)$resource['uid']]),
            ];
        }
        return $view->assignMultiple([
            'resources' => $resources,
            'newUrl' => $this->url('slotwise.resourceEdit'),
            'moveUrl' => $this->url('slotwise.move', ['table' => 'resource']),
        ])->renderResponse('Manage/Team');
    }

    public function resourceEditAction(ServerRequestInterface $request): ResponseInterface
    {
        [$view, $config] = $this->prepare($request, 'team', 'tx_slotwise_resource');
        if ($config === null) {
            return $view;
        }
        $pid = $config->storagePid();
        $uid = (int)($request->getQueryParams()['uid'] ?? 0);
        $resource = $uid > 0 ? $this->catalog->resource($pid, $uid) : null;
        if ($uid > 0 && $resource === null) {
            return $this->redirect('slotwise.team', 'Nicht gefunden.', ContextualFeedbackSeverity::ERROR);
        }
        if ($resource !== null) {
            $hours = $this->hoursForForm($resource['hours']);
        } else {
            // Neu: Zeiten des ersten Eintrags als Vorschlag, sonst Standard
            $first = $this->catalog->resources($pid)[0] ?? null;
            $hours = $first !== null ? $this->hoursForForm($first['hours']) : $this->hoursForForm(array_map(
                fn($day, $range) => ['weekday' => $day, 'start_time' => $range[0], 'end_time' => $range[1]],
                array_keys(self::DEFAULT_HOURS), self::DEFAULT_HOURS
            ));
        }
        $values = [
            'uid' => $uid,
            'title' => (string)($resource['title'] ?? ''),
            'email' => (string)($resource['email'] ?? ''),
            'active' => $resource === null ? 1 : (int)!$resource['hidden'],
            'hours' => $hours,
        ];
        return $this->renderResourceForm($view, $config, $values, '');
    }

    public function resourceSaveAction(ServerRequestInterface $request): ResponseInterface
    {
        [$view, $config] = $this->prepare($request, 'team', 'tx_slotwise_resource');
        if ($config === null) {
            return $view;
        }
        $pid = $config->storagePid();
        $in = (array)(($request->getParsedBody() ?? [])['resource'] ?? []);
        $hoursIn = (array)($in['hours'] ?? []);
        $hours = [];
        $formHours = [];
        $error = '';
        foreach (self::WEEKDAYS as $day => $name) {
            $hours[$day] = [];
            $formHours[$day] = ['name' => $name, 'ranges' => []];
            foreach ([0, 1] as $i) {
                $from = trim((string)($hoursIn[$day][$i]['from'] ?? ''));
                $to = trim((string)($hoursIn[$day][$i]['to'] ?? ''));
                $formHours[$day]['ranges'][$i] = ['from' => $from, 'to' => $to];
                if ($from === '' && $to === '') {
                    continue;
                }
                if (!preg_match('/^\d{2}:\d{2}$/', $from) || !preg_match('/^\d{2}:\d{2}$/', $to) || $from >= $to) {
                    $error = $name . ': Bitte Beginn und Ende angeben, das Ende muss nach dem Beginn liegen.';
                    continue;
                }
                $hours[$day][] = [$from, $to];
            }
        }
        $values = [
            'uid' => (int)($in['uid'] ?? 0),
            'title' => trim((string)($in['title'] ?? '')),
            'email' => trim((string)($in['email'] ?? '')),
            'active' => !empty($in['active']) ? 1 : 0,
            'hours' => $formHours,
        ];
        if ($values['uid'] > 0 && $this->catalog->resource($pid, $values['uid']) === null) {
            return $this->redirect('slotwise.team', 'Nicht gefunden.', ContextualFeedbackSeverity::ERROR);
        }
        $error = match (true) {
            $values['title'] === '' => 'Bitte einen Namen angeben.',
            $values['email'] !== '' && !filter_var($values['email'], FILTER_VALIDATE_EMAIL) => 'Die E-Mail-Adresse ist ungültig.',
            default => $error,
        };
        if ($error !== '') {
            return $this->renderResourceForm($view, $config, $values, $error);
        }
        $this->catalog->saveResource($pid, $values['uid'], [
            'title' => mb_substr($values['title'], 0, 255),
            'email' => $values['email'],
            'hidden' => $values['active'] ? 0 : 1,
        ], $hours);
        return $this->redirect('slotwise.team', '„' . $values['title'] . '“ gespeichert.');
    }

    public function resourceDeleteAction(ServerRequestInterface $request): ResponseInterface
    {
        [$view, $config] = $this->prepare($request, 'team', 'tx_slotwise_resource');
        if ($config === null) {
            return $view;
        }
        $uid = (int)(($request->getParsedBody() ?? [])['uid'] ?? 0);
        $resource = $this->catalog->resource($config->storagePid(), $uid);
        if ($resource === null) {
            return $this->redirect('slotwise.team', 'Nicht gefunden.', ContextualFeedbackSeverity::ERROR);
        }
        $future = $this->catalog->futureBookings($uid);
        if ($future > 0) {
            return $this->redirect('slotwise.team', '„' . $resource['title'] . '“ hat noch ' . $future . ' kommende Termine. Bitte diese erst verschieben oder absagen, '
                . 'oder den Eintrag nur auf „nicht buchbar“ stellen.', ContextualFeedbackSeverity::WARNING);
        }
        $this->catalog->deleteResource($config->storagePid(), $uid);
        return $this->redirect('slotwise.team', '„' . $resource['title'] . '“ gelöscht.');
    }

    // --- Urlaub und Schließtage ---------------------------------------------------------------

    public function absencesAction(ServerRequestInterface $request): ResponseInterface
    {
        [$view, $config] = $this->prepare($request, 'absences', 'tx_slotwise_closure');
        if ($config === null) {
            return $view;
        }
        $pid = $config->storagePid();
        $query = $request->getQueryParams();
        $showPast = !empty($query['past']);
        $tz = $config->timezone();
        $today = (new \DateTimeImmutable('today', $tz))->format('Y-m-d');
        $resources = $this->catalog->resources($pid);
        $names = array_column($resources, 'title', 'uid');
        $editUid = (int)($query['edit'] ?? 0);
        $editing = null;
        $items = [];
        foreach ($this->catalog->closures($pid, $showPast ? null : $today) as $closure) {
            if ((int)$closure['uid'] === $editUid) {
                $editing = $closure;
            }
            $items[] = [
                'uid' => (int)$closure['uid'],
                'title' => $closure['title'],
                'period' => $this->period((string)$closure['date_from'], (string)($closure['date_to'] ?? ''), $tz),
                'who' => (int)$closure['resource'] === 0 ? 'ganzer Betrieb' : ($names[(int)$closure['resource']] ?? '–'),
                'past' => ($closure['date_to'] ?: $closure['date_from']) < $today,
                'active' => !(int)$closure['hidden'],
                'editUrl' => $this->url('slotwise.absences', ['edit' => (int)$closure['uid']] + ($showPast ? ['past' => 1] : [])),
            ];
        }
        $values = $editing !== null
            ? ['uid' => (int)$editing['uid'], 'title' => $editing['title'], 'from' => $editing['date_from'], 'to' => (string)($editing['date_to'] ?? ''), 'resource' => (int)$editing['resource']]
            : ['uid' => 0, 'title' => '', 'from' => '', 'to' => '', 'resource' => 0];
        return $view->assignMultiple([
            'items' => $items,
            'values' => $values,
            'resources' => $resources,
            'showPast' => $showPast,
            'pastUrl' => $this->url('slotwise.absences', $showPast ? [] : ['past' => 1]),
            'cancelUrl' => $this->url('slotwise.absences'),
            'saveUrl' => $this->url('slotwise.absenceSave'),
            'deleteUrl' => $this->url('slotwise.absenceDelete'),
        ])->renderResponse('Manage/Absences');
    }

    public function absenceSaveAction(ServerRequestInterface $request): ResponseInterface
    {
        [$view, $config] = $this->prepare($request, 'absences', 'tx_slotwise_closure');
        if ($config === null) {
            return $view;
        }
        $pid = $config->storagePid();
        $in = (array)(($request->getParsedBody() ?? [])['absence'] ?? []);
        $from = trim((string)($in['from'] ?? ''));
        $to = trim((string)($in['to'] ?? ''));
        $title = trim((string)($in['title'] ?? '')) ?: 'Urlaub';
        $resource = (int)($in['resource'] ?? 0);
        $valid = fn(string $d) => (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $d);
        if (!$valid($from) || ($to !== '' && (!$valid($to) || $to < $from))) {
            return $this->redirect('slotwise.absences', 'Bitte ein gültiges Datum angeben (das Ende darf nicht vor dem Beginn liegen).', ContextualFeedbackSeverity::ERROR);
        }
        if ($resource > 0 && $this->catalog->resource($pid, $resource) === null) {
            $resource = 0;
        }
        $this->catalog->saveClosure($pid, (int)($in['uid'] ?? 0), [
            'title' => mb_substr($title, 0, 255),
            'date_from' => $from,
            'date_to' => $to === '' || $to === $from ? null : $to,
            'resource' => $resource,
            'hidden' => 0,
        ]);
        // Hinweis auf bestehende Termine in diesem Zeitraum
        $tz = $config->timezone();
        $start = \DateTimeImmutable::createFromFormat('!Y-m-d', $from, $tz);
        $end = \DateTimeImmutable::createFromFormat('!Y-m-d', $to ?: $from, $tz)->modify('+1 day');
        $affected = array_filter($this->store->bookingsBetween($pid, $start->getTimestamp(), $end->getTimestamp()),
            fn($b) => in_array((int)$b['status'], Status::ACTIVE, true) && ($resource === 0 || (int)$b['resource'] === $resource));
        $message = '„' . $title . '“ eingetragen. In dieser Zeit werden online keine Termine angeboten.';
        if ($affected !== []) {
            return $this->redirect('slotwise.absences', $message . ' Achtung: Es gibt bereits ' . count($affected)
                . ' Termin(e) in diesem Zeitraum. Bitte im Kalender verschieben oder absagen.', ContextualFeedbackSeverity::WARNING);
        }
        return $this->redirect('slotwise.absences', $message);
    }

    public function absenceDeleteAction(ServerRequestInterface $request): ResponseInterface
    {
        [$view, $config] = $this->prepare($request, 'absences', 'tx_slotwise_closure');
        if ($config === null) {
            return $view;
        }
        $this->catalog->deleteClosure($config->storagePid(), (int)(($request->getParsedBody() ?? [])['uid'] ?? 0));
        return $this->redirect('slotwise.absences', 'Eintrag gelöscht.');
    }

    // --- E-Mail-Texte ------------------------------------------------------------------------

    public function mailsAction(ServerRequestInterface $request): ResponseInterface
    {
        [$view, $config] = $this->prepare($request, 'mails', 'tx_slotwise_mailtext');
        if ($config === null) {
            return $view;
        }
        $items = [];
        foreach (MailTexts::KINDS as $kind => $title) {
            $record = $this->mailTexts->record($config->storagePid(), $kind);
            $items[] = [
                'kind' => $kind,
                'title' => $title,
                'subject' => $record['subject'] ?? MailTexts::defaults($kind)['subject'],
                'custom' => $record !== null,
                'previewUrl' => $this->url('slotwise.mailPreview', ['kind' => $kind]),
            ];
        }
        $missing = [];
        if ($config->imprintPage() <= 0) {
            $missing[] = 'Impressum';
        }
        if ($config->privacyPage() <= 0) {
            $missing[] = 'Datenschutz';
        }
        return $view->assignMultiple([
            'items' => $items,
            'placeholders' => implode(' ', MailTexts::PLACEHOLDERS),
            'missingPages' => implode(' und ', $missing),
            'editUrl' => $this->url('slotwise.mailEdit'),
            'resetUrl' => $this->url('slotwise.mailReset'),
        ])->renderResponse('Manage/Mails');
    }

    /** Datensatz bei Bedarf mit den Standardtexten anlegen und im Editor öffnen */
    public function mailEditAction(ServerRequestInterface $request): ResponseInterface
    {
        [$view, $config] = $this->prepare($request, 'mails', 'tx_slotwise_mailtext');
        if ($config === null) {
            return $view;
        }
        $kind = (string)(($request->getParsedBody() ?? [])['kind'] ?? '');
        if (!isset(MailTexts::KINDS[$kind])) {
            return $this->redirect('slotwise.mails', 'Unbekannte E-Mail.', ContextualFeedbackSeverity::ERROR);
        }
        $uid = $this->mailTexts->ensure($config->storagePid(), $kind);
        return new RedirectResponse($this->url('record_edit', [
            'edit' => ['tx_slotwise_mailtext' => [$uid => 'edit']],
            'returnUrl' => $this->url('slotwise.mails'),
        ]));
    }

    public function mailResetAction(ServerRequestInterface $request): ResponseInterface
    {
        [$view, $config] = $this->prepare($request, 'mails', 'tx_slotwise_mailtext');
        if ($config === null) {
            return $view;
        }
        $kind = (string)(($request->getParsedBody() ?? [])['kind'] ?? '');
        if (isset(MailTexts::KINDS[$kind])) {
            $this->mailTexts->reset($config->storagePid(), $kind);
        }
        return $this->redirect('slotwise.mails', 'Standardtext für „' . (MailTexts::KINDS[$kind] ?? $kind) . '“ wiederhergestellt.');
    }

    /** Vorschau einer Kunden-Mail mit Beispieldaten */
    public function mailPreviewAction(ServerRequestInterface $request): ResponseInterface
    {
        [$view, $config] = $this->prepare($request, 'mails', 'tx_slotwise_mailtext');
        if ($config === null) {
            return $view;
        }
        $kind = (string)($request->getQueryParams()['kind'] ?? '');
        if (!isset(MailTexts::KINDS[$kind])) {
            return $this->redirect('slotwise.mails', 'Unbekannte E-Mail.', ContextualFeedbackSeverity::ERROR);
        }
        $preview = $this->notifier->preview($config, $kind);
        $view->setTitle('Termine', 'Vorschau: ' . MailTexts::KINDS[$kind]);
        return $view->assignMultiple([
            'title' => MailTexts::KINDS[$kind],
            'kind' => $kind,
            'subject' => $preview['subject'],
            'html' => $preview['html'],
            'backUrl' => $this->url('slotwise.mails'),
            'editUrl' => $this->url('slotwise.mailEdit'),
        ])->renderResponse('Manage/MailPreview');
    }

    // --- Einstellungen ------------------------------------------------------------------------

    /** Einstellungen, die im Notfall ohne Zugriff auf die Site-Konfiguration geändert werden dürfen */
    public function settingsAction(ServerRequestInterface $request): ResponseInterface
    {
        [$view, $config] = $this->prepare($request, 'settings', 'tx_slotwise_service');
        if ($config === null) {
            return $view;
        }
        $overrides = Config::overrides($config->site);
        [$min, $max] = Config::OVERRIDABLE['cancelHours'];
        return $view->assignMultiple([
            'cancelHours' => $config->cancelHours(),
            'cancelHoursSite' => (int)$config->siteValue('cancelHours'),
            'cancelHoursOverridden' => array_key_exists('cancelHours', $overrides),
            'min' => $min,
            'max' => $max,
            'saveUrl' => $this->url('slotwise.settingsSave'),
        ])->renderResponse('Manage/Settings');
    }

    public function settingsSaveAction(ServerRequestInterface $request): ResponseInterface
    {
        [$view, $config] = $this->prepare($request, 'settings', 'tx_slotwise_service');
        if ($config === null) {
            return $view;
        }
        $body = $request->getParsedBody() ?? [];
        if (($body['do'] ?? '') === 'reset') {
            Config::setOverride($config->site, 'cancelHours', null);
            return $this->redirect('slotwise.settings', 'Absagefrist wieder aus der Site-Konfiguration: ' . (int)$config->siteValue('cancelHours') . ' Stunden.');
        }
        $raw = trim((string)($body['cancelHours'] ?? ''));
        [$min, $max] = Config::OVERRIDABLE['cancelHours'];
        if (!preg_match('/^\d+$/', $raw) || (int)$raw < $min || (int)$raw > $max) {
            return $this->redirect('slotwise.settings', 'Bitte eine ganze Zahl von ' . $min . ' bis ' . $max . ' Stunden eingeben.', ContextualFeedbackSeverity::ERROR);
        }
        Config::setOverride($config->site, 'cancelHours', (int)$raw);
        return $this->redirect('slotwise.settings', 'Absagefrist gespeichert: ' . (int)$raw . ' Stunden.');
    }

    // --- Reihenfolge --------------------------------------------------------------------------

    public function moveAction(ServerRequestInterface $request): ResponseInterface
    {
        $kind = (string)($request->getQueryParams()['table'] ?? '');
        $table = $kind === 'resource' ? 'tx_slotwise_resource' : 'tx_slotwise_service';
        [$view, $config] = $this->prepare($request, $kind === 'resource' ? 'team' : 'services', $table);
        if ($config === null) {
            return $view;
        }
        $body = (array)($request->getParsedBody() ?? []);
        $this->catalog->move($table, $config->storagePid(), (int)($body['uid'] ?? 0), (int)($body['direction'] ?? 0));
        return new RedirectResponse($this->url($kind === 'resource' ? 'slotwise.team' : 'slotwise.services'));
    }

    // --- Hilfen -------------------------------------------------------------------------------

    private function renderServiceForm(ModuleTemplate $view, Config $config, array $values, string $error): ResponseInterface
    {
        $resources = $this->catalog->resources($config->storagePid());
        $all = $values['resourceIds'] === [];
        $view->setTitle('Termine', $values['uid'] ? 'Leistung bearbeiten' : 'Neue Leistung');
        return $view->assignMultiple([
            'values' => $values,
            'error' => $error,
            'resources' => array_map(fn($r) => ['uid' => (int)$r['uid'], 'title' => $r['title'],
                'checked' => $all || in_array((int)$r['uid'], $values['resourceIds'], true)], $resources),
            'defaultBuffer' => $config->bufferFor([]),
            'saveUrl' => $this->url('slotwise.serviceSave'),
            'deleteUrl' => $this->url('slotwise.serviceDelete'),
            'backUrl' => $this->url('slotwise.services'),
        ])->renderResponse('Manage/ServiceEdit');
    }

    private function renderResourceForm(ModuleTemplate $view, Config $config, array $values, string $error): ResponseInterface
    {
        $view->setTitle('Termine', $values['uid'] ? 'Eintrag bearbeiten' : 'Neuer Eintrag');
        return $view->assignMultiple([
            'values' => $values,
            'error' => $error,
            'saveUrl' => $this->url('slotwise.resourceSave'),
            'deleteUrl' => $this->url('slotwise.resourceDelete'),
            'backUrl' => $this->url('slotwise.team'),
        ])->renderResponse('Manage/ResourceEdit');
    }

    /**
     * Gemeinsamer Einstieg: View mit Reitern, Konfiguration und Rechteprüfung.
     * Ohne Konfiguration oder Rechte enthält das erste Element die fertige Antwort und das zweite ist null.
     *
     * @return array{0: ModuleTemplate|ResponseInterface, 1: ?Config}
     */
    private function prepare(ServerRequestInterface $request, string $tab, string $table): array
    {
        $view = $this->moduleTemplateFactory->create($request);
        $view->setTitle('Termine');
        $this->pageRenderer->addCssFile('EXT:slotwise/Resources/Public/Css/backend.css');
        $view->assign('tabs', $this->menu->tabs($tab));
        $config = null;
        foreach ($this->siteFinder->getAllSites() as $site) {
            $candidate = Config::fromSite($site);
            if ($candidate->storagePid() > 0) {
                $config = $candidate;
                break;
            }
        }
        if ($config === null) {
            return [$view->assign('notConfigured', true)->renderResponse('Calendar/Index'), null];
        }
        if (!$GLOBALS['BE_USER']->check('tables_modify', $table)) {
            return [$this->redirect('slotwise', 'Keine Berechtigung für diesen Bereich.', ContextualFeedbackSeverity::ERROR), null];
        }
        $view->assign('resourceLabel', $config->resourceLabel());
        return [$view, $config];
    }

    private function url(string $route, array $args = []): string
    {
        return (string)$this->uriBuilder->buildUriFromRoute($route, $args);
    }

    private function redirect(string $route, string $message, ContextualFeedbackSeverity $severity = ContextualFeedbackSeverity::OK): ResponseInterface
    {
        $this->flashMessageService->getMessageQueueByIdentifier()->enqueue(new FlashMessage($message, '', $severity, true));
        return new RedirectResponse($this->url($route));
    }

    /** „53“ oder „53,50“ wird zu „53 €“ bzw. „53,50 €“; anderer Text bleibt, wie er ist */
    private function normalizePrice(string $price): string
    {
        $price = trim($price);
        if (preg_match('/^\d+([.,]\d{1,2})?$/', $price)) {
            return str_replace('.', ',', $price) . ' €';
        }
        return mb_substr($price, 0, 64);
    }

    private function priceRange(array $prices): string
    {
        if ($prices === []) {
            return '';
        }
        $numbers = array_map(fn($p) => (float)str_replace(',', '.', preg_replace('/[^0-9,.]/', '', $p)), $prices);
        $min = min($numbers);
        $max = max($numbers);
        $fmt = fn(float $n) => str_replace('.', ',', (string)(floor($n) == $n ? (int)$n : number_format($n, 2, '.', ''))) . ' €';
        return $min === $max ? $fmt($min) : $fmt($min) . ' – ' . $fmt($max);
    }

    /** Arbeitszeiten für das Formular: je Wochentag zwei Zeitfenster */
    private function hoursForForm(array $hours): array
    {
        $form = [];
        foreach (self::WEEKDAYS as $day => $name) {
            $ranges = array_values(array_filter($hours, fn($h) => (int)$h['weekday'] === $day && $h['start_time'] && $h['end_time']));
            $form[$day] = ['name' => $name, 'ranges' => []];
            foreach ([0, 1] as $i) {
                $form[$day]['ranges'][$i] = [
                    'from' => isset($ranges[$i]) ? substr((string)$ranges[$i]['start_time'], 0, 5) : '',
                    'to' => isset($ranges[$i]) ? substr((string)$ranges[$i]['end_time'], 0, 5) : '',
                ];
            }
        }
        return $form;
    }

    /** „Mo–Sa 10–20 · So 12–19“ */
    private function hoursSummary(array $hours): string
    {
        $short = [1 => 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'];
        $byDay = [];
        foreach (array_keys($short) as $day) {
            $ranges = array_map(fn($h) => $this->shortTime((string)$h['start_time']) . '–' . $this->shortTime((string)$h['end_time']),
                array_filter($hours, fn($h) => (int)$h['weekday'] === $day && $h['start_time'] && $h['end_time']));
            $byDay[$day] = implode(', ', $ranges);
        }
        $parts = [];
        $day = 1;
        while ($day <= 7) {
            $end = $day;
            while ($end < 7 && $byDay[$end + 1] === $byDay[$day]) {
                $end++;
            }
            if ($byDay[$day] !== '') {
                $parts[] = ($end > $day ? $short[$day] . '–' . $short[$end] : $short[$day]) . ' ' . $byDay[$day];
            }
            $day = $end + 1;
        }
        return $parts === [] ? 'keine Arbeitszeiten' : implode(' · ', $parts);
    }

    private function shortTime(string $time): string
    {
        [$h, $m] = array_map('intval', explode(':', $time) + [0, 0]);
        return $m === 0 ? (string)$h : $h . ':' . sprintf('%02d', $m);
    }

    private function period(string $from, string $to, \DateTimeZone $tz): string
    {
        $f = \DateTimeImmutable::createFromFormat('!Y-m-d', $from, $tz);
        $t = $to !== '' ? \DateTimeImmutable::createFromFormat('!Y-m-d', $to, $tz) : null;
        if ($f === false) {
            return $from;
        }
        $label = Format::numericDate($f);
        return $t && $t > $f ? $label . ' – ' . Format::numericDate($t) : $label;
    }
}
