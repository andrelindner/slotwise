..  include:: /Includes.rst.txt

..  _editors:

===========
For editors
===========

Everything about appointments is done in the backend module
:guilabel:`Appointments`. Which tabs a user sees depends on the tables
the user may modify (see :ref:`administration-permissions`).

..  _editors-calendar:

Calendar
========

The calendar shows a week or a single day, with one column per resource.
Open requests are listed above the calendar. On small screens the day
view is used.

*   **Add an appointment:** click on a free spot in the calendar, or use
    :guilabel:`New appointment`. Appointments added in the backend are
    confirmed at once. Optionally the customer receives a confirmation
    e-mail.
*   **Open an appointment:** click on it. You can confirm a request,
    decline it, mark it as cancelled by the customer, or change time,
    service and resource.
*   **Conflicts:** overlapping appointments (including buffer time) are
    always refused. Outside working hours or on closing days an
    appointment can only be saved with :guilabel:`Add anyway`.

Status colours: request (to be confirmed), confirmed, declined or
cancelled. Working hours and buffer times are shown in the background.

..  _editors-services:

Services
========

A service has a name, a short description shown during booking, one or
more durations with price, an optional buffer time and the resources
that can provide it. If all resources are ticked, resources added later
are included automatically. Untick :guilabel:`Bookable online` to hide a
service; existing appointments are kept.

Enter prices as numbers, for example ``53``; the currency sign is added.
The order of the services in the list is the order on the website.

..  _editors-team:

Team & rooms
============

A resource is anything that can take one appointment at a time: a staff
member, a room or a treatment table. Each resource has weekly working
hours with up to two time ranges per day, for example 10:00–14:00 and
15:00–20:00. Leave days off empty. An optional e-mail address receives a
copy of the notifications for this resource.

A resource with upcoming appointments cannot be deleted. Set it to "not
bookable" instead, or move its appointments first.

..  _editors-absences:

Holidays & closures
===================

Enter closing days for the whole business or absences of a single
resource, for one day or a period. No appointments are offered online
during that time. If appointments already exist in that period, a
warning is shown.

..  _editors-mails:

E-mails
=======

Subject, greeting and closing of each e-mail to customers can be edited
here; without changes the default texts are used. The appointment
details, the cancellation link, the phone number and the links to legal
notice and privacy policy are always added automatically.

Placeholders: ``{name}``, ``{service}``, ``{date}``, ``{time}`` and
``{company}`` (the website title). In a German backend they are shown as
``{name}``, ``{behandlung}``, ``{datum}``, ``{uhrzeit}`` and ``{firma}``;
both spellings work.

:guilabel:`Preview` shows the e-mail with sample data,
:guilabel:`Default` restores the default text.

..  _editors-settings:

Settings
========

Settings that may need to change at short notice, currently the
cancellation period, can be changed here. They apply immediately and
override the site settings until they are reset.

..  _editors-mails-overview:

Which e-mails are sent?
=======================

..  list-table::
    :header-rows: 1

    *   -   To
        -   When
    *   -   Customer
        -   Request received or booking confirmed (with :file:`.ics`),
            confirmed by the business (with :file:`.ics`), declined by
            the business, time or resource changed in the backend (with
            :file:`.ics`), cancelled by the customer
    *   -   Business
        -   New request (with a link to confirm or decline), new
            instant booking, cancellation by the customer
