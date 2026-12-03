<?php

namespace CultuurNet\ProjectAanvraag\CssStats;

/**
 * Collects the colors and font families of a string of CSS.
 *
 * Used by the Silex CssStatsService and the Symfony app.
 */
class CssParser
{
    /**
     * @param string $css
     * @param string $origin
     * @return CssStats
     */
    public function parse($css, $origin)
    {
        $cssStats = new CssStats();

        // Set the css properties
        $cssStats->setColors($this->getColors($css));
        $cssStats->setFontFamilies($this->getFontFamilies($css));
        $cssStats->setOrigin($origin);

        return $cssStats;
    }

    /**
     * Get's an array of colors from a string of css.
     *
     * @param $css
     * @return array
     */
    private function getColors($css)
    {
        $cssColors = [];
        $values = $this->getCssPropertyValues('color', $css);

        // Make sure all color codes are 6 chars
        foreach ($values as $value) {
            // Massage hex values so they are all 6 chars
            if (substr($value, 0, 1) === '#') {
                if (strlen($value) === 4) {
                    $hex = $value;
                    $value = strtoupper($hex . substr($hex, 1, 3));
                }
            }

            if (!empty($value)) {
                $cssColors[] = $value;
            }
        }

        return $cssColors;
    }

    /**
     * Get's an array of font families from a string of css.
     *
     * @param $css
     * @return array
     */
    private function getFontFamilies($css)
    {
        $fontFamilies = [];
        $values = $this->getCssPropertyValues('font-family', $css);

        foreach ($values as $value) {
            // Double quotes to single
            $transformed = str_replace('"', '\'', $value);

            // Whitespace after comma
            $fonts = explode(',', $transformed);
            foreach ($fonts as &$font) {
                trim($font);
            }

            $fontFamilies[] = implode(', ', $fonts);
        }

        return $fontFamilies;
    }

    /**
     * Get values for a css property from a css string.
     * @param string $property
     * @param $css
     * @return array
     */
    private function getCssPropertyValues($property, $css)
    {
        $properties = [];
        preg_match_all('/[^-]'.$property.'\s*:([\s\S]*?)(;|})/i', $css, $values);

        if (!empty($values[1])) {
            foreach ($values[1] as $value) {
                // Remove some values we don't want
                $blackList = ['!important', 'inherit', 'transparent'];
                $replaced = trim(str_replace($blackList, '', $value));

                if (!empty($replaced)) {
                    $properties[] = $replaced;
                }
            }
        }

        return $properties;
    }
}
