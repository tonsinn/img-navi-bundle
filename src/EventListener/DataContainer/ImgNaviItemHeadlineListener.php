<?php

declare(strict_types=1);

/*
 * This file is part of the img-navi bundle.
 *
 * (c) Mathias Ebert
 *
 * @license LGPL-3.0-or-later
 */

namespace Tonsinn\ImgNaviBundle\EventListener\DataContainer;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Contao\StringUtil;
use Tonsinn\ImgNaviBundle\Controller\ContentElement\ImgNaviItemController;

/**
 * Preselects "h3" for the headline of a new panel. The column default of
 * tl_content.headline is "h2" and applies to all element types, so it cannot be
 * changed for the panel alone. Panels with a headline text keep their level –
 * the field is mandatory, therefore an empty text means "not edited yet".
 */
#[AsCallback(table: 'tl_content', target: 'fields.headline.load')]
class ImgNaviItemHeadlineListener
{
    public const DEFAULT_UNIT = 'h3';

    public function __invoke(mixed $value, DataContainer $dc): mixed
    {
        if (ImgNaviItemController::TYPE !== ($dc->getCurrentRecord()['type'] ?? null)) {
            return $value;
        }

        $headline = StringUtil::deserialize($value, true);

        if ('' !== trim((string) ($headline['value'] ?? ''))) {
            return $value;
        }

        return serialize(['value' => '', 'unit' => self::DEFAULT_UNIT]);
    }
}
