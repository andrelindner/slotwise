<?php

declare(strict_types=1);

namespace AndreLindner\Slotwise\Controller;

use AndreLindner\Slotwise\Domain\L10n;
use AndreLindner\Slotwise\Domain\Config;
use AndreLindner\Slotwise\Domain\Format;
use AndreLindner\Slotwise\Domain\Status;
use AndreLindner\Slotwise\Domain\Store;
use AndreLindner\Slotwise\Service\Availability;
use AndreLindner\Slotwise\Service\BookingService;
use AndreLindner\Slotwise\Service\SlotTakenException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\Template\Components\ComponentFactory;
use TYPO3\CMS\Backend\Template\ModuleTemplate;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Http\RedirectResponse;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Imaging\IconSize;
use TYPO3\CMS\Core\Messaging\FlashMessage;
use TYPO3\CMS\Core\Messaging\FlashMessageService;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;

/**
 * Backend-Modul „Termine“: Wochen-/Tageskalender je Ressource, Termine eintragen, ändern, bestätigen, absagen.
 */
#[AsController]
final class CalendarController
{
    private const MODULE = 'slotwise';
    /** Höhe einer Stunde im Kalender in Pixeln */
    private const PX_PER_HOUR = 64;

    public function __construct(
        private readonly ModuleTemplateFactory $moduleTemplateFactory,
        private readonly UriBuilder $uriBuilder,
        private readonly PageRenderer $pageRenderer,
        private readonly SiteFinder $siteFinder,
        private readonly Store $store,
        private readonly Availability $availability,
        private readonly BookingService $bookingService,
        private readonly FlashMessageService $flashMessageService,
        private readonly ComponentFactory $componentFactory,
        private readonly IconFactory $iconFactory,
        private readonly ModuleMenu $menu,
    ) {}

