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

// EU AI Act Art. 50 — marks a file as AI-generated or AI-modified.
// Set once per file (Filelist → edit metadata); every usage (sys_file_reference)
// inherits it unless overridden there. Rendered by <conn:aiLabel> / AiContentService.
// Column is auto-created from TCA (TYPO3 ≥ 13), no ext_tables.sql entry needed.
$ll = 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:';

ExtensionManagementUtility::addTCAcolumns('sys_file_metadata', [
    'tx_conn_t3wtk_base_ai_content' => [
        'label' => $ll . 'ai_content',
        'l10n_mode' => 'exclude',
        'description' => $ll . 'ai_content.description',
        'config' => [
            'type' => 'select',
            'renderType' => 'selectSingle',
            'default' => '',
            'items' => [
                ['label' => $ll . 'ai_content.none', 'value' => ''],
                ['label' => $ll . 'ai_content.generated', 'value' => 'generated'],
                ['label' => $ll . 'ai_content.modified', 'value' => 'modified'],
            ],
        ],
    ],
]);

ExtensionManagementUtility::addToAllTCAtypes(
    'sys_file_metadata',
    'tx_conn_t3wtk_base_ai_content',
    '',
    'after:description'
);
