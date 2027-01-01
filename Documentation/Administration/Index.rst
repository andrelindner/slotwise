..  include:: /Includes.rst.txt

..  _administration:

==============
Administration
==============

..  _administration-permissions:

Backend permissions
===================

For users who only manage appointments, create a backend user group
with:

*   **Modules:** :guilabel:`Appointments` (``slotwise``)
*   **Tables (listing and modify):** ``tx_slotwise_booking``,
    ``tx_slotwise_service``, ``tx_slotwise_variant``,
    ``tx_slotwise_resource``, ``tx_slotwise_hours``,
    ``tx_slotwise_closure``, ``tx_slotwise_mailtext``
*   **DB mount:** the booking folder
*   **Page permissions** of the booking folder (module
    :guilabel:`Permissions`): :guilabel:`Show page` and
    :guilabel:`Edit content` for the group

Each management tab is only shown if the user may modify its table in
the booking folder: :guilabel:`Services` and :guilabel:`Settings` need
``tx_slotwise_service``, :guilabel:`Team & rooms` needs
``tx_slotwise_resource``, :guilabel:`Holidays & closures` needs
``tx_slotwise_closure`` and :guilabel:`E-mails` needs
``tx_slotwise_mailtext``. Seeing the calendar needs read access to
``tx_slotwise_booking`` and :guilabel:`Show page` on the booking folder;
adding and changing appointments needs modify access and
:guilabel:`Edit content` as well. Admins may do everything.

Optionally set :typoscript:`setup.override.startModule = slotwise` in
the user TSconfig of the group, so these users start in the calendar.

..  _administration-cleanup:

Deleting past bookings
======================

Bookings contain personal data. Delete past bookings regularly, for
example with a daily scheduler task or cron job:

..  code-block:: bash

    # after slotwise.retentionDays (default 180 days)
    vendor/bin/typo3 slotwise:cleanup

    # or with an explicit number of days
    vendor/bin/typo3 slotwise:cleanup --days=90

..  _administration-spam:

Spam protection
===============

Every booking sends an e-mail to the address that was entered. To
prevent the form from being abused for sending e-mails to strangers,
Slotwise checks each submission, without captcha and without cookies:

*   a hidden honeypot field and a signed timestamp. Without a valid
    timestamp the submission is silently dropped; a form sent within 3
    seconds or older than 2 hours shows a hint;
*   no links or domains in name and message, no e-mail address in the
    name;
*   the TYPO3 rate limiter: per IP address 3 per hour and 8 per day, per
    e-mail address 3 per day, and 20 per hour in total;
*   at most 3 open future appointments per e-mail address.

Adjust the limits in :file:`config/system/additional.php`:

..  code-block:: php
    :caption: config/system/additional.php

    $GLOBALS['TYPO3_CONF_VARS']['SYS']['rateLimiter']['slotwise-booking-ip'] = [
        'limit' => 5,
        'interval' => '1 hour',
    ];

The identifiers are ``slotwise-booking-ip``, ``slotwise-booking-ip-day``,
``slotwise-booking-email`` and ``slotwise-booking-all``. Rejected
attempts are logged as warnings with a shortened IP address.
Appointments added in the backend are not limited.

..  _administration-privacy:

Privacy
=======

Customer data is only stored to arrange the appointment. The booking
form requires consent with a link to the privacy policy
(:confval:`slotwise-privacypage`). Slotwise sets no cookies and loads no
external resources.
