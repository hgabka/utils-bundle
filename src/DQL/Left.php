<?php

namespace Hgabka\UtilsBundle\DQL;

use Doctrine\ORM\Query\AST\ASTException;
use Doctrine\ORM\Query\AST\Functions\FunctionNode;
use Doctrine\ORM\Query\AST\Node;
use Doctrine\ORM\Query\Parser;
use Doctrine\ORM\Query\QueryException;
use Doctrine\ORM\Query\SqlWalker;
use Doctrine\ORM\Query\TokenType;

class Left extends FunctionNode
{
    use DispatchesNodes;

    public const string FUNCTION_NAME = 'LEFT';

    public Node|string|null $string = null;

    public Node|string|null $offset = null;

    /**
     * @throws QueryException
     */
    public function parse(Parser $parser): void
    {
        $parser->match(TokenType::T_IDENTIFIER);
        $parser->match(TokenType::T_OPEN_PARENTHESIS);
        $this->string = $parser->StringPrimary();
        $parser->match(TokenType::T_COMMA);
        $this->offset = $parser->ArithmeticPrimary();
        $parser->match(TokenType::T_CLOSE_PARENTHESIS);
    }

    /**
     * @throws ASTException
     */
    public function getSql(SqlWalker $sqlWalker): string
    {
        return
            'LEFT(' .
            $this->dispatchNode($this->string, $sqlWalker) . ', ' .
            $this->dispatchNode($this->offset, $sqlWalker) .
            ')'
        ;
    }
}
