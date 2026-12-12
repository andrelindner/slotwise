<?php

declare(strict_types=1);

namespace AndreLindner\Slotwise\Controller;

use AndreLindner\Slotwise\Domain\Config;
use AndreLindner\Slotwise\Domain\Format;
use AndreLindner\Slotwise\Domain\Status;
use AndreLindner\Slotwise\Domain\Store;
use AndreLindner\Slotwise\Service\Availability;
use AndreLindner\Slotwise\Service\BookingService;
use AndreLindner\Slotwise\Service\SlotTakenException;
use AndreLindner\Slotwise\Service\SpamGuard;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Extbase\Http\ForwardResponse;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

/**
 * Ablauf: Leistung und Dauer wählen → Tag und Uhrzeit → Angaben → Bestätigung.
 * Dazu Storno durch den Kunden und Bestätigen/Absagen durch den Betrieb über Links aus der E-Mail.
 */
final class BookingController extends ActionController
{
    private const DAYS_PER_PAGE = 7;

    public function __construct(
        private readonly Store $store,
        private readonly Availability $availability,
        private readonly BookingService $bookings,
        private readonly SpamGuard $spamGuard,
    ) {}

    public function listAction(int $service = 0): ResponseInterface
    {
        $services = $this->store->services($this->pid());
        foreach ($services as &$s) {
            $durations = array_map(fn($v) => (int)$v['duration'], $s['variants']);
            $prices = array_filter(array_map(fn($v) => self::amount((string)$v['price']), $s['variants']), fn($p) => $p !== null);
            $min = min($durations);
            $max = max($durations);
            $s['durationRange'] = $min === $max ? $min . ' Min.' : $min . '–' . $max . ' Min.';
            $s['priceFrom'] = $prices === [] ? '' : (count($prices) > 1 ? 'ab ' : '') . self::euro(min($prices));
            $s['open'] = (int)$s['uid'] === $service || count($services) === 1;
        }
        unset($s);
        $this->view->assignMultiple([
            'services' => $services,
            'config' => $this->config()->toArray(),
            'step' => 1,
        ]);
        return $this->htmlResponse();
    }

    public function slotsAction(int $variant = 0, string $from = '', string $date = '', int $resource = 0): ResponseInterface
    {
        $config = $this->config();
        $record = $this->store->variant($variant);
        if ($record === null || !$this->bookable($record)) {
            return $this->redirect('list');
        }
        $tz = $config->timezone();
        $today = new \DateTimeImmutable('today', $tz);
        $lastDay = $today->modify('+' . $config->horizonDays() . ' days');
        $start = $this->parseDate($from, $tz) ?? $today;
        if ($start < $today || $start > $lastDay) {
            $start = $today;
        }

        $slots = $this->availability->slots($config, $this->pid(), $record, $start, self::DAYS_PER_PAGE, $resource);
        $selected = isset($slots[$date]) ? $date : (array_key_first(array_filter($slots)) ?? '');

        $days = [];
        foreach ($slots as $day => $times) {
            $d = new \DateTimeImmutable($day, $tz);
            $days[] = [
                'date' => $day,
                'weekday' => Format::shortWeekday($d),
                'day' => $d->format('j.n.'),
                'long' => Format::longDate($d),
                'count' => count($times),
                'selected' => $day === $selected,
                'today' => $day === $today->format('Y-m-d'),
            ];
        }
        $times = [];
        foreach ($slots[$selected] ?? [] as $ts => $resources) {
            $times[] = ['ts' => $ts, 'label' => Format::time((new \DateTimeImmutable('@' . $ts))->setTimezone($tz))];
        }
        $prev = $start->modify('-' . self::DAYS_PER_PAGE . ' days');
        $next = $start->modify('+' . self::DAYS_PER_PAGE . ' days');

        $this->view->assignMultiple([
            'variant' => $record,
            'service' => $record['serviceRecord'],
            'days' => $days,
            'times' => $times,
            'selectedLong' => $selected ? Format::longDate(new \DateTimeImmutable($selected, $tz)) : '',
            'from' => $start->format('Y-m-d'),
            'prev' => $start > $today ? max($prev, $today)->format('Y-m-d') : '',
            'next' => $next <= $lastDay ? $next->format('Y-m-d') : '',
            'resource' => $resource,
            'resources' => $config->chooseResource()
                ? $this->availability->resourcesFor($config, $this->pid(), $record['serviceRecord'])
                : [],
            'config' => $config->toArray(),
            'step' => 2,
        ]);
        return $this->htmlResponse();
    }

