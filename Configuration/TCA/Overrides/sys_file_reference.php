<?php

declare(strict_types=1);

/*
 * This file is part of the Connetation TYPO3 Web Toolkit - T3WTK.
 *
 * Copyright (c) Connetation Web Engineering GmbH
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

defined('TYPO3') or die();

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

// EU AI Act Art. 50 — per-usage override of sys_file_metadata.tx_conn_t3wtk_base_ai_content.
// '' = inherit from the file's metadata, 'none' = explicitly not labelled here.
$ll = 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:';

ExtensionManagementUtility::addTCAcolumns('sys_file_reference', [
    'tx_conn_t3wtk_base_ai_content' => [
        'label' => $ll . 'ai_content',
        'l10n_mode' => 'exclude',
        'description' => $ll . 'ai_content.reference.description',
        'config' => [
            'type' => 'select',
            'renderType' => 'selectSingle',
            'default' => '',
            'items' => [
                ['label' => $ll . 'ai_content.inherit', 'value' => ''],
                ['label' => $ll . 'ai_content.none', 'value' => 'none'],
                ['label' => $ll . 'ai_content.generated', 'value' => 'generated'],
                ['label' => $ll . 'ai_content.modified', 'value' => 'modified'],
            ],
        ],
    ],
]);

foreach (['imageoverlayPalette', 'videoOverlayPalette', 'audioOverlayPalette'] as $palette) {
    ExtensionManagementUtility::addFieldsToPalette(
        'sys_file_reference',
        $palette,
        '--linebreak--,tx_conn_t3wtk_base_ai_content'
    );
}
