..  include:: /Includes.rst.txt

..  _developer:

==============
For developers
==============

..  _developer-overview:

Overview
========

..  list-table::
    :widths: 30 70

    *   -   Composer package
        -   ``andrelindner/slotwise``
    *   -   Extension key
        -   ``slotwise``
    *   -   PHP namespace
        -   ``AndreLindner\Slotwise``
    *   -   Site set
        -   ``andrelindner/slotwise`` (settings ``slotwise.*``)
    *   -   Plugin (CType)
        -   ``slotwise_booking``, plugin namespace ``tx_slotwise_booking``
    *   -   Backend module
        -   ``slotwise`` with the sub-routes ``slotwise.services``,
            ``slotwise.team``, ``slotwise.absences``, ``slotwise.mails``
            and ``slotwise.settings``
    *   -   Tables
        -   ``tx_slotwise_booking``, ``tx_slotwise_service``,
            ``tx_slotwise_variant``, ``tx_slotwise_resource``,
            ``tx_slotwise_hours``, ``tx_slotwise_closure``,
            ``tx_slotwise_mailtext``
    *   -   Console command
        -   ``slotwise:cleanup``

..  _developer-theming:

Theming
=======

The plugin includes :file:`EXT:slotwise/Resources/Public/Css/slotwise.css`.
Adapt the look with CSS custom properties:

..  code-block:: css

    html .tx-slotwise {
        --slotwise-accent: #7d2a5c;
        --slotwise-accent-ink: #fff;
        --slotwise-active: #2e0a2b;
        --slotwise-active-ink: #fff;
        --slotwise-border: #e4d9c6;
        --slotwise-radius: 0;
        --slotwise-head-font: Georgia, serif;
    }

Available properties: ``--slotwise-accent``, ``--slotwise-accent-ink``,
``--slotwise-active``, ``--slotwise-active-ink``, ``--slotwise-border``,
``--slotwise-error``, ``--slotwise-ok``, ``--slotwise-ink``,
``--slotwise-muted``, ``--slotwise-surface``,
``--slotwise-surface-alt``, ``--slotwise-radius`` and
``--slotwise-head-font``.

The file is loaded after the page CSS, so use a selector with a higher
specificity such as :css:`html .tx-slotwise` for your overrides.

The colours of the HTML e-mails are not CSS-based but site settings, see
:ref:`configuration-mail-colours`.

..  _developer-templates:

Overriding templates
====================

The frontend templates use Extbase. Add your own paths with TypoScript:

..  code-block:: typoscript

    plugin.tx_slotwise.view {
        templateRootPaths.10 = EXT:my_sitepackage/Resources/Private/Slotwise/Templates/
        partialRootPaths.10 = EXT:my_sitepackage/Resources/Private/Slotwise/Partials/
        layoutRootPaths.10 = EXT:my_sitepackage/Resources/Private/Slotwise/Layouts/
    }

The e-mail templates are in
:file:`EXT:slotwise/Resources/Private/Email/` (layout ``SlotwiseEmail``,
templates ``Customer`` and ``Business``, each as HTML and plain text).

..  _developer-translations:

Translations
============

All labels are XLIFF files:

..  list-table::
    :widths: 45 55

    *   -   :file:`Resources/Private/Language/locallang.xlf`
        -   Frontend, e-mails and backend module
    *   -   :file:`Resources/Private/Language/locallang_db.xlf`
        -   Table and field labels (TCA), plugin
    *   -   :file:`Resources/Private/Language/locallang_mod.xlf`
        -   Module title and description
    *   -   :file:`Configuration/Sets/Slotwise/labels.xlf`
        -   Site settings

English is the source language, German is included (``de.*.xlf``).
Further languages can be added as ``<language>.*.xlf`` files or via
:ref:`custom translations <t3coreapi:xliff-translating-custom>`.

Which language is used:

*   Frontend: the language of the current site language.
*   Backend: the language of the backend user.
*   E-mails to customers and to the business: always the **default
    language of the site**, independent of who triggered the e-mail.

Date and time formats are labels too (``format.longDate``,
``format.numericDate``, ``format.time``, ``format.minutes``), so a
translation can adapt them, for example ``%s Uhr`` in German.

..  _developer-mail-texts:

Default e-mail texts
====================

Without a record in ``tx_slotwise_mailtext`` the default texts from the
labels ``mail.default.<kind>.subject``, ``mail.default.<kind>.intro`` and
``mail.default.outro`` are used. ``<kind>`` is one of ``requested``,
``confirmed``, ``declined``, ``moved`` or ``cancelled``. Override them
with custom translations to change the defaults for all sites.

..  _developer-double-booking:

Double bookings
===============

Free slots are calculated from the weekly working hours of the
resources, minus closing days, existing requested or confirmed bookings
(including buffer times), the lead time and the booking horizon. A slot
is free as long as at least one suitable resource is free; the first free
one is assigned.

When a booking is saved, availability is checked again inside the named
lock ``tx_slotwise_booking`` (``GET_LOCK()`` on MySQL and MariaDB, the
TYPO3 locking API on other databases), so two customers cannot get the
same slot at the same time. If the lock cannot be acquired within ten
seconds, the booking is not saved.

..  _developer-overrides:

Short-term overrides
====================

Values listed in :php:`\AndreLindner\Slotwise\Domain\Config::OVERRIDABLE`
(currently ``cancelHours``) can be changed in the backend module. They
are stored in the registry (namespace ``tx_slotwise``, key
``override:<site identifier>``) and applied on top of the site settings
by :php:`Config::fromSite()`.
