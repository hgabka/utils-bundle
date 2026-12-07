<?php

namespace Hgabka\UtilsBundle\DQL;

use Doctrine\ORM\Query\AST\Functions\FunctionNode;
use Doctrine\ORM\Query\TokenType;
use Doctrine\ORM\Query\Parser;
use Doctrine\ORM\Query\SqlWalker;

class Left extends FunctionNode
{
    public const FUNCTION_NAME = 'LEFT';

    public ?string $string = null;

    /** @var int */
    public $offset = null;

    public function parse(Parser $parser): void
    {
        $parser->match(TokenType::T_IDENTIFIER);
        $parser->match(TokenType::T_OPEN_PARENTHESIS);
        $this->string = $parser->StringPrimary();
        $parser->match(TokenType::T_COMMA);
        $this->offset = $parser->ArithmeticPrimary();
        $parser->match(TokenType::T_CLOSE_PARENTHESIS);
    }

    public function getSql(SqlWalker $sqlWalker): string
    {
        return
            'LEFT(' .
            $this->string->dispatch($sqlWalker) . ', ' .
            $this->offset->dispatch($sqlWalker) .
            ')'
            ;
    }
}