    public function formAction(int $variant = 0, int $start = 0, int $resource = 0, array $values = [], array $errors = [], string $ts = ''): ResponseInterface
    {
        $config = $this->config();
        $record = $this->store->variant($variant);
        if ($record === null || !$this->bookable($record) || $start < time()) {
            return $this->redirect('list');
        }
        $when = (new \DateTimeImmutable('@' . $start))->setTimezone($config->timezone());
        $resourceRecord = $resource > 0 ? $this->store->row('tx_slotwise_resource', $resource) : null;
        $this->view->assignMultiple([
            'variant' => $record,
            'service' => $record['serviceRecord'],
            'start' => $start,
            'resource' => $resource,
            'resourceTitle' => $resourceRecord['title'] ?? '',
            'date' => Format::longDate($when),
            'time' => Format::time($when) . ' Uhr',
            'dayParam' => $when->format('Y-m-d'),
            'values' => $values + ['name' => '', 'email' => '', 'phone' => '', 'note' => ''],
            'errors' => $errors,
            'formToken' => $this->spamGuard->formToken($ts),
            'config' => $config->toArray(),
            'step' => 3,
        ]);
        return $this->htmlResponse();
    }

    public function createAction(
        int $variant = 0,
        int $start = 0,
        int $resource = 0,
        string $name = '',
        string $email = '',
        string $phone = '',
        string $note = '',
        string $privacy = '',
        string $website = '',
        string $ts = '',
    ): ResponseInterface {
        // Honeypot: Bots füllen das versteckte Feld aus
        if ($website !== '') {
            return $this->redirect('done');
        }
        $config = $this->config();
        $record = $this->store->variant($variant);
        if ($record === null || !$this->bookable($record)) {
            return $this->redirect('list');
        }
        $values = [
            'name' => trim(mb_substr($name, 0, 255)),
            'email' => trim(mb_substr($email, 0, 255)),
            'phone' => trim(mb_substr($phone, 0, 64)),
            'note' => trim(mb_substr($note, 0, 2000)),
        ];
        $errors = [];
        if ($values['name'] === '') {
            $errors['name'] = 'Bitte geben Sie Ihren Namen an.';
        }
        if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Bitte geben Sie eine gültige E-Mail-Adresse an.';
        }
        if ($config->phoneRequired() && !preg_match('/\d{5,}/', preg_replace('/\D/', '', $values['phone']))) {
            $errors['phone'] = 'Bitte geben Sie eine Telefonnummer an, unter der wir Sie erreichen.';
        }
        if ($privacy === '') {
            $errors['privacy'] = 'Bitte stimmen Sie der Verarbeitung Ihrer Angaben zu.';
        }
        if ($errors === []) {
            $errors = $this->spamGuard->check($this->request, $this->pid(), $ts, $values);
            if (($errors['_'] ?? '') === SpamGuard::SILENT) {
                return $this->redirect('done');
            }
        }
        if ($errors === []) {
            try {
                $booking = $this->bookings->create($config, $this->pid(), $this->pageId(), $record, $start, $resource, $values);
                return $this->redirect('done', null, null, ['token' => $booking['token']]);
            } catch (SlotTakenException) {
                $errors['slot'] = 'Diese Zeit ist leider gerade vergeben worden. Bitte wählen Sie eine andere.';
            }
        }
        return (new ForwardResponse('form'))->withArguments([
            'variant' => $variant, 'start' => $start, 'resource' => $resource, 'values' => $values, 'errors' => $errors, 'ts' => $ts,
        ]);
    }

    public function doneAction(string $token = ''): ResponseInterface
    {
        $config = $this->config();
        $booking = $this->store->bookingBy('token', $token);
        $this->view->assignMultiple([
            'booking' => $booking ? $this->display($config, $booking) : null,
            'instant' => $booking && (int)$booking['status'] === Status::CONFIRMED,
            'config' => $config->toArray(),
            'step' => 4,
        ]);
        return $this->htmlResponse();
    }

    public function cancelAction(string $token = '', string $confirm = ''): ResponseInterface
    {
        $config = $this->config();
        $booking = $this->store->bookingBy('token', $token);
        $done = false;
        if ($booking && $confirm !== '' && $this->request->getMethod() === 'POST' && $this->bookings->canCancel($config, $booking)) {
            $booking = $this->bookings->changeStatus($config, $booking, Status::CANCELLED);
            $done = true;
        }
        $this->view->assignMultiple([
            'booking' => $booking ? $this->display($config, $booking) : null,
            'token' => $token,
            'canCancel' => $booking && $this->bookings->canCancel($config, $booking),
            'done' => $done,
            'config' => $config->toArray(),
        ]);
        return $this->htmlResponse();
    }

    public function manageAction(string $token = '', string $do = ''): ResponseInterface
    {
        $config = $this->config();
        $booking = $this->store->bookingBy('admin_token', $token);
        $message = '';
        if ($booking && $this->request->getMethod() === 'POST' && in_array((int)$booking['status'], Status::ACTIVE, true)) {
            $new = match ($do) {
                'confirm' => Status::CONFIRMED,
                'decline' => Status::DECLINED,
                default => null,
            };
            if ($new !== null && $new !== (int)$booking['status']) {
                $booking = $this->bookings->changeStatus($config, $booking, $new);
                $message = $new === Status::CONFIRMED
                    ? 'Der Termin ist bestätigt. Der Kunde hat eine E-Mail bekommen.'
                    : 'Der Termin ist abgesagt. Der Kunde hat eine E-Mail bekommen.';
            }
        }
        $this->view->assignMultiple([
            'booking' => $booking ? $this->display($config, $booking) : null,
            'token' => $token,
            'open' => $booking && in_array((int)$booking['status'], Status::ACTIVE, true) && (int)$booking['end'] > time(),
            'message' => $message,
            'config' => $config->toArray(),
        ]);
        return $this->htmlResponse();
    }

    private function display(Config $config, array $booking): array
    {
        $resource = $this->store->row('tx_slotwise_resource', (int)$booking['resource']);
        return Format::booking($booking, $config->timezone(), (string)($resource['title'] ?? ''));
    }

    private function config(): Config
    {
        return Config::fromSite($this->request->getAttribute('site'));
    }

    /** Ordner mit Leistungen, Ressourcen und Buchungen */
    private function pid(): int
    {
        return $this->config()->storagePid() ?: $this->pageId();
    }

    /** Leistung gehört zu diesem Ordner und ist nicht deaktiviert (auch bei Direktlinks auf eine Variante) */
    private function bookable(array $record): bool
    {
        return (int)$record['serviceRecord']['pid'] === $this->pid()
            && (int)($record['serviceRecord']['hidden'] ?? 0) === 0;
    }

    private function pageId(): int
    {
        return (int)$this->request->getAttribute('frontend.page.information')->getId();
    }

    private function parseDate(string $value, \DateTimeZone $tz): ?\DateTimeImmutable
    {
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, $tz);
        return $d && $d->format('Y-m-d') === $value ? $d : null;
    }

    /** Betrag aus einem Preistext wie „53 €“ oder „53,50 €“, sonst null */
    private static function amount(string $price): ?float
    {
        return preg_match('/(\d+(?:[.,]\d{1,2})?)/', $price, $m) ? (float)str_replace(',', '.', $m[1]) : null;
    }

    private static function euro(float $amount): string
    {
        return (floor($amount) == $amount ? (string)(int)$amount : number_format($amount, 2, ',', '')) . ' €';
    }
}
