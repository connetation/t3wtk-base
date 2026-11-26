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
use Connetation\T3wtkBase\Utility\RadiusOptions;

// Content element registrations live in EXT:conn_t3wtk_elements (optional package, required per project).
// Add conn_t3wtk_base CE overrides here if needed.

// ─── Section background – global field for ALL content element types ─────
ExtensionManagementUtility::addTCAcolumns('tt_content', [
    'tx_conn_t3wtk_base_content_width' => [
        'label'       => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:content_width',
        'displayCond' => 'FIELD:frame_class:=:none',
        'config'      => [
            'type'       => 'select',
            'renderType' => 'selectSingle',
            'default'    => '',
            'items'      => [
                ['label' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:content_width.default',   'value' => ''],
                ['label' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:content_width.full',      'value' => 'full'],
                ['label' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:content_width.fullbleed', 'value' => 'fullbleed'],
            ],
        ],
    ],
    'tx_conn_t3wtk_base_bg_type' => [
        'label'  => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:bg_type',
        'config' => [
            'type'       => 'select',
            'renderType' => 'selectSingle',
            // Forces a full record reload on change, same as FlexForm's
            // <onChange>reload</onChange> — needed so the color/image field
            // group swapped in by displayCond re-renders cleanly instead of
            // just toggling visibility in place.
            'onChange'   => 'reload',
            'default'    => '',
            'items'      => [
                ['label' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:bg_type.none',  'value' => ''],
                ['label' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:bg_type.color', 'value' => 'color'],
                ['label' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:bg_type.image', 'value' => 'image'],
            ],
        ],
    ],
    'tx_conn_t3wtk_base_bg_color' => [
        'label'       => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:bg_color',
        'displayCond' => 'FIELD:tx_conn_t3wtk_base_bg_type:=:color',
        'config'      => [
            'type'    => 'color',
            'opacity' => true,
            'default' => '',
        ],
    ],
    'tx_conn_t3wtk_base_bg_text_color' => [
        'label'       => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:bg_text_color',
        'displayCond' => [
            'OR' => [
                'FIELD:tx_conn_t3wtk_base_bg_type:=:color',
                'FIELD:tx_conn_t3wtk_base_bg_type:=:image',
            ],
        ],
        'config'      => [
            'type'    => 'color',
            'opacity' => true,
            'default' => '',
        ],
    ],
    'tx_conn_t3wtk_base_bg_image' => [
        'label'       => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:bg_image',
        'displayCond' => 'FIELD:tx_conn_t3wtk_base_bg_type:=:image',
        'config'      => [
            'type'     => 'file',
            'allowed'  => 'jpg,jpeg,png,gif,webp',
            'maxitems' => 1,
        ],
    ],
    // Adds overlay between image and content color+opacity for adjustable level.
    'tx_conn_t3wtk_base_bg_overlay_color' => [
        'label'       => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:bg_overlay_color',
        'description' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:bg_overlay_color.description',
        'displayCond' => 'FIELD:tx_conn_t3wtk_base_bg_type:=:image',
        'config'      => [
            'type'    => 'color',
            'opacity' => true,
            'default' => '',
        ],
    ],
    'tx_conn_t3wtk_base_bg_mode' => [
        'label'       => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:bg_mode',
        'displayCond' => 'FIELD:tx_conn_t3wtk_base_bg_type:=:image',
        'config'      => [
            'type'       => 'select',
            'renderType' => 'selectSingle',
            'default'    => 'cover',
            'items'      => [
                ['label' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:bg_mode.cover',    'value' => 'cover'],
                ['label' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:bg_mode.contain',  'value' => 'contain'],
                ['label' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:bg_mode.parallax', 'value' => 'parallax'],
            ],
        ],
    ],
]);

// The 'frames' palette showitem (grouped rows, incl. this content_width field
// and any optional conn_t3wtk_elements field like tx_conn_t3wtk_elements_text_animation)
// is assembled from scratch in EventListener\ReorderFramesPalette, which runs
// on AfterTcaCompilationEvent — after every extension (including optional
// ones) has already inserted its own fields via addFieldsToPalette. Doing the
// grouping there, instead of here, avoids depending on extension load order:
// whichever extension's addFieldsToPalette('after:frame_class', ...) call
// runs last would otherwise land closest to frame_class, silently breaking
// the row grouping.

// ─── Space Before/After — extend core's to match --conn-space-* ──
// _content-frames.scss 
foreach (['space_before_class', 'space_after_class'] as $spaceField) {
    ExtensionManagementUtility::addTcaSelectItem(
        'tt_content',
        $spaceField,
        ['label' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:space_class.extra_extra_small', 'value' => 'extra-extra-small'],
        'extra-small',
        'before'
    );
    ExtensionManagementUtility::addTcaSelectItem(
        'tt_content',
        $spaceField,
        ['label' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:space_class.extra_extra_large', 'value' => 'extra-extra-large'],
        'extra-large',
        'after'
    );
    ExtensionManagementUtility::addTcaSelectItem(
        'tt_content',
        $spaceField,
        ['label' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:space_class.none', 'value' => 'none'],
        'extra-extra-small',
        'before'
    );
}

// New content elements default to no space-after (core defaults to '' —
// the framework's own default spacing).
$GLOBALS['TCA']['tt_content']['columns']['space_after_class']['config']['default'] = 'none';

// ─── Background internal padding — default extra large ────────────────────
// A background (color or image) used to always force a fixed padding-block
// inside .conn-bg, regardless of the editor's Space Before/After choice
// (which only spaces this element from its neighbours, not its own content
// from the background fill). Replaced with these two explicit fields so
// editors can adjust the breathing room per element, using the
// same spacing scale as Space Before/After (reused here, same rows/labels,
// just without the '' "Default" option that has no matching CSS rule).
$paddingItems = array_values(array_filter(
    $GLOBALS['TCA']['tt_content']['columns']['space_before_class']['config']['items'],
    static fn (array $item): bool => $item['value'] !== ''
));

ExtensionManagementUtility::addTCAcolumns('tt_content', [
    'tx_conn_t3wtk_base_bg_padding_before' => [
        'label'       => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:bg_padding_before',
        'displayCond' => [
            'OR' => [
                'FIELD:tx_conn_t3wtk_base_bg_type:=:color',
                'FIELD:tx_conn_t3wtk_base_bg_type:=:image',
            ],
        ],
        'config' => [
            'type'       => 'select',
            'renderType' => 'selectSingle',
            'default'    => 'extra-large',
            'items'      => $paddingItems,
        ],
    ],
    'tx_conn_t3wtk_base_bg_padding_after' => [
        'label'       => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:bg_padding_after',
        'displayCond' => [
            'OR' => [
                'FIELD:tx_conn_t3wtk_base_bg_type:=:color',
                'FIELD:tx_conn_t3wtk_base_bg_type:=:image',
            ],
        ],
        'config' => [
            'type'       => 'select',
            'renderType' => 'selectSingle',
            'default'    => 'extra-large',
            'items'      => $paddingItems,
        ],
    ],
]);
unset($paddingItems);

// ─── Header/Subheader — relabel header_layout, add class overrides ────────
// Core's own labels are "Layout 1".."Layout 5", which don't tell editors
// which heading tag they're actually choosing — relabel to the real tag
// names. Values are unchanged (0=default, 1-5=h1-h5, 100=hidden), so this
// is purely a label override, not a data migration.
$GLOBALS['TCA']['tt_content']['columns']['header_layout']['config']['items'] = [
    ['label' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:header_layout.default', 'value' => '0'],
    ['label' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:header_layout.h1', 'value' => '1'],
    ['label' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:header_layout.h2', 'value' => '2'],
    ['label' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:header_layout.h3', 'value' => '3'],
    ['label' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:header_layout.h4', 'value' => '4'],
    ['label' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:header_layout.h5', 'value' => '5'],
    ['label' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:header_layout.hidden', 'value' => '100'],
];

// header_class/subheader_class let an editor pick the heading TAG (via
// header_layout, for correct document outline/SEO) independently of its
// visual SIZE (a Bootstrap .h1-.h5 utility class) — e.g. an <h3> styled
// like an .h2. Rendered in HeaderSwitch.html.
$headerClassItems = [
    ['label' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:header_class.none', 'value' => ''],
    ['label' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:header_class.h1', 'value' => 'h1'],
    ['label' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:header_class.h2', 'value' => 'h2'],
    ['label' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:header_class.h3', 'value' => 'h3'],
    ['label' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:header_class.h4', 'value' => 'h4'],
    ['label' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:header_class.h5', 'value' => 'h5'],
    // Bootstrap's own visually-hidden utility: keeps the tag/text in the DOM
    // (document outline, SEO, screen readers) but hides it visually — distinct
    // from header_layout's "Hidden" (100), which skips rendering it entirely.
    ['label' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:header_class.hidden', 'value' => 'visually-hidden'],
];

// Subheader previously had no layout choice at all — HeaderSwitch.html always
// rendered it as a plain <p>, unlike header (switchable h1-h6). That was the
// one inconsistency in the reference header/subheader implementation itself:
// every OTHER header/subheader pair in the project (Card Group, Pricing,
// Slider, ...) must always render a real heading tag, so this one should too.
// Reuses header_layout's item set/labels (Default/H1-H5/Hidden) for parity.
ExtensionManagementUtility::addTCAcolumns('tt_content', [
    'tx_conn_t3wtk_base_subheader_layout' => [
        'label'  => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:subheader_layout',
        'config' => [
            'type'       => 'select',
            'renderType' => 'selectSingle',
            'default'    => '0',
            'items'      => $GLOBALS['TCA']['tt_content']['columns']['header_layout']['config']['items'],
        ],
    ],
    'tx_conn_t3wtk_base_header_class' => [
        'label'  => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:header_class',
        'config' => [
            'type'       => 'select',
            'renderType' => 'selectSingle',
            'default'    => '',
            'items'      => $headerClassItems,
        ],
    ],
    'tx_conn_t3wtk_base_subheader_class' => [
        'label'  => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:subheader_class',
        'config' => [
            'type'       => 'select',
            'renderType' => 'selectSingle',
            'default'    => '',
            'items'      => $headerClassItems,
        ],
    ],
]);

// Subheader as Eyebrow — lets the subheader text double as a small label
// rendered above the header instead of below it (see HeaderSwitch.html).
// Position/color only apply once eyebrow mode is on, hence the displayCond.
ExtensionManagementUtility::addTCAcolumns('tt_content', [
    'tx_conn_t3wtk_base_subheader_eyebrow' => [
        'label'  => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:subheader_eyebrow',
        'onChange' => 'reload',
        'config' => [
            'type'       => 'check',
            'renderType' => 'checkboxToggle',
            'items'      => [['label' => '', 'value' => 0]],
        ],
    ],
    'tx_conn_t3wtk_base_subheader_eyebrow_position' => [
        'label'       => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:subheader_eyebrow_position',
        'displayCond' => 'FIELD:tx_conn_t3wtk_base_subheader_eyebrow:=:1',
        'config'      => [
            'type'       => 'select',
            'renderType' => 'selectSingle',
            'default'    => 'auto',
            'items'      => [
                ['label' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:subheader_eyebrow_position.auto', 'value' => 'auto'],
                ['label' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:align.left', 'value' => 'left'],
                ['label' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:align.center', 'value' => 'center'],
                ['label' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:align.right', 'value' => 'right'],
            ],
        ],
    ],
    'tx_conn_t3wtk_base_subheader_eyebrow_color' => [
        'label'       => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:subheader_eyebrow_color',
        'displayCond' => 'FIELD:tx_conn_t3wtk_base_subheader_eyebrow:=:1',
        'config'      => [
            'type'    => 'color',
            'opacity' => true,
            'default' => '',
        ],
    ],
]);

// header_class fits both 'header' and 'headers' (every CE has a header);
// subheader_layout/subheader_class/eyebrow only make sense in 'headers' (the
// only palette with subheader).
// ─── Media radius — Text & Media / Text & Images / Images ─────────────────
// Corner radius of the gallery's images and videos; "Theme default" follows
// the site's Corner radius setting (theme.radius), like every element's own
// "Border radius" option. Lives in core's mediaAdjustments palette (image
// width/height/border), which only these image elements use.
ExtensionManagementUtility::addTCAcolumns('tt_content', [
    'tx_conn_t3wtk_base_media_radius' => [
        'exclude' => true,
        'label'   => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:media_radius',
        'description' => 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang_be.xlf:media_radius.description',
        'config'  => [
            'type'          => 'select',
            'renderType'    => 'selectSingle',
            'default'       => RadiusOptions::THEME_DEFAULT,
            'itemsProcFunc' => RadiusOptions::class . '->addItems',
            // Options come from itemsProcFunc only — without a length TYPO3 would create a longtext column.
            'dbFieldLength' => 20,
        ],
    ],
]);
ExtensionManagementUtility::addFieldsToPalette('tt_content', 'mediaAdjustments', 'tx_conn_t3wtk_base_media_radius', 'after:imageborder');

ExtensionManagementUtility::addFieldsToPalette('tt_content', 'header', 'tx_conn_t3wtk_base_header_class', 'after:header_layout');
ExtensionManagementUtility::addFieldsToPalette('tt_content', 'headers', 'tx_conn_t3wtk_base_header_class', 'after:header_layout');
ExtensionManagementUtility::addFieldsToPalette('tt_content', 'headers', 'tx_conn_t3wtk_base_subheader_layout, tx_conn_t3wtk_base_subheader_class', 'after:subheader');
ExtensionManagementUtility::addFieldsToPalette('tt_content', 'headers', '--linebreak--, tx_conn_t3wtk_base_subheader_eyebrow, --linebreak--, tx_conn_t3wtk_base_subheader_eyebrow_position, tx_conn_t3wtk_base_subheader_eyebrow_color', 'after:tx_conn_t3wtk_base_subheader_class');
