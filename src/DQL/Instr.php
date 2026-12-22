<?php

namespace Hgabka\UtilsBundle\DQL;

use Doctrine\ORM\Query\AST\ASTException;
use Doctrine\ORM\Query\AST\Functions\FunctionNode;
use Doctrine\ORM\Query\AST\Node;
use Doctrine\ORM\Query\Parser;
use Doctrine\ORM\Query\QueryException;
use Doctrine\ORM\Query\SqlWalker;
use Doctrine\ORM\Query\TokenType;

class Instr extends FunctionNode
{
    use DispatchesNodes;

    public const string FUNCTION_NAME = 'INSTR';

    public Node|string|null $str = null;

    public Node|string|null $substr = null;

    /**
     * @throws QueryException
     */
    public function parse(Parser $parser): void
    {
        $parser->match(TokenType::T_IDENTIFIER);
        $parser->match(TokenType::T_OPEN_PARENTHESIS);
        $this->str = $parser->ArithmeticPrimary();
        $parser->match(TokenType::T_COMMA);
        $this->substr = $parser->ArithmeticPrimary();
        $parser->match(TokenType::T_CLOSE_PARENTHESIS);
    }

    /**
     * @throws ASTException
     */
    public function getSql(SqlWalker $sqlWalker): string
    {
        return 'INSTR(' .
            $this->dispatchNode($this->str, $sqlWalker) . ', ' .
            $this->dispatchNode($this->substr, $sqlWalker) .
            ')';
    }
}
