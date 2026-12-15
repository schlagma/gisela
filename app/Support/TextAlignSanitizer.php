<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/**
 * Reduces style attributes to the text alignment flux:editor sets.
 */
class TextAlignSanitizer implements AttributeSanitizerInterface
{
    /**
     * @return list<string>|null
     */
    public function getSupportedElements(): ?array
    {
        return null;
    }

    /**
     * @return list<string>
     */
    public function getSupportedAttributes(): array
    {
        return ['style'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        if (preg_match('/^\s*text-align:\s*(left|center|right|justify)\s*;?\s*$/i', $value, $matches) !== 1) {
            return null;
        }

        return 'text-align: '.strtolower($matches[1]);
    }
}
