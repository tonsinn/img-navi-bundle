<?php

declare(strict_types=1);

/*
 * This file is part of the img-navi bundle.
 *
 * (c) Mathias Ebert
 *
 * @license LGPL-3.0-or-later
 */

namespace Tonsinn\ImgNaviBundle\Tests\EventListener;

use Contao\DataContainer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tonsinn\ImgNaviBundle\EventListener\DataContainer\ImgNaviItemHeadlineListener;

class ImgNaviItemHeadlineListenerTest extends TestCase
{
    #[DataProvider('headlines')]
    public function testPreselectsH3ForAnEmptyPanelHeadline(string $type, string $value, string $unit, string $expected): void
    {
        $dc = $this->createStub(DataContainer::class);
        $dc->method('getCurrentRecord')->willReturn(['type' => $type]);

        $result = (new ImgNaviItemHeadlineListener())(serialize(['value' => $value, 'unit' => $unit]), $dc);

        $this->assertSame(['value' => $value, 'unit' => $expected], unserialize($result));
    }

    public static function headlines(): iterable
    {
        yield 'new panel' => ['img_navi_item', '', 'h2', 'h3'];
        yield 'edited panel keeps its level' => ['img_navi_item', 'Title', 'h2', 'h2'];
        yield 'other element' => ['text', '', 'h2', 'h2'];
    }
}
