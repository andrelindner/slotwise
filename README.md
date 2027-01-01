# Slotwise – online appointment booking for TYPO3

Customers book appointments directly on your TYPO3 website: they choose a
service and its duration, pick a free time and enter their details. Good
for massage studios, hairdressers, physiotherapy, consulting and similar
businesses. No external service, no cookies, no JavaScript in the frontend.

- Services with several durations and prices, optional buffer time
- Staff members or rooms with weekly working hours, closing days and absences
- Request mode (the business confirms by e-mail link) or instant booking
- E-mails to customers and the business with calendar file (`.ics`),
  editable texts with placeholders
- Backend module "Appointments" with day and week calendar
- Spam protection without captcha, double-booking protection
- Translatable (English and German included), themeable with CSS custom properties

## Requirements

TYPO3 14.3, PHP 8.2, MySQL or MariaDB recommended.

## Installation

```bash
composer require andrelindner/slotwise
vendor/bin/typo3 extension:setup -e slotwise
```

Add the site set `andrelindner/slotwise` to your site, create a folder with
resources and services (backend module *Appointments*), set the folder and
the e-mail addresses in the site settings (*Online booking*) and place the
content element *Online booking* on a page.

## Documentation

The full documentation is in [`Documentation/`](Documentation/Index.rst) and
will be published on docs.typo3.org.

## License

GPL-2.0-or-later. Issues and pull requests are welcome at
https://github.com/andrelindner/slotwise.
