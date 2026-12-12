..  include:: /Includes.rst.txt

..  _known-problems:

==========================
Known problems and limits
==========================

*   **Database:** the protection against double bookings uses
    ``GET_LOCK()`` and therefore only works with MySQL and MariaDB. On
    other databases bookings still work, but two simultaneous bookings of
    the same slot are not prevented.
*   **Multilingual content:** labels are translated, but services and
    resources are stored in one language only. E-mails are always sent
    in the default language of the site.
*   **Currency:** prices are display texts. Numbers entered in the
    backend module get a euro sign; the "from" price in the service list
    is shown in euro.
*   **Not included (yet):** reminder e-mails, SMS, online payment,
    drag and drop in the calendar, rescheduling by the customer (cancel
    and book again instead).

Please report problems and ideas at
https://github.com/andrelindner/slotwise/issues.
