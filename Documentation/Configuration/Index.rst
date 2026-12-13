..  include:: /Includes.rst.txt

..  _configuration:

=============
Configuration
=============

All settings are site settings. Edit them in the backend under
:guilabel:`Site Management > Settings > Online booking` or in
:file:`config/sites/<your-site>/settings.yaml`:

..  code-block:: yaml
    :caption: config/sites/<your-site>/settings.yaml

    slotwise:
      storagePid: 42
      mode: request
      notifyEmail: 'bookings@example.org'
      senderEmail: 'noreply@example.org'
      senderName: 'Example Spa'
      phone: '+49 731 123456'
      location: 'Example Spa, Main Street 1, 12345 Example Town'

The value of :confval:`slotwise-cancelhours` can additionally be changed
at short notice in the backend module (:guilabel:`Appointments >
Settings`) without touching the site configuration.

..  _configuration-process:

Process
=======

..  confval-menu::
    :name: slotwise-process
    :display: table
    :type:
    :default:

    ..  confval:: slotwise.storagePid
        :name: slotwise-storagepid
        :type: page
        :default: 0

        Folder with services, resources, closing days and bookings.
        Empty means the page the plugin is on.

    ..  confval:: slotwise.mode
        :name: slotwise-mode
        :type: string (``request`` or ``instant``)
        :default: request

        ``request``: the time is reserved at once, the business confirms
        or declines with a link from the e-mail and the customer is then
        informed automatically. ``instant``: the appointment is confirmed
        immediately.

    ..  confval:: slotwise.interval
        :name: slotwise-interval
        :type: int
        :default: 30

        Grid of the offered start times in minutes.

    ..  confval:: slotwise.leadTime
        :name: slotwise-leadtime
        :type: int
        :default: 120

        Earliest bookable appointment, in minutes from now.

    ..  confval:: slotwise.horizonDays
        :name: slotwise-horizondays
        :type: int
        :default: 60

        How many days in advance appointments can be booked.

    ..  confval:: slotwise.buffer
        :name: slotwise-buffer
        :type: int
        :default: 15

        Buffer time after each appointment in minutes, during which the
        resource cannot be booked. Can be set differently per service.

    ..  confval:: slotwise.cancelHours
        :name: slotwise-cancelhours
        :type: int
        :default: 24

        Customers can cancel online up to this many hours before the
        appointment, afterwards only by phone. ``0`` means until shortly
        before the start.

    ..  confval:: slotwise.chooseResource
        :name: slotwise-chooseresource
        :type: bool
        :default: false

        Lets customers choose the resource (for example the therapist).
        Otherwise the first free resource is assigned.

    ..  confval:: slotwise.resourceLabel
        :name: slotwise-resourcelabel
        :type: string
        :default: (empty)

        What a resource is called for customers and in the backend, for
        example "Therapist" or "Room". Empty means "Staff member" in the
        language of the site.

    ..  confval:: slotwise.phoneRequired
        :name: slotwise-phonerequired
        :type: bool
        :default: true

        Whether customers have to enter a phone number.

    ..  confval:: slotwise.bookingPage
        :name: slotwise-bookingpage
        :type: page
        :default: 0

        Target of the "View or cancel appointment" link in e-mails about
        appointments that were added in the backend. Empty means the
        first page of the site that contains the plugin.

    ..  confval:: slotwise.privacyPage
        :name: slotwise-privacypage
        :type: page
        :default: 0

        Privacy policy, linked in the booking form and in the e-mails.

    ..  confval:: slotwise.imprintPage
        :name: slotwise-imprintpage
        :type: page
        :default: 0

        Legal notice, linked at the bottom of the e-mails to customers.

    ..  confval:: slotwise.retentionDays
        :name: slotwise-retentiondays
        :type: int
        :default: 180

        Past bookings are deleted after this many days by the command
        :ref:`slotwise:cleanup <administration-cleanup>`.

    ..  confval:: slotwise.timezone
        :name: slotwise-timezone
        :type: string
        :default: Europe/Berlin

        Time zone of the business, used for all times and dates.

..  _configuration-mail:

E-mail
======

..  confval-menu::
    :name: slotwise-mail
    :display: table
    :type:
    :default:

    ..  confval:: slotwise.notifyEmail
        :name: slotwise-notifyemail
        :type: string
        :default: (empty)

        Addresses that are notified about new requests, bookings and
        cancellations. Separate several addresses with commas. A
        resource with its own e-mail address is notified additionally.

    ..  confval:: slotwise.senderEmail
        :name: slotwise-senderemail
        :type: string
        :default: (empty)

        Sender address of all e-mails. It must belong to your domain
        (SPF, DKIM), otherwise the e-mails end up in spam.

    ..  confval:: slotwise.senderName
        :name: slotwise-sendername
        :type: string
        :default: (empty)

        Sender name of all e-mails.

..  _configuration-mail-colours:

E-mail colours
==============

The HTML e-mails use neutral colours by default. Set your own colours
(hex, ``rgb()`` or ``rgba()``) to match your website. Keep enough
contrast between text and background.

..  code-block:: yaml
    :caption: config/sites/<identifier>/settings.yaml

    slotwise:
      mailHeaderColor: '#3a1a12'
      mailHeaderTextColor: '#e8c88a'
      mailButtonColor: '#dab876'
      mailButtonTextColor: '#3a1a12'

..  confval-menu::
    :name: slotwise-mail-colours
    :display: table
    :type:
    :default:

    ..  confval:: slotwise.mailBackgroundColor
        :name: slotwise-mailbackgroundcolor
        :type: color
        :default: ``#f2f2f0``

        Background around the e-mail.

    ..  confval:: slotwise.mailHeaderColor
        :name: slotwise-mailheadercolor
        :type: color
        :default: ``#2b2b2b``

        Background of the header bar with the website title.

    ..  confval:: slotwise.mailHeaderTextColor
        :name: slotwise-mailheadertextcolor
        :type: color
        :default: ``#ffffff``

        Text in the header bar. In dark mode of the mail client also used for links, so pick a colour that is readable on a dark background.

    ..  confval:: slotwise.mailButtonColor
        :name: slotwise-mailbuttoncolor
        :type: color
        :default: ``#2b2b2b``

        Background of the button in the e-mail to the business.

    ..  confval:: slotwise.mailButtonTextColor
        :name: slotwise-mailbuttontextcolor
        :type: color
        :default: ``#ffffff``

        Text on that button.

    ..  confval:: slotwise.mailLinkColor
        :name: slotwise-maillinkcolor
        :type: color
        :default: ``#1a56a8``

        Links in the e-mails, for example to view or cancel the appointment.

..  _configuration-contact:

Details for customers
=====================

..  confval-menu::
    :name: slotwise-contact
    :display: table
    :type:
    :default:

    ..  confval:: slotwise.phone
        :name: slotwise-phone
        :type: string
        :default: (empty)

        Phone number for questions, shown on the booking pages and in
        the e-mails.

    ..  confval:: slotwise.location
        :name: slotwise-location
        :type: string
        :default: (empty)

        Address of the business, used in the e-mails and as location of
        the calendar entry.
