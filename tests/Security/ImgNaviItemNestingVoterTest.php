<?php

declare(strict_types=1);

/*
 * This file is part of the img-navi bundle.
 *
 * (c) Mathias Ebert
 *
 * @license LGPL-3.0-or-later
 */

namespace Tonsinn\ImgNaviBundle\Tests\Security;

use Contao\CoreBundle\Security\DataContainer\CreateAction;
use Contao\CoreBundle\Security\DataContainer\DeleteAction;
use Contao\CoreBundle\Security\DataContainer\ReadAction;
use Contao\CoreBundle\Security\DataContainer\UpdateAction;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;
use Tonsinn\ImgNaviBundle\Security\Voter\ImgNaviItemNestingVoter;

class ImgNaviItemNestingVoterTest extends TestCase
{
    // Content element 1 is a wrapper, element 2 an element group
    private const WRAPPER = ['ptable' => 'tl_content', 'pid' => 1];

    private const GROUP = ['ptable' => 'tl_content', 'pid' => 2];

    private const ARTICLE = ['ptable' => 'tl_article', 'pid' => 1];

    #[DataProvider('actions')]
    public function testAllowsPanelsInsideTheWrapperOnly(object $action, bool $denied): void
    {
        $connection = $this->createStub(Connection::class);
        $connection
            ->method('fetchOne')
            ->willReturnCallback(static fn (string $sql, array $params) => [1 => 'img_navi', 2 => 'element_group'][$params[0]] ?? false)
        ;

        $vote = (new ImgNaviItemNestingVoter($connection))->vote(
            $this->createStub(TokenInterface::class),
            $action,
            ['contao_dc.tl_content'],
        );

        $this->assertSame($denied ? VoterInterface::ACCESS_DENIED : VoterInterface::ACCESS_ABSTAIN, $vote);
    }

    public static function actions(): iterable
    {
        $panel = ['type' => 'img_navi_item'];
        $existing = [...$panel, ...self::ARTICLE, 'id' => 9];

        yield 'create in wrapper' => [new CreateAction('tl_content', [...$panel, ...self::WRAPPER]), false];
        yield 'create in article' => [new CreateAction('tl_content', [...$panel, ...self::ARTICLE]), true];
        yield 'create in element group' => [new CreateAction('tl_content', [...$panel, ...self::GROUP]), true];
        yield 'create without parent table' => [new CreateAction('tl_content', $panel), false];
        yield 'other type in article' => [new CreateAction('tl_content', ['type' => 'text', ...self::ARTICLE]), false];
        yield 'edit a misplaced panel' => [new UpdateAction('tl_content', $existing, ['headline' => 'x']), false];
        yield 'move it into the wrapper' => [new UpdateAction('tl_content', $existing, self::WRAPPER), false];
        yield 'move a panel out of the wrapper' => [new UpdateAction('tl_content', [...$panel, ...self::WRAPPER, 'id' => 9], self::ARTICLE), true];
        yield 'turn an article element into a panel' => [new UpdateAction('tl_content', ['type' => 'text', ...self::ARTICLE, 'id' => 9], $panel), true];
        // Saving in the back end: DC_Table passes "tstamp" and "ptable", but no "pid"
        $saved = ['tstamp' => 1, 'headline' => 'x', 'ptable' => 'tl_content'];
        yield 'save a panel in the wrapper' => [new UpdateAction('tl_content', [...$panel, ...self::WRAPPER, 'id' => 9], $saved), false];
        yield 'save a misplaced panel' => [new UpdateAction('tl_content', $existing, ['tstamp' => 1, 'ptable' => 'tl_article']), false];
        yield 'move a panel to the element group' => [new UpdateAction('tl_content', [...$panel, ...self::WRAPPER, 'id' => 9], ['pid' => 2]), true];
        yield 'read' =>[new ReadAction('tl_content', $existing), false];
        yield 'delete' => [new DeleteAction('tl_content', $existing), false];
    }

    public function testAbstainsForOtherTables(): void
    {
        $vote = (new ImgNaviItemNestingVoter($this->createStub(Connection::class)))->vote(
            $this->createStub(TokenInterface::class),
            new CreateAction('tl_news', ['type' => 'img_navi_item', ...self::ARTICLE]),
            ['contao_dc.tl_news'],
        );

        $this->assertSame(VoterInterface::ACCESS_ABSTAIN, $vote);
    }
}