    public function indexAction(ServerRequestInterface $request): ResponseInterface
    {
        $view = $this->view($request);
        $config = $this->config();
        if ($config === null) {
            return $this->notConfigured($view);
        }
        if (!Access::canReadBookings($config->storagePid())) {
            return $this->noAccess($view, $config);
        }
        $pid = $config->storagePid();
        $tz = $config->timezone();
        $query = $request->getQueryParams();
        $date = $this->parseDate((string)($query['date'] ?? ''), $tz) ?? new \DateTimeImmutable('today', $tz);
        $explicitView = in_array($query['view'] ?? '', ['day', 'week'], true);
        $mode = $explicitView ? $query['view'] : 'week';
        $filter = (int)($query['resource'] ?? 0);

        $first = $mode === 'week' ? $date->modify('-' . ((int)$date->format('N') - 1) . ' days') : $date;
        $count = $mode === 'week' ? 7 : 1;
        $after = $first->modify('+' . $count . ' days');

        $allResources = $this->store->resources($pid);
        $resources = $filter > 0 ? array_values(array_filter($allResources, fn($r) => (int)$r['uid'] === $filter)) : $allResources;
        $bookings = $this->store->bookingsBetween($pid, $first->getTimestamp(), $after->getTimestamp());
        $closures = $this->store->closures($pid, $first->format('Y-m-d'), $after->modify('-1 day')->format('Y-m-d'));
        $known = array_map(fn($r) => (int)$r['uid'], $allResources);
        if ($filter === 0 && array_filter($bookings, fn($b) => !in_array((int)$b['resource'], $known, true))) {
            $resources[] = ['uid' => 0, 'title' => 'ohne Zuordnung', 'hours' => []];
        }
        if ($filter > 0) {
            $bookings = array_values(array_filter($bookings, fn($b) => (int)$b['resource'] === $filter));
        }

        // Sichtbarer Zeitraum: früheste Öffnung bis späteste Schließung, erweitert um Buchungen außerhalb
        [$minMinute, $maxMinute] = [24 * 60, 0];
        foreach ($resources as $resource) {
            foreach ($resource['hours'] as $hours) {
                if ($hours['start_time'] && $hours['end_time']) {
                    $minMinute = min($minMinute, $this->minutes((string)$hours['start_time']));
                    $maxMinute = max($maxMinute, $this->minutes((string)$hours['end_time']));
                }
            }
        }
        foreach ($bookings as $booking) {
            $start = (new \DateTimeImmutable('@' . (int)$booking['start']))->setTimezone($tz);
            $end = (new \DateTimeImmutable('@' . ((int)$booking['end'] + (int)$booking['buffer'] * 60)))->setTimezone($tz);
            $minMinute = min($minMinute, (int)$start->format('G') * 60 + (int)$start->format('i'));
            $maxMinute = max($maxMinute, $end->format('Y-m-d') !== $start->format('Y-m-d') ? 24 * 60 : (int)$end->format('G') * 60 + (int)$end->format('i'));
        }
        if ($minMinute >= $maxMinute) {
            [$minMinute, $maxMinute] = [9 * 60, 20 * 60];
        }
        $minMinute = intdiv($minMinute, 60) * 60;
        $maxMinute = min(24 * 60, (int)ceil($maxMinute / 60) * 60);
        $ppm = self::PX_PER_HOUR / 60;

        $calendarUrl = fn(array $args) => (string)$this->uriBuilder->buildUriFromRoute(self::MODULE, array_filter($args + [
            'date' => $date->format('Y-m-d'), 'view' => $mode, 'resource' => $filter,
        ]));
        $returnUrl = $calendarUrl([]);
        $now = time();
        $today = (new \DateTimeImmutable('today', $tz))->format('Y-m-d');

        $days = [];
        for ($day = $first; $day < $after; $day = $day->modify('+1 day')) {
            $ymd = $day->format('Y-m-d');
            $dayClosures = array_values(array_filter($closures, fn($c) => $c['date_from'] <= $ymd && ($c['date_to'] ?: $c['date_from']) >= $ymd));
            $lanes = [];
            foreach ($resources as $resource) {
                $rid = (int)$resource['uid'];
                $open = [];
                foreach ($resource['hours'] as $hours) {
                    if ((int)$hours['weekday'] === (int)$day->format('N') && $hours['start_time'] && $hours['end_time']) {
                        $from = $this->minutes((string)$hours['start_time']);
                        $open[] = ['top' => round(($from - $minMinute) * $ppm), 'height' => round(($this->minutes((string)$hours['end_time']) - $from) * $ppm)];
                    }
                }
                $closed = array_values(array_filter($dayClosures, fn($c) => (int)$c['resource'] === 0 || (int)$c['resource'] === $rid));
                $items = [];
                foreach ($bookings as $booking) {
                    $start = (new \DateTimeImmutable('@' . (int)$booking['start']))->setTimezone($tz);
                    if ((int)$booking['resource'] !== $rid && !($rid === 0 && !in_array((int)$booking['resource'], $known, true))) {
                        continue;
                    }
                    if ($start->format('Y-m-d') !== $ymd) {
                        continue;
                    }
                    $startMinute = (int)$start->format('G') * 60 + (int)$start->format('i');
                    $duration = max(0, ((int)$booking['end'] - (int)$booking['start']) / 60);
                    $status = (int)$booking['status'];
                    $items[] = [
                        'uid' => (int)$booking['uid'],
                        'top' => round(($startMinute - $minMinute) * $ppm),
                        'height' => max(22, round($duration * $ppm)),
                        'buffer' => in_array($status, Status::ACTIVE, true) ? round((int)$booking['buffer'] * $ppm) : 0,
                        'time' => Format::time($start) . '–' . Format::time((new \DateTimeImmutable('@' . (int)$booking['end']))->setTimezone($tz)),
                        'name' => (string)$booking['name'],
                        'service' => (string)$booking['service_title'],
                        'phone' => (string)$booking['phone'],
                        'status' => $status,
                        'statusKey' => $this->statusKey($status),
                        'statusLabel' => Status::label($status),
                        'backend' => ($booking['source'] ?? '') === 'backend',
                        'past' => (int)$booking['end'] < $now,
                        'editUrl' => (string)$this->uriBuilder->buildUriFromRoute(self::MODULE . '.edit', ['uid' => (int)$booking['uid'], 'returnUrl' => $returnUrl]),
                    ];
                }
                $lanes[] = [
                    'uid' => $rid,
                    'title' => (string)$resource['title'],
                    'open' => $open,
                    'closed' => $closed,
                    'bookings' => $items,
                ];
            }
            $nowLine = null;
            if ($ymd === $today) {
                $minute = (int)(new \DateTimeImmutable('now', $tz))->format('G') * 60 + (int)(new \DateTimeImmutable('now', $tz))->format('i');
                if ($minute >= $minMinute && $minute <= $maxMinute) {
                    $nowLine = round(($minute - $minMinute) * $ppm);
                }
            }
            $days[] = [
                'date' => $ymd,
                'weekday' => Format::shortWeekday($day),
                'label' => $day->format('d.m.'),
                'longLabel' => Format::longDate($day),
                'isToday' => $ymd === $today,
                'closures' => $dayClosures,
                'lanes' => $lanes,
                'nowLine' => $nowLine,
                'dayUrl' => $calendarUrl(['date' => $ymd, 'view' => 'day']),
            ];
        }

        $axis = [];
        for ($m = $minMinute; $m < $maxMinute; $m += 60) {
            $axis[] = ['label' => intdiv($m, 60) . ':00', 'top' => round(($m - $minMinute) * $ppm)];
        }

        $step = $mode === 'week' ? '7 days' : '1 day';
        $requests = array_map(fn($b) => ['date' => Format::numericDate((new \DateTimeImmutable('@' . (int)$b['start']))->setTimezone($tz))]
            + Format::booking($b, $tz, $this->resourceTitle($allResources, (int)$b['resource'])) + [
            'editUrl' => (string)$this->uriBuilder->buildUriFromRoute(self::MODULE . '.edit', ['uid' => (int)$b['uid'], 'returnUrl' => $returnUrl]),
        ], $this->store->openRequests($pid));

        $resourceOptions = [['uid' => 0, 'title' => L10n::t('be.cal.all'), 'url' => $calendarUrl(['resource' => 0]), 'active' => $filter === 0]];
        foreach ($allResources as $resource) {
            $resourceOptions[] = ['uid' => (int)$resource['uid'], 'title' => (string)$resource['title'],
                'url' => $calendarUrl(['resource' => (int)$resource['uid']]), 'active' => $filter === (int)$resource['uid']];
        }

        $newUrl = (string)$this->uriBuilder->buildUriFromRoute(self::MODULE . '.edit', ['returnUrl' => $returnUrl]);
        $this->addButton($view, $newUrl, L10n::t('be.cal.new'), 'actions-plus');

        $title = $mode === 'week'
            ? $first->format('d.m.') . ' – ' . $after->modify('-1 day')->format('d.m.Y')
            : Format::numericDate($first);

        return $view->assignMultiple([
            'tabs' => $this->menu->tabs('calendar', $pid),
            'mode' => $mode,
            'explicitView' => $explicitView,
            'title' => $title,
            'days' => $days,
            'axis' => $axis,
            'height' => round(($maxMinute - $minMinute) * $ppm),
            'minMinute' => $minMinute,
            'ppm' => $ppm,
            'interval' => $config->interval(),
            'laneCount' => count($resources),
            'resourceOptions' => count($allResources) > 1 ? $resourceOptions : [],
            'resourceLabel' => $config->resourceLabel(),
            'requests' => $requests,
            'newUrl' => $newUrl,
            'urls' => [
                'prev' => $calendarUrl(['date' => $date->modify('-' . $step)->format('Y-m-d')]),
                'next' => $calendarUrl(['date' => $date->modify('+' . $step)->format('Y-m-d')]),
                'today' => $calendarUrl(['date' => $today]),
                'week' => $calendarUrl(['view' => 'week']),
                'day' => $calendarUrl(['view' => 'day']),
            ],
        ])->renderResponse('Calendar/Index');
    }

