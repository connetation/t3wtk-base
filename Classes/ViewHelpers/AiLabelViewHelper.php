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
 * Renders the children unchanged when the file is not marked or the label is
 * disabled in the site settings (AI labelling).
 */
final class AiLabelViewHelper extends AbstractViewHelper
{
    protected $escapeOutput = false;
    protected $escapeChildren = false;

    private const DEFAULT_ICON = '<svg class="conn-ai__icon" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false">'
        . '<path fill="currentColor" d="M10 2.5l1.9 5.6 5.6 1.9-5.6 1.9L10 17.5l-1.9-5.6L2.5 10l5.6-1.9zM18 14l1 2.9 2.9 1.1-2.9 1-1 3-1.1-3-2.9-1 2.9-1.1z"/>'
        . '</svg>';

    public function __construct(
        private readonly AiContentService $aiContentService,
    ) {}

    public function initializeArguments(): void
    {
        $this->registerArgument('file', 'mixed', 'FAL File / FileReference (core or Extbase)', true);
        $this->registerArgument('position', 'string', 'Override site setting: top-left | top-right | bottom-left | bottom-right', false, '');
        $this->registerArgument('class', 'string', 'Additional CSS classes for the wrapper', false, '');
    }

    public function render(): string
    {
        $children = (string)$this->renderChildren();
        $label = $this->aiContentService->getLabel($this->arguments['file'], $this->getRequest());
        if ($label === null) {
            return $children;
        }

        $badge = $this->renderBadge($label);
        if (trim($children) === '') {
            return $badge;
        }

        $class = trim('conn-ai ' . (string)$this->arguments['class']);
        return '<span class="' . htmlspecialchars($class) . '" data-ai-content="' . htmlspecialchars($label['type']) . '">'
            . $children . $badge . '</span>';
    }

    /**
     * @param array{type: string, text: string, display: string, position: string, icon: string, appendToAlt: bool} $label
     */
    private function renderBadge(array $label): string
    {
        $position = (string)$this->arguments['position'] !== '' ? (string)$this->arguments['position'] : $label['position'];
        if (!in_array($position, ['top-left', 'top-right', 'bottom-left', 'bottom-right'], true)) {
            $position = 'bottom-right';
        }
        $display = in_array($label['display'], ['icon', 'text', 'iconText'], true) ? $label['display'] : 'iconText';
        $text = htmlspecialchars($label['text']);

        $icon = '';
        if ($display !== 'text') {
            $icon = $label['icon'] !== ''
                ? '<img class="conn-ai__icon" src="' . htmlspecialchars($label['icon']) . '" alt="" aria-hidden="true" width="16" height="16" />'
                : self::DEFAULT_ICON;
        }
        $textClass = $display === 'icon' ? 'conn-ai__text visually-hidden' : 'conn-ai__text';

        // When the label is already part of the alt text, hide the badge from
        // assistive technology so it is not announced twice.
        $aria = $label['appendToAlt'] ? ' aria-hidden="true"' : '';

        return '<span class="conn-ai__badge conn-ai__badge--' . $position . ' conn-ai__badge--' . $display . '"'
            . ' data-ai-content="' . htmlspecialchars($label['type']) . '" title="' . $text . '"' . $aria . '>'
            . $icon . '<span class="' . $textClass . '">' . $text . '</span></span>';
    }

    private function getRequest(): ?ServerRequestInterface
    {
        if ($this->renderingContext->hasAttribute(ServerRequestInterface::class)) {
            return $this->renderingContext->getAttribute(ServerRequestInterface::class);
        }
        return ($GLOBALS['TYPO3_REQUEST'] ?? null) instanceof ServerRequestInterface ? $GLOBALS['TYPO3_REQUEST'] : null;
    }
}
