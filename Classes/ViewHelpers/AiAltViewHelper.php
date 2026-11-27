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
 * EU AI Act Art. 50(5) — returns the alt text with the localized AI label
 * appended when the file is marked (and "Append to alt text" is enabled).
 *
 *   <f:image image="{file}" alt="{conn:aiAlt(file: file, alt: file.alternative)}" />
 */
final class AiAltViewHelper extends AbstractViewHelper
{
    public function __construct(
        private readonly AiContentService $aiContentService,
    ) {}

    public function initializeArguments(): void
    {
        $this->registerArgument('file', 'mixed', 'FAL File / FileReference (core or Extbase)', true);
        $this->registerArgument('alt', 'string', 'Original alt text', false, '');
    }

    public function render(): string
    {
        $request = null;
        if ($this->renderingContext->hasAttribute(ServerRequestInterface::class)) {
            $request = $this->renderingContext->getAttribute(ServerRequestInterface::class);
        } elseif (($GLOBALS['TYPO3_REQUEST'] ?? null) instanceof ServerRequestInterface) {
            $request = $GLOBALS['TYPO3_REQUEST'];
        }
        return $this->aiContentService->appendToAlt((string)$this->arguments['alt'], $this->arguments['file'], $request);
    }
}