    /** Formular: neuer Termin (Vorbelegung über date, time, resource) oder bestehenden Termin bearbeiten (uid) */
    public function editAction(ServerRequestInterface $request): ResponseInterface
    {
        $view = $this->view($request);
        $config = $this->config();
        if ($config === null) {
            return $this->notConfigured($view);
        }
        if (!Access::canReadBookings($config->storagePid())) {
            return $this->noAccess($view, $config);
        }
        $query = $request->getQueryParams();
        $tz = $config->timezone();
        $booking = null;
        if ((int)($query['uid'] ?? 0) > 0) {
            $booking = $this->booking($config, (int)$query['uid']);
            if ($booking === null) {
                $this->flash(L10n::t('be.msg.bookingNotFound'), ContextualFeedbackSeverity::ERROR);
                return new RedirectResponse($this->returnUrl($request));
            }
            $start = (new \DateTimeImmutable('@' . (int)$booking['start']))->setTimezone($tz);
            $values = [
                'date' => $start->format('Y-m-d'),
                'time' => $start->format('H:i'),
                'resource' => (int)$booking['resource'],
                'variant' => (int)$booking['variant'],
                'name' => $booking['name'],
                'phone' => $booking['phone'],
                'email' => $booking['email'],
                'note' => (string)$booking['note'],
                'notify' => 1,
            ];
        } else {
            $date = $this->parseDate((string)($query['date'] ?? ''), $tz) ?? new \DateTimeImmutable('today', $tz);
            $values = [
                'date' => $date->format('Y-m-d'),
                'time' => preg_match('/^\d{1,2}:\d{2}$/', (string)($query['time'] ?? '')) ? sprintf('%05s', $query['time']) : '',
                'resource' => (int)($query['resource'] ?? 0),
                'variant' => 0,
                'name' => '', 'phone' => '', 'email' => '', 'note' => '',
                'notify' => 1,
            ];
        }
        return $this->renderForm($view, $request, $config, $values, $booking, '');
    }

