<?php

use AndreLindner\Slotwise\Domain\MailTexts;

$items = [];
foreach (MailTexts::KINDS as $value => $label) {
    $items[] = ['label' => $label, 'value' => $value];
}

return [
    'ctrl' => [
        'title' => 'E-Mail-Text',
        'label' => 'kind',
        'label_alt' => 'subject',
        'label_alt_force' => true,
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'delete' => 'deleted',
        'iconfile' => 'EXT:slotwise/Resources/Public/Icons/Extension.svg',
        'searchFields' => 'subject',
    ],
    'columns' => [
        'kind' => [
            'label' => 'E-Mail',
            'config' => ['type' => 'select', 'renderType' => 'selectSingle', 'items' => $items, 'readOnly' => true],
        ],
        'subject' => [
            'label' => 'Betreff',
            'description' => 'Platzhalter: {name}, {behandlung}, {datum}, {uhrzeit}, {firma}',
            'config' => ['type' => 'input', 'size' => 60, 'max' => 255, 'required' => true],
        ],
        'intro' => [
            'label' => 'Text vor den Termindaten',
            'description' => 'Anrede und Einleitung. Platzhalter: {name}, {behandlung}, {datum}, {uhrzeit}, {firma}. Danach folgen automatisch Behandlung, Datum, Uhrzeit und Ort.',
            'config' => ['type' => 'text', 'enableRichtext' => true, 'richtextConfiguration' => 'slotwise_mail', 'rows' => 6],
        ],
        'outro' => [
            'label' => 'Text am Schluss',
            'description' => 'Gruß und Unterschrift. Davor stehen automatisch der Link zum Absagen und die Telefonnummer, danach Impressum und Datenschutz.',
            'config' => ['type' => 'text', 'enableRichtext' => true, 'richtextConfiguration' => 'slotwise_mail', 'rows' => 4],
        ],
    ],
    'types' => [
        '0' => ['showitem' => 'kind, subject, intro, outro'],
    ],
];
