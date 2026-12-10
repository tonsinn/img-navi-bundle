<?php

declare(strict_types=1);

/*
 * This file is part of the img-navi bundle.
 *
 * (c) Mathias Ebert
 *
 * @license LGPL-3.0-or-later
 */

namespace Tonsinn\ImgNaviBundle\Controller\ContentElement;

use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Fragment\Reference\ContentElementReference;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\StringUtil;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Wrapper element of the image navigation. It renders between MIN_ITEMS and
 * MAX_ITEMS nested "img_navi_item" panels side by side (or stacked) and passes
 * the panel index, the panel count and the layout down to each child fragment.
 */
#[AsContentElement(
    self::TYPE,
    category: 'miscellaneous',
    nestedFragments: ['allowedTypes' => [ImgNaviItemController::TYPE]],
)]
class ImgNaviController extends AbstractContentElementController
{
    public const TYPE = 'img_navi';

    public const MIN_ITEMS = 2;

    public const MAX_ITEMS = 6;

    public const LAYOUTS = ['horizontal', 'vertical'];

    /**
     * Orientation of the panel headline while the panel is collapsed.
     */
    public const LABEL_LAYOUTS = ['vertical', 'horizontal'];

    public const HEIGHT_UNITS = ['px', 'vh', 'rem'];

    public const DEFAULT_HEIGHT = '600px';

    public const MAX_BORDER_WIDTH = 40;

    /**
     * WCAG 1.4.3 minimum contrast for normal text.
     */
    private const MIN_CONTRAST = 4.5;

    // Luminance limits of the translucent headline backdrops, see below
    private const TRANSLUCENT_WHITE_MAX = 0.077;

    private const TRANSLUCENT_BLACK_MIN = 0.535;

    /**
     * Panel numbers selectable as the initially opened panel.
     */
    public const INITIAL_OPTIONS = ['1', '2', '3', '4', '5', '6'];

    protected function getResponse(FragmentTemplate $template, ContentModel $model, Request $request): Response
    {
        /** @var array<ContentElementReference> $references */
        $references = $template->get('nested_fragments');
        $total = \count($references);

        // Never render more than MAX_ITEMS panels
        $references = \array_slice($references, 0, self::MAX_ITEMS);
        $count = \count($references);

        $layout = \in_array($model->imgNaviLayout, self::LAYOUTS, true) ? $model->imgNaviLayout : self::LAYOUTS[0];

        $labelLayout = \in_array($model->imgNaviLabel, self::LABEL_LAYOUTS, true)
            ? $model->imgNaviLabel
            : self::LABEL_LAYOUTS[0];

        // Panel that is already open when the page loads (0 = none). Numbers
        // beyond the actual panel count are ignored rather than silently clamped.
        $initial = (int) $model->imgNaviInitial;

        if ($initial < 1 || $initial > $count) {
            $initial = 0;
        }

        // Pass the panel context down to the children (available as "properties.imgnav")
        foreach ($references as $index => $reference) {
            $properties = $reference->attributes['templateProperties'] ?? [];
            $properties['imgnav'] = [
                'index' => $index,
                'count' => $count,
                'layout' => $layout,
                'initial' => $initial,
            ];

            $reference->attributes['templateProperties'] = $properties;
        }

        $template->set('nested_fragments', $references);
        $template->set('layout', $layout);
        $template->set('label_layout', $labelLayout);

        // Rahmen und Farben werden als CSS-Custom-Properties am Wrapper gesetzt.
        // Ein leerer Wert lässt die Property weg, sodass der Standard aus
        // img-navi.css greift (HtmlAttributes::addStyle entfernt leere Werte).
        $template->set('border_width', $this->getBorderWidth($model->imgNaviBorderWidth));
        $template->set('border_color', $this->getColor($model->imgNaviBorderColor));
        $headlineColor = $this->getColor($model->imgNaviHeadlineColor);
        $template->set('headline_color', $headlineColor);
        $template->set('headline_color_dark', $this->needsLightBackdrop($headlineColor));
        $template->set('headline_color_solid', $this->needsSolidBackdrop($headlineColor));
        $buttonColor = $this->getColor($model->imgNaviButtonColor);
        // Auf hellen Buttons wäre die weiße Standardschrift unlesbar, dann wird
        // die Schrift schwarz. Unter schwarzer Schrift hellt die Hover-Farbe
        // auf – nur bei sehr hellen Buttons wäre das unsichtbar, sie dunkeln
        // leicht ab.
        $darkText = '' !== $buttonColor && $this->contrast($this->luminance($buttonColor), 1.0) < self::MIN_CONTRAST;
        $template->set('button_color', $buttonColor);
        $template->set('button_color_hover', match (true) {
            !$darkText => $this->darken($buttonColor, 0.8),
            $this->luminance($buttonColor) > 0.5 => $this->darken($buttonColor, 0.88),
            default => $this->lighten($buttonColor, 0.2),
        });
        $template->set('button_text_color', $darkText ? '#000' : '');
        $template->set('height', $this->getHeight($model->imgNaviHeight));
        $template->set('count', $count);
        $template->set('initial', $initial);
        $template->set('sticky', (bool) $model->imgNaviSticky);
        $template->set('count_total', $total);
        $template->set('count_valid', $total >= self::MIN_ITEMS && $total <= self::MAX_ITEMS);
        $template->set('min_items', self::MIN_ITEMS);
        $template->set('max_items', self::MAX_ITEMS);

        return $template->getResponse();
    }