    public function saveAction(ServerRequestInterface $request): ResponseInterface
    {
        $view = $this->view($request);
        $config = $this->config();
        if ($config === null) {
            return $this->notConfigured($view);
        }
        $returnUrl = $this->returnUrl($request);
        if (!Access::canEditBookings($config->storagePid())) {
            $this->flash(L10n::t('be.msg.noEditAccess'), ContextualFeedbackSeverity::ERROR);
            return new RedirectResponse($returnUrl);
        }
        $pid = $config->storagePid();
        $tz = $config->timezone();
        $input = (array)(($request->getParsedBody() ?? [])['termin'] ?? []);
        $values = [
            'date' => trim((string)($input['date'] ?? '')),
            'time' => trim((string)($input['time'] ?? '')),
            'resource' => (int)($input['resource'] ?? 0),
            'variant' => (int)($input['variant'] ?? 0),
            'name' => trim((string)($input['name'] ?? '')),
            'phone' => trim((string)($input['phone'] ?? '')),
            'email' => trim((string)($input['email'] ?? '')),
            'note' => trim((string)($input['note'] ?? '')),
            'notify' => !empty($input['notify']) ? 1 : 0,
            'allowOutside' => !empty($input['allowOutside']) ? 1 : 0,
        ];
        $booking = null;
        if ((int)($input['uid'] ?? 0) > 0) {
            $booking = $this->booking($config, (int)$input['uid']);
            if ($booking === null) {
                $this->flash(L10n::t('be.msg.bookingNotFound'), ContextualFeedbackSeverity::ERROR);
                return new RedirectResponse($returnUrl);
            }
        }

        $start = \DateTimeImmutable::createFromFormat('!Y-m-d H:i', $values['date'] . ' ' . $values['time'], $tz);
        $variant = $values['variant'] > 0 ? $this->store->variant($values['variant']) : null;
        $resourceIds = array_map(fn($r) => (int)$r['uid'], $this->store->resources($pid));
        $error = match (true) {
            $start === false => L10n::t('be.msg.dateTimeRequired'),
            $variant === null || (int)$variant['serviceRecord']['pid'] !== $pid => L10n::t('be.msg.serviceRequired'),
            !in_array($values['resource'], $resourceIds, true) => L10n::t('be.msg.chooseResource', $config->resourceLabel()),
            $values['name'] === '' => L10n::t('be.msg.nameRequired'),
            $values['email'] !== '' && !filter_var($values['email'], FILTER_VALIDATE_EMAIL) => L10n::t('be.msg.emailInvalid'),
            default => '',
        };
        if ($error !== '') {
            return $this->renderForm($view, $request, $config, $values, $booking, $error);
        }
        $customer = [
            'name' => mb_substr($values['name'], 0, 255),
            'phone' => mb_substr($values['phone'], 0, 64),
            'email' => mb_substr($values['email'], 0, 255),
            'note' => $values['note'],
        ];
        try {
            if ($booking === null) {
                $saved = $this->bookingService->createByStaff($config, $pid, $variant, $start->getTimestamp(), $values['resource'], $customer,
                    $values['notify'] === 1 && $customer['email'] !== '', $values['allowOutside'] === 1);
                $message = L10n::t('be.msg.bookingAdded', $saved['name'])
                    . ($values['notify'] === 1 && $customer['email'] !== '' ? ' ' . L10n::t('be.msg.customerConfirmed') : '');
            } else {
                $saved = $this->bookingService->updateByStaff($config, $booking, $variant, $start->getTimestamp(), $values['resource'], $customer,
                    $values['notify'] === 1, $values['allowOutside'] === 1);
                $message = L10n::t('be.msg.bookingSaved', $saved['name']);
            }
        } catch (SlotTakenException $e) {
            return $this->renderForm($view, $request, $config, $values, $booking, $e->getMessage(), $e->getCode() === 1733600002);
        }
        $this->flash($message);
        return new RedirectResponse($this->calendarAt($request, $start));
    }

