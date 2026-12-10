<?php

declare(strict_types=1);

/*
 * This file is part of the img-navi bundle.
 *
 * (c) Mathias Ebert
 *
 * @license LGPL-3.0-or-later
 */

namespace Tonsinn\ImgNaviBundle\Tests\Controller;

use Contao\ContentModel;
use Contao\CoreBundle\Image\Studio\FigureBuilder;
use Contao\CoreBundle\Image\Studio\Studio;
use Contao\CoreBundle\InsertTag\InsertTagParser;
use Contao\CoreBundle\Twig\FragmentTemplate;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Tonsinn\ImgNaviBundle\Controller\ContentElement\ImgNaviItemController;

class ImgNaviItemControllerTest extends TestCase
{
    public function testRendersAPanelWithoutImageAndLink(): void
    {
        $data = $this->render(['text' => '<p>Hello</p>']);

        $this->assertNull($data['image']);
        $this->assertSame('', $data['href']);
        $this->assertSame('', $data['link_attributes']->toString());
        $this->assertSame('<p>Hello</p>', $data['text']);
    }

    public function testBuildsTheLink(): void
    {
        $data = $this->render([
            'url' => 'about.html',
            'titleText' => 'About us',
            'linkTitle' => 'More',
            'target' => true,
        ]);

        $this->assertSame('/sub/about.html', $data['href']);
        $this->assertSame('More', $data['link_text']);
        $this->assertSame(
            ' href="/sub/about.html" title="About us" target="_blank" rel="noreferrer noopener"',
            $data['link_attributes']->toString(),
        );
    }

    public function testDoesNotPrefixAbsoluteUrls(): void
    {
        $this->assertSame('https://example.org/', $this->render(['url' => 'https://example.org/'])['href']);
    }

    private function render(array $row): array
    {
        $model = (new \ReflectionClass(ContentModel::class))->newInstanceWithoutConstructor();
        (new \ReflectionProperty(ContentModel::class, 'arrData'))->setValue($model, $row);

        $builder = $this->createStub(FigureBuilder::class);

        foreach (['fromUuid', 'setSize', 'setOverwriteMetadata'] as $method) {
            $builder->method($method)->willReturnSelf();
        }

        $builder->method('buildIfResourceExists')->willReturn(null);

        $studio = $this->createStub(Studio::class);
        $studio->method('createFigureBuilder')->willReturn($builder);

        $insertTags = $this->createStub(InsertTagParser::class);
        $insertTags->method('replaceInline')->willReturnArgument(0);

        $request = Request::create(
            'https://localhost/sub/index.php/page',
            server: ['SCRIPT_NAME' => '/sub/index.php', 'SCRIPT_FILENAME' => '/var/www/sub/index.php'],
        );

        $template = new FragmentTemplate('content_element/img_navi_item', static fn (): Response => new Response());

        (new \ReflectionMethod(ImgNaviItemController::class, 'getResponse'))
            ->invoke(new ImgNaviItemController($studio, $insertTags), $template, $model, $request)
        ;

        return $template->getData();
    }
}
