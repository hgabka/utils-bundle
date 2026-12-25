<?php

namespace Hgabka\UtilsBundle\SystemCheck;

enum CheckStatus: string
{
    case Ok = 'ok';
    case Warning = 'warning';
    case Error = 'error';
}
