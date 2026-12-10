<?php

declare(strict_types=1);

/*
 * This file is part of the img-navi bundle.
 *
 * (c) Mathias Ebert
 *
 * @license LGPL-3.0-or-later
 */

namespace Tonsinn\ImgNaviBundle\Security\Voter;

use Contao\CoreBundle\Security\DataContainer\CreateAction;
use Contao\CoreBundle\Security\DataContainer\DeleteAction;
use Contao\CoreBundle\Security\DataContainer\ReadAction;
use Contao\CoreBundle\Security\DataContainer\UpdateAction;
use Contao\CoreBundle\Security\Voter\DataContainer\AbstractDataContainerVoter;
use Doctrine\DBAL\Connection;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Tonsinn\ImgNaviBundle\Controller\ContentElement\ImgNaviController;
use Tonsinn\ImgNaviBundle\Controller\ContentElement\ImgNaviItemController;

/**
 * Allows "img_navi_item" panels inside an "img_navi" element only. The core
 * already restricts which types may be nested in the wrapper, but not where
 * else a panel may be used – outside the wrapper it renders without its styles.
 *
 * Reading, editing and deleting panels that are already misplaced stays
 * possible, so editors can clean them up. The base class only ever denies or
 * abstains and takes care of the different vote() signatures of Symfony.
 */
class ImgNaviItemNestingVoter extends AbstractDataContainerVoter
{
    public function __construct(private readonly Connection $connection)
    {
    }

    protected function getTable(): string
    {
        return 'tl_content';
    }

    protected function hasAccess(TokenInterface $token, CreateAction|DeleteAction|ReadAction|UpdateAction $action): bool
    {
        if ($action instanceof CreateAction) {
            $current = [];
        } elseif ($action instanceof UpdateAction) {
            $current = $action->getCurrent();
        } else {
            return true;
        }

        $new = $action->getNew() ?? [];

        // An update that neither moves the element nor changes its type
        if ($action instanceof UpdateAction && !array_intersect_key($new, ['type' => 1, 'pid' => 1, 'ptable' => 1])) {
            return true;
        }

        $type = $new['type'] ?? $current['type'] ?? null;
        $ptable = $new['ptable'] ?? $current['ptable'] ?? null;

        // Without a parent table there is no place to judge
        if (ImgNaviItemController::TYPE !== $type || null === $ptable || '' === $ptable) {
            return true;
        }

        if ('tl_content' !== $ptable) {
            return false;
        }

        $parentType = $this->connection->fetchOne(
            'SELECT type FROM tl_content WHERE id = ?',
            [(int) $action->getNewPid()],
        );

        return ImgNaviController::TYPE === $parentType;
    }
}