    public function statusAction(ServerRequestInterface $request): ResponseInterface
    {
        $config = $this->config();
        $returnUrl = $this->returnUrl($request);
        if ($config === null || !Access::canEditBookings($config->storagePid())) {
            $this->flash(L10n::t('be.msg.noEditAccess'), ContextualFeedbackSeverity::ERROR);
            return new RedirectResponse($returnUrl);
        }
        $body = (array)($request->getParsedBody() ?? []);
        $booking = $this->booking($config, (int)($body['uid'] ?? 0));
        $status = (int)($body['status'] ?? -1);
        if ($booking === null || !in_array($status, [Status::CONFIRMED, Status::DECLINED, Status::CANCELLED], true)) {
            $this->flash(L10n::t('be.msg.bookingNotFound'), ContextualFeedbackSeverity::ERROR);
            return new RedirectResponse($returnUrl);
        }
        if ($status === Status::CONFIRMED && !in_array((int)$booking['status'], Status::ACTIVE, true)) {
            // Wieder aktivieren: nur wenn die Zeit noch frei ist
            $check = $this->availability->check($config, (int)$booking['pid'], (int)$booking['resource'], (int)$booking['start'], (int)$booking['end'], (int)$booking['buffer'], (int)$booking['uid']);
            if ($check['conflict']) {
                $this->flash(L10n::t('be.msg.slotTaken'), ContextualFeedbackSeverity::ERROR);
                return new RedirectResponse($returnUrl);
            }
        }
        $notify = !empty($body['notify']) && filter_var($booking['email'], FILTER_VALIDATE_EMAIL) && $status !== Status::CANCELLED;
        $this->bookingService->setStatusByStaff($config, $booking, $status, $notify);
        $this->flash(L10n::t('be.msg.statusChanged', $booking['name'], Status::label($status)) . ($notify ? ' ' . L10n::t('be.msg.customerInformed') : ''));
        return new RedirectResponse($returnUrl);
    }

