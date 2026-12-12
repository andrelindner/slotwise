<?php

use AndreLindner\Slotwise\Domain\MailTexts;

$items = [];
foreach (MailTexts::KINDS as $value => $label) {
    $items[] = ['label' => $label, 'value' => $value];
}

return [
    'ctrl' => [
        'title' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_mailtext',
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
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_mailtext.kind',
            'config' => ['type' => 'select', 'renderType' => 'selectSingle', 'items' => $items, 'readOnly' => true],
        ],
        'subject' => [
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_mailtext.subject',
            'description' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_mailtext.subject.description',
            'config' => ['type' => 'input', 'size' => 60, 'max' => 255, 'required' => true],
        ],
        'intro' => [
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_mailtext.intro',
            'description' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_mailtext.intro.description',
            'config' => ['type' => 'text', 'enableRichtext' => true, 'richtextConfiguration' => 'slotwise_mail', 'rows' => 6],
        ],
        'outro' => [
            'label' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_mailtext.outro',
            'description' => 'LLL:EXT:slotwise/Resources/Private/Language/locallang_db.xlf:tx_slotwise_mailtext.outro.description',
            'config' => ['type' => 'text', 'enableRichtext' => true, 'richtextConfiguration' => 'slotwise_mail', 'rows' => 4],
        ],
    ],
    'types' => [
        '0' => ['showitem' => 'kind, subject, intro, outro'],
    ],
];
