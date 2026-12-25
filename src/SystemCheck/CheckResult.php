<?php

namespace Hgabka\UtilsBundle\SystemCheck;

final readonly class CheckResult
{
    /**
     * @param string  $label   translation key (messages) or plain text
     * @param string  $value   what was found, e.g. a version
     * @param ?string $message what is wrong: translation key or plain text
     */
    public function __construct(
        public string $label,
        public CheckStatus $status,
        public string $value = '',
        public ?string $message = null,
    ) {
    }
}