    private function renderForm(ModuleTemplate $view, ServerRequestInterface $request, Config $config, array $values, ?array $booking, string $error, bool $offerOutside = false): ResponseInterface
    {
        $pid = $config->storagePid();
        $tz = $config->timezone();
        $returnUrl = $this->returnUrl($request);
        $services = $this->store->services($pid);
        $resources = $this->store->resources($pid);
        if ($values['resource'] === 0 && $resources !== []) {
            $values['resource'] = (int)$resources[0]['uid'];
        }
        $display = null;
        if ($booking !== null) {
            $display = ['date' => Format::numericDate((new \DateTimeImmutable('@' . (int)$booking['start']))->setTimezone($tz))]
                + Format::booking($booking, $tz, $this->resourceTitle($resources, (int)$booking['resource'])) + [
                'statusKey' => $this->statusKey((int)$booking['status']),
                'active' => in_array((int)$booking['status'], Status::ACTIVE, true),
                'requested' => (int)$booking['status'] === Status::REQUESTED,
                'backend' => ($booking['source'] ?? '') === 'backend',
                'created' => $booking['crdate'] ? $this->createdLabel((int)$booking['crdate'], $tz) : '',
                'hasEmail' => (bool)filter_var($booking['email'], FILTER_VALIDATE_EMAIL),
            ];
            // Gespeicherte Variante gibt es nicht mehr: Auswahl leer lassen
            if ($this->store->variant((int)$booking['variant']) === null) {
                $values['variant'] = 0;
            }
        }
        $view->getDocHeaderComponent()->getButtonBar()->addButton($this->componentFactory->createBackButton($returnUrl));
        if ($booking !== null) {
            $this->addButton($view, (string)$this->uriBuilder->buildUriFromRoute('record_edit', [
                'edit' => ['tx_slotwise_booking' => [(int)$booking['uid'] => 'edit']],
                'returnUrl' => $returnUrl,
            ]), L10n::t('be.cal.allFields'), 'actions-open');
        }
        $view->setTitle(L10n::t('be.cal.title'), $booking === null ? L10n::t('be.cal.new') : L10n::t('be.cal.edit'));
        return $view->assignMultiple([
            'values' => $values,
            'booking' => $display,
            'uid' => $booking === null ? 0 : (int)$booking['uid'],
            'error' => $error,
            'offerOutside' => $offerOutside || !empty($values['allowOutside']),
            'services' => $services,
            'resources' => $resources,
            'resourceLabel' => $config->resourceLabel(),
            'interval' => $config->interval() * 60,
            'returnUrl' => $returnUrl,
            'saveUrl' => (string)$this->uriBuilder->buildUriFromRoute(self::MODULE . '.save', ['returnUrl' => $returnUrl]),
            'statusUrl' => (string)$this->uriBuilder->buildUriFromRoute(self::MODULE . '.status', ['returnUrl' => $returnUrl]),
        ])->renderResponse('Calendar/Edit');
    }

    private function view(ServerRequestInterface $request): ModuleTemplate
    {
        $view = $this->moduleTemplateFactory->create($request);
        $view->setTitle(L10n::t('be.cal.title'));
        $this->pageRenderer->addCssFile('EXT:slotwise/Resources/Public/Css/backend.css');
        return $view;
    }

    private function notConfigured(ModuleTemplate $view): ResponseInterface
    {
        return $view->assign('notConfigured', true)->renderResponse('Calendar/Index');
    }

