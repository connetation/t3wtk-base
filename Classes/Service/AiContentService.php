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

namespace Connetation\T3wtkBase\Service;

use Connetation\T3wtkBase\Utility\ResourcePathUtility;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\FileReference;
use TYPO3\CMS\Core\Resource\ProcessedFile;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Extbase\Domain\Model\FileReference as ExtbaseFileReference;

/**
 * EU AI Act Art. 50 — resolves whether a file is AI-generated / AI-modified
 * and builds the localized label for it.
 *
 * Resolution: sys_file_reference value (per usage) wins over
 * sys_file_metadata value (per file). Reference value 'none' disables the
 * label for that usage even if the file is marked.
 *
 * Label text is resolved in the language of the rendered page (SiteLanguage),
 * never the browser: custom site-setting texts may be plain text or an
 * LLL:EXT:… reference; empty falls back to this extension's locallang.xlf
 * (English when the page language has no translation).
 */
final class AiContentService
{
    public const FIELD = 'tx_conn_t3wtk_base_ai_content';
    public const TYPES = ['generated', 'modified'];

    private const LLL = 'LLL:EXT:conn_t3wtk_base/Resources/Private/Language/locallang.xlf:ai.label.';

    public function __construct(
        private readonly LanguageServiceFactory $languageServiceFactory,
    ) {}

    /**
     * @return 'generated'|'modified'|null
     */
    public function resolveType(mixed $file): ?string
    {
        if ($file instanceof ExtbaseFileReference) {
            $file = $file->getOriginalResource();
        }
        if ($file instanceof ProcessedFile) {
            $file = $file->getOriginalFile();
        }

        if ($file instanceof FileReference) {
            $value = (string)($file->getReferenceProperties()[self::FIELD] ?? '');
            if ($value !== '') {
                return in_array($value, self::TYPES, true) ? $value : null;
            }
            $file = $file->getOriginalFile();
        }

        if ($file instanceof File) {
            $metaData = $file->getMetaData();
            $value = isset($metaData[self::FIELD]) ? (string)$metaData[self::FIELD] : '';
            return in_array($value, self::TYPES, true) ? $value : null;
        }

        return null;
    }

    /**
     * Label configuration for a marked file, or null when nothing must be rendered.
     *
     * @return array{type: string, text: string, display: string, position: string, icon: string, appendToAlt: bool}|null
     */
    public function getLabel(mixed $file, ?ServerRequestInterface $request): ?array
    {
        $type = $this->resolveType($file);
        if ($type === null) {
            return null;
        }

        $site = $request?->getAttribute('site');
        $settings = $site instanceof Site ? $site->getSettings() : null;
        if ($settings !== null && !(bool)$settings->get('ai.label.enabled', true)) {
            return null;
        }

        $custom = (string)($settings?->get('ai.label.text' . ucfirst($type), '') ?? '');
        $icon = (string)($settings?->get('ai.label.icon', '') ?? '');

        return [
            'type' => $type,
            'text' => $this->translate($custom !== '' ? $custom : self::LLL . $type, $request),
            'display' => (string)($settings?->get('ai.label.display', 'iconText') ?? 'iconText'),
            'position' => (string)($settings?->get('ai.label.position', 'bottom-right') ?? 'bottom-right'),
            'icon' => $icon !== '' ? ResourcePathUtility::webPath($icon) : '',
            'appendToAlt' => (bool)($settings?->get('ai.label.appendToAlt', true) ?? true),
        ];
    }

    /**
     * Returns the alt text with the localized AI label appended, e.g. "Team photo (AI-generated)".
     */
    public function appendToAlt(string $alt, mixed $file, ?ServerRequestInterface $request): string
    {
        $label = $this->getLabel($file, $request);
        if ($label === null || !$label['appendToAlt']) {
            return $alt;
        }
        $alt = trim($alt);
        return $alt === '' ? $label['text'] : $alt . ' (' . $label['text'] . ')';
    }

    private function translate(string $textOrKey, ?ServerRequestInterface $request): string
    {
        if (!str_starts_with($textOrKey, 'LLL:')) {
            return $textOrKey;
        }
        $language = $request?->getAttribute('language');
        $languageService = $language instanceof SiteLanguage
            ? $this->languageServiceFactory->createFromSiteLanguage($language)
            : $this->languageServiceFactory->create('default');
        $translated = $languageService->sL($textOrKey);
        return $translated !== '' ? $translated : $textOrKey;
    }
}
