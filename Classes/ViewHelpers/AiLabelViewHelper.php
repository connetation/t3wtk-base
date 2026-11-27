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

    // EU "AI" icon (European Commission, free to use without attribution);
    // letters are cut out so the icon follows the badge text colour.
    private const DEFAULT_ICON = '<svg class="conn-ai__icon" viewBox="89.28 100.72 365.49 365.49" width="16" height="16" aria-hidden="true" focusable="false">'
        . '<path fill="currentColor" fill-rule="evenodd" d="M272.03,100.72c100.92,0,182.74,81.82,182.74,182.75s-81.82,182.74-182.74,182.74-182.75-81.82-182.75-182.74,81.82-182.75,182.75-182.75 M170.79,353.74c-1.08,0-2.05-.43-2.92-1.31-.88-.87-1.31-1.84-1.31-2.92,0-.67.07-1.27.2-1.81l47.34-129.32c.4-1.48,1.24-2.79,2.52-3.93,1.27-1.14,3.05-1.71,5.34-1.71h29.81c2.28,0,4.06.57,5.34,1.71,1.27,1.14,2.11,2.45,2.52,3.93l47.14,129.32c.27.54.4,1.14.4,1.81,0,1.08-.44,2.05-1.31,2.92s-1.91,1.31-3.12,1.31h-24.78c-2.01,0-3.52-.5-4.53-1.51-1.01-1.01-1.65-1.91-1.91-2.72l-7.86-20.55h-53.78l-7.65,20.55c-.27.81-.88,1.71-1.81,2.72-.94,1.01-2.55,1.51-4.83,1.51h-24.78ZM218.13,299.96h37.47l-18.93-53.18-18.53,53.18Z M328.11,353.74c-1.48,0-2.69-.47-3.63-1.41-.94-.94-1.41-2.15-1.41-3.63v-130.93c0-1.48.47-2.68,1.41-3.63s2.15-1.41,3.63-1.41h26.99c1.48,0,2.68.47,3.63,1.41.94.94,1.41,2.15,1.41,3.63v130.93c0,1.48-.47,2.69-1.41,3.63-.94.94-2.15,1.41-3.63,1.41h-26.99Z"/>'
        . '</svg>';

    public function __construct(
        private readonly AiContentService $aiContentService,
    ) {}

    public function initializeArguments(): void
    {
        $this->registerArgument('file', 'mixed', 'FAL File / FileReference (core or Extbase)', true);
        $this->registerArgument('position', 'string', 'Override site setting: top-left | top-right | bottom-left | bottom-right', false, '');
        $this->registerArgument('class', 'string', 'Additional CSS classes for the wrapper', false, '');
        $this->registerArgument('labelledByAlt', 'bool', 'Whether the image alt text already carries the label (conn:aiAlt / ResponsiveImage). Default: true when wrapping children, false in badge-only mode (background images).', false, null);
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
        $badge = $this->renderBadge($label, $label['appendToAlt'] && (bool)$labelledByAlt);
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
        $display = in_array($label['display'], ['icon', 'text', 'iconText'], true) ? $label['display'] : 'iconText';
        $text = htmlspecialchars($label['text']);

        $icon = '';
        if ($display !== 'text') {
            $icon = $label['icon'] !== ''
                ? '<img class="conn-ai__icon" src="' . htmlspecialchars($label['icon']) . '" alt="" aria-hidden="true" width="16" height="16" />'
                : self::DEFAULT_ICON;
        }
        $textClass = $display === 'icon' ? 'conn-ai__text visually-hidden' : 'conn-ai__text';

        // Hidden from assistive technology only when the alt text already
        // carries the label; badges on background images must stay announced.
        $aria = $hideFromAssistiveTech ? ' aria-hidden="true"' : '';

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