    /**
     * Turns a hex value stored without a leading hash into a CSS color.
     * Returns an empty string for anything that is not a valid hex color, so
     * the stylesheet default stays in place.
     */
    private function getColor(mixed $value): string
    {
        $hex = ltrim(trim((string) $value), '#');

        if (!preg_match('/^(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $hex)) {
            return '';
        }

        return '#'.$hex;
    }

    /*
     * Headline colours and the backdrop behind them. The default backdrop is a
     * translucent black. Its worst case is a white image, a light translucent
     * one (for dark colours) has its worst case on a black image:
     *
     *   luminance >= 0.535   translucent black (default)
     *   0.183 – 0.535        solid black
     *   0.077 – 0.183        solid white
     *   <= 0.077             translucent white
     *
     * Solid black or white guarantees at least 4.5:1 for every colour.
     */
    private function needsLightBackdrop(string $color): bool
    {
        return '' !== $color && $this->contrast($this->luminance($color), 1.0) >= self::MIN_CONTRAST;
    }

    private function needsSolidBackdrop(string $color): bool
    {
        if ('' === $color) {
            return false;
        }

        $luminance = $this->luminance($color);

        return $luminance > self::TRANSLUCENT_WHITE_MAX && $luminance < self::TRANSLUCENT_BLACK_MIN;
    }

    /**
     * WCAG contrast ratio of two relative luminances.
     */
    private function contrast(float $a, float $b): float
    {
        return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
    }

    /**
     * WCAG relative luminance of a "#rgb" or "#rrggbb" colour.
     */
    private function luminance(string $color): float
    {
        [$r, $g, $b] = array_map(
            static function (int $channel): float {
                $value = $channel / 255;

                return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
            },
            $this->channels($color),
        );

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }

    /**
     * @return array{int, int, int}
     */
    private function channels(string $color): array
    {
        $hex = ltrim($color, '#');

        if (3 === \strlen($hex)) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        return array_map(static fn (string $part): int => (int) hexdec($part), str_split($hex, 2));
    }

    /**
     * Derives the hover colour from the button colour so editors only have to
     * pick one. Computed here rather than with color-mix() in CSS, which would
     * silently produce an invalid value on older browsers.
     */
    private function darken(string $color, float $factor): string
    {
        if ('' === $color) {
            return '';
        }

        return vsprintf('#%02x%02x%02x', array_map(
            static fn (int $channel): int => max(0, min(255, (int) round($channel * $factor))),
            $this->channels($color),
        ));
    }

    /**
     * Mixes the colour with white; used as hover colour below dark text.
     */
    private function lighten(string $color, float $amount): string
    {
        return vsprintf('#%02x%02x%02x', array_map(
            static fn (int $channel): int => (int) round($channel + (255 - $channel) * $amount),
            $this->channels($color),
        ));
    }

    /**
     * Border width in pixels; 0 disables the border.
     */
    private function getBorderWidth(mixed $value): string
    {
        if ('' === trim((string) $value)) {
            return '';
        }

        $width = (int) $value;

        if ($width < 0) {
            $width = 0;
        } elseif ($width > self::MAX_BORDER_WIDTH) {
            $width = self::MAX_BORDER_WIDTH;
        }

        return $width.'px';
    }

    /**
     * Turns the serialized inputUnit value into a CSS length such as "600px".
     */
    private function getHeight(mixed $value): string
    {
        $data = StringUtil::deserialize($value, true);
        $number = (int) ($data['value'] ?? 0);
        $unit = (string) ($data['unit'] ?? '');

        if ($number < 1 || !\in_array($unit, self::HEIGHT_UNITS, true)) {
            return self::DEFAULT_HEIGHT;
        }

        return $number.$unit;
    }
}
