<?php

declare(strict_types=1);

/*
 * This file is part of the img-navi bundle.
 *
 * (c) Mathias Ebert
 *
 * @license LGPL-3.0-or-later
 */

namespace Tonsinn\ImgNaviBundle\Tests;

use Contao\ContentModel;
use Contao\Model;

trait CreatesContentModel
{
    private function createContentModel(array $row): ContentModel
    {
        // Contao 6 reads the column defaults from the database for fields that
        // are not set, so pretend they have been loaded already
        if (property_exists(Model::class, 'arrColumnInfos')) {
            (new \ReflectionProperty(Model::class, 'arrColumnInfos'))->setValue(null, ['tl_content' => []]);
        }

        $model = (new \ReflectionClass(ContentModel::class))->newInstanceWithoutConstructor();
        (new \ReflectionProperty(ContentModel::class, 'arrData'))->setValue($model, $row);

        return $model;
    }
}
