<?php

namespace Hgabka\UtilsBundle\DQL;

use Doctrine\ORM\Query\AST\Functions\FunctionNode;
use Doctrine\ORM\Query\AST\Node;
use Doctrine\ORM\Query\Parser;
use Doctrine\ORM\Query\SqlWalker;
use Doctrine\ORM\Query\TokenType;

class Substr extends FunctionNode
{
    public const string FUNCTION_NAME = 'SUBSTR';

    /** @var \Doctrine\ORM\Query\AST\PathExpression */
    protected ?Node $str = null;

    /** @var \Doctrine\ORM\Query\AST\PathExpression */
    protected Node|string|null $from = null;

    /** @var \Doctrine\ORM\Query\AST\PathExpression */
    protected Node|string|null $for = null;

    public function getSql(SqlWalker $sqlWalker): string
    {
        return sprintf(
            'SUBSTR(%s FROM %s FOR %s)',
            $this->str->dispatch($sqlWalker),
            $this->from->dispatch($sqlWalker),
            $this->for->dispatch($sqlWalker)
        );
    }

    public function parse(Parser $parser): void
    {
        $parser->match(TokenType::T_IDENTIFIER);
        $parser->match(TokenType::T_OPEN_PARENTHESIS);
        $this->str = $parser->StringPrimary();
        $parser->match(TokenType::T_COMMA);
        $this->from = $parser->ArithmeticPrimary();
        $parser->match(TokenType::T_COMMA);
        $this->for = $parser->ArithmeticPrimary();
        $parser->match(TokenType::T_CLOSE_PARENTHESIS);
    }
}
