<?php

declare(strict_types=1);

namespace Xima\XmFormcycle\Dto;

/**
 * Integration mode of a content element, backed by the value of tt_content.tx_xmformcycle_integration_mode
 */
enum IntegrationMode: int
{
    case Default = 0;
    case Integrated = 1;
    case AjaxTypo3 = 2;
    case AjaxFormcycle = 3;
    case Iframe = 4;

    public static function fromDatabase(mixed $value): self
    {
        return is_numeric($value) ? self::tryFrom((int)$value) ?? self::Default : self::Default;
    }

    public static function fromSiteSettings(mixed $value): self
    {
        return match ($value) {
            'iframe' => self::Iframe,
            'ajax_typo3' => self::AjaxTypo3,
            'ajax_formcycle' => self::AjaxFormcycle,
            default => self::Integrated,
        };
    }
}
