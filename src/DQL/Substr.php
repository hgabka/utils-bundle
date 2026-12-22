<?php

namespace Hgabka\UtilsBundle\DQL;

use Doctrine\ORM\Query\AST\ASTException;
use Doctrine\ORM\Query\AST\Functions\FunctionNode;
use Doctrine\ORM\Query\AST\Node;
use Doctrine\ORM\Query\Parser;
use Doctrine\ORM\Query\QueryException;
use Doctrine\ORM\Query\SqlWalker;
use Doctrine\ORM\Query\TokenType;

class Substr extends FunctionNode
{
    use DispatchesNodes;

    public const string FUNCTION_NAME = 'SUBSTR';

    protected Node|string|null $str = null;

    protected Node|string|null $from = null;

    protected Node|string|null $for = null;

    /**
     * @throws ASTException
     */
    public function getSql(SqlWalker $sqlWalker): string
    {
        return sprintf(
            'SUBSTR(%s FROM %s FOR %s)',
            $this->dispatchNode($this->str, $sqlWalker),
            $this->dispatchNode($this->from, $sqlWalker),
            $this->dispatchNode($this->for, $sqlWalker)
        );
    }

    /**
     * @throws QueryException
     */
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
