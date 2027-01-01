..  include:: /Includes.rst.txt

..  _introduction:

============
Introduction
============

..  _what-it-does:

What does it do?
================

Slotwise lets customers book appointments directly on your TYPO3 website,
for example for a massage studio, a hairdresser, physiotherapy or
consulting. It is self-contained: all data stays in your TYPO3 database,
no external booking service is involved.

Customers go through four steps:

#.  Choose a service, then its duration (with price).
#.  Choose a day in the week bar and a free start time.
#.  Enter name, e-mail, phone and an optional message, and agree to the
    privacy policy.
#.  See a confirmation page and receive an e-mail with a calendar file
    (:file:`.ics`) and a link to view or cancel the appointment.

The step indicator at the top is clickable, so customers can go back and
change the service or the time until they submit the form.

..  _features:

Features
========

*   **Services** with any number of durations and prices, an optional
    buffer time afterwards and the resources that can provide them.
*   **Resources** (staff members, rooms, tables …) with weekly working
    hours, several time ranges per day for breaks.
*   **Closing days and absences** for the whole business or a single
    resource.
*   **Two booking modes:** *request* (the business confirms by a link in
    the e-mail) or *instant booking*.
*   **E-mails** to customers and to the business, HTML and plain text,
    light and dark mode. The customer texts can be edited in the backend
    and contain placeholders.
*   **Backend module "Appointments"** with a day and week calendar, one
    column per resource, open requests, and simple forms for services,
    team, closing days, e-mail texts and short-term settings.
*   **Spam protection** without captcha or cookies: honeypot, signed
    timestamp, content checks and the TYPO3 rate limiter.
*   **Double-booking protection:** availability is checked again inside a
    database lock when a booking is saved.
*   **Translatable:** all labels are in XLIFF files; English and German
    are included.
*   **Themeable** with CSS custom properties, templates can be overridden.

..  _requirements:

Requirements
============

*   TYPO3 14.3 or later
*   PHP 8.2 or later
*   MySQL or MariaDB recommended; other databases work with a
    double-booking lock for one web server (see :ref:`known-problems`)
