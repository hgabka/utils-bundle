<?php

namespace Hgabka\UtilsBundle\DQL;

use Doctrine\ORM\Query\AST\ASTException;
use Doctrine\ORM\Query\AST\Functions\FunctionNode;
use Doctrine\ORM\Query\AST\Node;
use Doctrine\ORM\Query\Parser;
use Doctrine\ORM\Query\QueryException;
use Doctrine\ORM\Query\SqlWalker;
use Doctrine\ORM\Query\TokenType;

/**
 * Class Repeat.
 *
 * A REPEAT SQL függvény DQL-es megvalósítása
 */
class Repeat extends FunctionNode
{
    use DispatchesNodes;

    public const string FUNCTION_NAME = 'REPEAT';

    public Node|string|null $repeatString = null;

    public Node|string|null $repetition = null;

    /**
     * @throws QueryException
     */
    public function parse(Parser $parser): void
    {
        $parser->match(TokenType::T_IDENTIFIER);
        $parser->match(TokenType::T_OPEN_PARENTHESIS);
        $this->repeatString = $parser->StringPrimary();
        $parser->match(TokenType::T_COMMA);
        $this->repetition = $parser->ArithmeticPrimary();
        $parser->match(TokenType::T_CLOSE_PARENTHESIS);
    }

    /**
     * @throws ASTException
     */
    public function getSql(SqlWalker $sqlWalker): string
    {
        return
            'REPEAT(' .
            $this->dispatchNode($this->repeatString, $sqlWalker) . ', ' .
            $this->dispatchNode($this->repetition, $sqlWalker) .
            ')'
        ;
    }
}
