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

use Contao\CoreBundle\Security\ContaoCorePermissions;
use Contao\CoreBundle\Security\DataContainer\CreateAction;
use Contao\CoreBundle\Security\DataContainer\UpdateAction;
use Doctrine\DBAL\Connection;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;
use Tonsinn\ImgNaviBundle\Controller\ContentElement\ImgNaviController;
use Tonsinn\ImgNaviBundle\Controller\ContentElement\ImgNaviItemController;

/**
 * Allows "img_navi_item" panels inside an "img_navi" element only. The core
 * already restricts which types may be nested in the wrapper, but not where
 * else a panel may be used – outside the wrapper it renders without its styles.
 *
 * The voter only ever denies or abstains. Reading, editing and deleting panels
 * that are already misplaced stays possible, so editors can clean them up.
 */
class ImgNaviItemNestingVoter implements VoterInterface
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function vote(TokenInterface $token, mixed $subject, array $attributes): int
    {
        if (!\in_array(ContaoCorePermissions::DC_PREFIX.'tl_content', $attributes, true)) {
            return self::ACCESS_ABSTAIN;
        }

        if ($subject instanceof CreateAction) {
            $current = [];
        } elseif ($subject instanceof UpdateAction) {
            $current = $subject->getCurrent();
        } else {
            return self::ACCESS_ABSTAIN;
        }

        $new = $subject->getNew() ?? [];

        // An update that neither moves the element nor changes its type
        if ($subject instanceof UpdateAction && !array_intersect_key($new, ['type' => 1, 'pid' => 1, 'ptable' => 1])) {
            return self::ACCESS_ABSTAIN;
        }

        $type = $new['type'] ?? $current['type'] ?? null;
        $ptable = $new['ptable'] ?? $current['ptable'] ?? null;

        // Without a parent table there is no place to judge
        if (ImgNaviItemController::TYPE !== $type || null === $ptable || '' === $ptable) {
            return self::ACCESS_ABSTAIN;
        }

        if ('tl_content' !== $ptable) {
            return self::ACCESS_DENIED;
        }

        $parentType = $this->connection->fetchOne(
            'SELECT type FROM tl_content WHERE id = ?',
            [(int) $subject->getNewPid()],
        );

        return ImgNaviController::TYPE === $parentType ? self::ACCESS_ABSTAIN : self::ACCESS_DENIED;
    }
}
