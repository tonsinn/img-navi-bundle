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
use Contao\CoreBundle\Fragment\Reference\ContentElementReference;
use Contao\CoreBundle\Twig\FragmentTemplate;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Tonsinn\ImgNaviBundle\Controller\ContentElement\ImgNaviController;

class ImgNaviControllerTest extends TestCase
{
    public function testUsesTheDefaultsForAnUnconfiguredElement(): void
    {
        $data = $this->render([], 3);

        $this->assertSame('horizontal', $data['layout']);
        $this->assertSame('vertical', $data['label_layout']);
        $this->assertSame('600px', $data['height']);
        $this->assertSame('', $data['border_width']);
        $this->assertSame('', $data['headline_color']);
        $this->assertFalse($data['headline_color_dark']);
        $this->assertFalse($data['headline_color_solid']);
        $this->assertSame('', $data['button_color']);
        $this->assertSame('', $data['button_text_color']);
        $this->assertSame(0, $data['initial']);
        $this->assertTrue($data['count_valid']);
    }

    public function testRendersAtMostSixPanelsAndPassesTheContextDown(): void
    {
        $data = $this->render(['imgNaviLayout' => 'vertical', 'imgNaviInitial' => 2], 8);

        $this->assertSame(6, $data['count']);
        $this->assertSame(8, $data['count_total']);
        $this->assertFalse($data['count_valid']);
        $this->assertSame(
            ['index' => 5, 'count' => 6, 'layout' => 'vertical', 'initial' => 2],
            $data['nested_fragments'][5]->attributes['templateProperties']['imgnav'],
        );
    }

    public function testIgnoresAnInitialPanelThatDoesNotExist(): void
    {
        $this->assertSame(0, $this->render(['imgNaviInitial' => 4], 3)['initial']);
    }

    public function testSanitizesLengthsAndColours(): void
    {
        $data = $this->render([
            'imgNaviHeight' => serialize(['value' => '40', 'unit' => 'vh']),
            'imgNaviBorderWidth' => '99',
            'imgNaviBorderColor' => 'red; }',
        ], 2);

        $this->assertSame('40vh', $data['height']);
        $this->assertSame('40px', $data['border_width']);
        $this->assertSame('', $data['border_color']);
    }

    #[DataProvider('headlineColors')]
    public function testChoosesTheBackdropForTheHeadlineColour(string $color, bool $light, bool $solid): void
    {
        $data = $this->render(['imgNaviHeadlineColor' => $color], 2);

        $this->assertSame($light, $data['headline_color_dark']);
        $this->assertSame($solid, $data['headline_color_solid']);
    }

    public static function headlineColors(): iterable
    {
        yield 'white: translucent black' => ['ffffff', false, false];
        yield 'yellow: translucent black' => ['ffcc00', false, false];
        yield 'light grey: solid black' => ['999999', false, true];
        yield 'mid grey: solid white' => ['707070', true, true];
        yield 'red: solid white' => ['c8102e', true, true];
        yield 'dark blue: translucent white' => ['004a99', true, false];
        yield 'black: translucent white' => ['000', true, false];
    }

    #[DataProvider('buttonColors')]
    public function testDerivesTextAndHoverColourOfTheButton(string $color, string $text, string $hover): void
    {
        $data = $this->render(['imgNaviButtonColor' => $color], 2);

        $this->assertSame($text, $data['button_text_color']);
        $this->assertSame($hover, $data['button_color_hover']);
    }

    public static function buttonColors(): iterable
    {
        yield 'dark button keeps the white text' => ['004a99', '', '#003b7a'];
        yield 'mid-light button gets black text and lightens' => ['999999', '#000', '#adadad'];
        yield 'very light button darkens slightly' => ['ffcc00', '#000', '#e0b400'];
        yield 'white button still has a hover state' => ['fff', '#000', '#e0e0e0'];
    }

    /**
     * Every possible text colour has to reach 4.5:1 on its button.
     */
    public function testTheButtonTextIsAlwaysReadable(): void
    {
        $steps = ['00', '33', '66', '77', '88', '99', 'cc', 'ff'];

        foreach ($steps as $r) {
            foreach ($steps as $g) {
                foreach ($steps as $b) {
                    $data = $this->render(['imgNaviButtonColor' => $r.$g.$b], 2);
                    $text = '#000' === $data['button_text_color'] ? 0.0 : 1.0;

                    foreach ([$data['button_color'], $data['button_color_hover']] as $background) {
                        $luminance = $this->luminance($background);
                        $contrast = (max($luminance, $text) + 0.05) / (min($luminance, $text) + 0.05);

                        $this->assertGreaterThanOrEqual(4.5, $contrast, "$r$g$b on $background");
                    }
                }
            }
        }
    }

    private function luminance(string $color): float
    {
        [$r, $g, $b] = array_map(
            static function (string $part): float {
                $value = hexdec($part) / 255;

                return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
            },
            str_split(ltrim($color, '#'), 2),
        );

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }

    private function render(array $row, int $panels): array
    {
        $model = (new \ReflectionClass(ContentModel::class))->newInstanceWithoutConstructor();
        (new \ReflectionProperty(ContentModel::class, 'arrData'))->setValue($model, $row);

        $template = new FragmentTemplate('content_element/img_navi', static fn (): Response => new Response());
        $references = [];

        for ($i = 0; $i < $panels; ++$i) {
            $references[] = new ContentElementReference($model);
        }

        $template->set('nested_fragments', $references);

        (new \ReflectionMethod(ImgNaviController::class, 'getResponse'))
            ->invoke(new ImgNaviController(), $template, $model, new Request())
        ;

        return $template->getData();
    }
}