    /** The user may not see the bookings: first section the user may manage, otherwise a notice */
    private function noAccess(ModuleTemplate $view, Config $config): ResponseInterface
    {
        $url = $this->menu->firstAllowedUrl($config->storagePid());
        if ($url !== null) {
            return new RedirectResponse($url);
        }
        return $view->assignMultiple(['notConfigured' => true, 'noAccess' => true])->renderResponse('Calendar/Index');
    }

    /** Erste Site mit eingestelltem Ordner für die Terminbuchung */
    private function config(): ?Config
    {
        foreach ($this->siteFinder->getAllSites() as $site) {
            $config = Config::fromSite($site);
            if ($config->storagePid() > 0) {
                return $config;
            }
        }
        return null;
    }

    private function booking(Config $config, int $uid): ?array
    {
        $booking = $uid > 0 ? $this->store->row('tx_slotwise_booking', $uid) : null;
        return $booking !== null && (int)$booking['pid'] === $config->storagePid() ? $booking : null;
    }

    private function returnUrl(ServerRequestInterface $request): string
    {
        $url = (string)($request->getQueryParams()['returnUrl'] ?? '');
        // Nur Ziele im Backend zulassen
        $base = (string)$this->uriBuilder->buildUriFromRoute(self::MODULE);
        $prefix = substr($base, 0, (int)strpos($base, '/module/') ?: 0);
        return $url !== '' && $prefix !== '' && str_starts_with($url, $prefix . '/') && !str_starts_with($url, '//') ? $url : $base;
    }

    /** Kalender an dem Tag eines Termins, Ansicht und Filter aus der Rücksprungadresse beibehalten */
    private function calendarAt(ServerRequestInterface $request, \DateTimeImmutable $day): string
    {
        parse_str((string)parse_url($this->returnUrl($request), PHP_URL_QUERY), $args);
        return (string)$this->uriBuilder->buildUriFromRoute(self::MODULE, array_filter([
            'date' => $day->format('Y-m-d'),
            'view' => in_array($args['view'] ?? '', ['day', 'week'], true) ? $args['view'] : null,
            'resource' => (int)($args['resource'] ?? 0),
        ]));
    }

    private function addButton(ModuleTemplate $view, string $url, string $title, string $icon): void
    {
        $button = $this->componentFactory->createLinkButton()
            ->setHref($url)
            ->setTitle($title)
            ->setShowLabelText(true)
            ->setIcon($this->iconFactory->getIcon($icon, IconSize::SMALL));
        $view->getDocHeaderComponent()->getButtonBar()->addButton($button);
    }

    private function flash(string $message, ContextualFeedbackSeverity $severity = ContextualFeedbackSeverity::OK): void
    {
        $this->flashMessageService->getMessageQueueByIdentifier()
            ->enqueue(new FlashMessage($message, '', $severity, true));
    }

    private function resourceTitle(array $resources, int $uid): string
    {
        foreach ($resources as $resource) {
            if ((int)$resource['uid'] === $uid) {
                return (string)$resource['title'];
            }
        }
        return '';
    }

    private function statusKey(int $status): string
    {
        return match ($status) {
            Status::CONFIRMED => 'confirmed',
            Status::DECLINED => 'declined',
            Status::CANCELLED => 'cancelled',
            default => 'requested',
        };
    }

    private function minutes(string $time): int
    {
        [$h, $m] = array_map('intval', explode(':', $time) + [0, 0]);
        return $h * 60 + $m;
    }

    private function parseDate(string $value, \DateTimeZone $tz): ?\DateTimeImmutable
    {
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $value, $tz) : false;
        return $date ?: null;
    }

    private function backendUser(): BackendUserAuthentication
    {
        return $GLOBALS['BE_USER'];
    }

    /** "07.12.2026, 14:05 Uhr" */
    private function createdLabel(int $timestamp, \DateTimeZone $tz): string
    {
        $created = (new \DateTimeImmutable('@' . $timestamp))->setTimezone($tz);
        return L10n::t('be.cal.createdAt', $created->format(L10n::t('format.numericDate')), $created->format('H:i'));
    }
}
