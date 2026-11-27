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

namespace Connetation\T3wtkBase\ViewHelpers;

use Connetation\T3wtkBase\Service\AiContentService;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * EU AI Act Art. 50 — renders the visible "AI-generated / AI-modified" label
 * for a file marked in sys_file_metadata / sys_file_reference.
 *
 * Wrapping mode (image inside): wraps the children in a positioned
 * <span class="conn-ai"> and overlays the badge.
 *
 *   <conn:aiLabel file="{file}"><f:image image="{file}" … /></conn:aiLabel>
 *
 * Badge-only mode (no children): renders only the badge; the surrounding
 * container must be positioned (e.g. hero / slider slides with background images).
 *
 *   <div class="slide position-relative">… {conn:aiLabel(file: slide.image)} …</div>
 *
 * Notice mode (audio, or wherever an overlay would cover controls): renders the
 * label as a block above the children instead of an overlay badge.
 *
 *   <conn:aiLabel file="{file}" mode="notice"><f:media file="{file}" … /></conn:aiLabel>
 *
 * Renders the children unchanged when the file is not marked or the label is
 * disabled in the site settings (AI labelling).
 */
final class AiLabelViewHelper extends AbstractViewHelper
{
    protected $escapeOutput = false;
    protected $escapeChildren = false;

    // Default icon: EU "AI" icon (European Commission, free to use without
    // attribution). Single source of truth — replace this file to change it.
    // It is inlined (not <img>) so fill="currentColor" follows the badge colour.
    public const DEFAULT_ICON_FILE = 'EXT:conn_t3wtk_base/Resources/Public/Icons/ai-label.svg';

    private static ?string $defaultIconMarkup = null;

    public function __construct(
        private readonly AiContentService $aiContentService,
    ) {}

    public function initializeArguments(): void
    {
        $this->registerArgument('file', 'mixed', 'FAL File / FileReference (core or Extbase)', true);
        $this->registerArgument('position', 'string', 'Override site setting: top-left | top-right | bottom-left | bottom-right', false, '');
        $this->registerArgument('class', 'string', 'Additional CSS classes for the wrapper', false, '');
        $this->registerArgument('labelledByAlt', 'bool', 'Whether the image alt text already carries the label (conn:aiAlt / ResponsiveImage). Default: true when wrapping children, false in badge-only mode (background images).', false, null);
        $this->registerArgument('mode', 'string', 'badge (overlay, default) | notice (block above the children, e.g. audio players)', false, 'badge');
    }

    public function render(): string
    {
        $children = (string)$this->renderChildren();
        $label = $this->aiContentService->getLabel($this->arguments['file'], $this->getRequest());
        if ($label === null) {
            return $children;
        }

        $badgeOnly = trim($children) === '';
        $labelledByAlt = $this->arguments['labelledByAlt'] ?? !$badgeOnly;
        $hidden = $label['appendToAlt'] && (bool)$labelledByAlt;

        if ($this->arguments['mode'] === 'notice') {
            $notice = $this->renderNotice($label, $hidden);
            if ($badgeOnly) {
                return $notice;
            }
            $class = trim('conn-ai conn-ai--notice ' . (string)$this->arguments['class']);
            return '<div class="' . htmlspecialchars($class) . '" data-ai-content="' . htmlspecialchars($label['type']) . '">'
                . $notice . $children . '</div>';
        }

        $badge = $this->renderBadge($label, $hidden);
        if ($badgeOnly) {
            return $badge;
        }

        $class = trim('conn-ai ' . (string)$this->arguments['class']);
        return '<span class="' . htmlspecialchars($class) . '" data-ai-content="' . htmlspecialchars($label['type']) . '">'
            . $children . $badge . '</span>';
    }

    /**
     * @param array{type: string, text: string, display: string, position: string, icon: string, appendToAlt: bool} $label
     */
    private function renderBadge(array $label, bool $hideFromAssistiveTech): string
    {
        $position = (string)$this->arguments['position'] !== '' ? (string)$this->arguments['position'] : $label['position'];
        if (!in_array($position, ['top-left', 'top-right', 'bottom-left', 'bottom-right'], true)) {
            $position = 'bottom-right';
        }
        $display = $this->display($label);
        $text = htmlspecialchars($label['text']);
        $icon = $display !== 'text' ? $this->icon($label) : '';
        $textClass = $display === 'icon' ? 'conn-ai__text visually-hidden' : 'conn-ai__text';

        // Hidden from assistive technology only when the alt text already
        // carries the label; badges on background images must stay announced.
        $aria = $hideFromAssistiveTech ? ' aria-hidden="true"' : '';

        return '<span class="conn-ai__badge conn-ai__badge--' . $position . ' conn-ai__badge--' . $display . '"'
            . ' data-ai-content="' . htmlspecialchars($label['type']) . '" title="' . $text . '"' . $aria . '>'
            . $icon . '<span class="' . $textClass . '">' . $text . '</span></span>';
    }

    /**
     * Block notice above a player. Always shows the text: an icon alone next to
     * player controls is too easy to miss, and audio has no image to put it on.
     *
     * @param array{type: string, text: string, display: string, position: string, icon: string, appendToAlt: bool} $label
     */
    private function renderNotice(array $label, bool $hideFromAssistiveTech): string
    {
        $icon = $this->display($label) !== 'text' ? $this->icon($label) : '';
        $aria = $hideFromAssistiveTech ? ' aria-hidden="true"' : '';

        return '<p class="conn-ai__notice" data-ai-content="' . htmlspecialchars($label['type']) . '"' . $aria . '>'
            . $icon . '<span class="conn-ai__text">' . htmlspecialchars($label['text']) . '</span></p>';
    }

    /**
     * @param array{display: string} $label
     */
    private function display(array $label): string
    {
        return in_array($label['display'], ['icon', 'text', 'iconText'], true) ? $label['display'] : 'iconText';
    }

    /**
     * @param array{icon: string} $label
     */
    private function icon(array $label): string
    {
        return $label['icon'] !== ''
            ? '<img class="conn-ai__icon" src="' . htmlspecialchars($label['icon']) . '" alt="" aria-hidden="true" width="16" height="16" />'
            : $this->defaultIcon();
    }

    /**
     * Reads DEFAULT_ICON_FILE once and adds the attributes the badge needs.
     * Custom icons (site setting ai.label.icon) stay <img>: inlining editor
     * supplied SVG would also inline any script it contains.
     */
    private function defaultIcon(): string
    {
        if (self::$defaultIconMarkup !== null) {
            return self::$defaultIconMarkup;
        }
        $path = GeneralUtility::getFileAbsFileName(self::DEFAULT_ICON_FILE);
        $svg = $path !== '' && is_file($path) ? (string)file_get_contents($path) : '';
        $svg = trim((string)preg_replace(['/<\?xml.*?\?>/s', '/<!--.*?-->/s'], '', $svg));
        if (!str_starts_with($svg, '<svg')) {
            return self::$defaultIconMarkup = '';
        }
        return self::$defaultIconMarkup = '<svg class="conn-ai__icon" width="16" height="16" aria-hidden="true" focusable="false"'
            . substr($svg, 4);
    }

    private function getRequest(): ?ServerRequestInterface
    {
        if ($this->renderingContext->hasAttribute(ServerRequestInterface::class)) {
            return $this->renderingContext->getAttribute(ServerRequestInterface::class);
        }
        return ($GLOBALS['TYPO3_REQUEST'] ?? null) instanceof ServerRequestInterface ? $GLOBALS['TYPO3_REQUEST'] : null;
    }
}
