..  include:: /Includes.rst.txt

..  _known-problems:

==========================
Known problems and limits
==========================

*   **Several web servers:** the protection against double bookings
    uses ``GET_LOCK()`` on MySQL and MariaDB. On other databases it uses
    the TYPO3 locking API, which only covers one web server.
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
