..  include:: /Includes.rst.txt

..  _installation:

============
Installation
============

..  _installation-composer:

Install the extension
=====================

Install Slotwise with Composer:

..  code-block:: bash

    composer require andrelindner/slotwise

Then set up the extension, which creates the database tables:

..  code-block:: bash

    vendor/bin/typo3 extension:setup -e slotwise

..  _installation-site-set:

Add the site set
================

Slotwise ships the site set :yaml:`andrelindner/slotwise` ("Online
booking"). Add it as a dependency of your site, either in the backend
under :guilabel:`Site Management > Sites > Edit site > Sets` or in the
site configuration:

..  code-block:: yaml
    :caption: config/sites/<your-site>/config.yaml

    dependencies:
      - andrelindner/slotwise

If you use a site package with its own set, you can add the dependency
there instead.

..  _installation-records:

Create the records
==================

#.  Create a folder in the page tree, for example "Online booking".
#.  Open the backend module :guilabel:`Appointments` and enter the
    folder in the site settings first (see :ref:`configuration`), then
    add in the module:

    *   your staff members or rooms with their working hours
        (:guilabel:`Team & rooms`),
    *   your services with durations and prices (:guilabel:`Services`),
    *   closing days if needed (:guilabel:`Holidays & closures`).

#.  Create a page for the booking and add the content element
    :guilabel:`Online booking` from the :guilabel:`Plugins` group.

..  _installation-timezone:

Time zone
=========

Set :php:`$GLOBALS['TYPO3_CONF_VARS']['SYS']['phpTimeZone']` to the time
zone of your business. Otherwise the backend may show times in UTC.
Slotwise itself uses the setting :confval:`slotwise-timezone`.

..  _installation-mail:

Sending e-mails
===============

Slotwise sends e-mails with the TYPO3 mailer. Configure
:php:`$GLOBALS['TYPO3_CONF_VARS']['MAIL']` (SMTP is recommended) and set
a sender address of your own domain in :confval:`slotwise-senderemail`.
Without a sender address no e-mails are sent and a warning is logged.
