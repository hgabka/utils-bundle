<?php

namespace Hgabka\UtilsBundle\DQL;

use Doctrine\ORM\Query\AST\ASTException;
use Doctrine\ORM\Query\AST\Functions\FunctionNode;
use Doctrine\ORM\Query\AST\Subselect;
use Doctrine\ORM\Query\Parser;
use Doctrine\ORM\Query\QueryException;
use Doctrine\ORM\Query\SqlWalker;
use Doctrine\ORM\Query\TokenType;

/**
 * FirstFunction ::=
 *     "FIRST" "(" Subselect ")".
 */
class First extends FunctionNode
{
    public const string FUNCTION_NAME = 'FIRST';

    private ?Subselect $subselect = null;

    /**
     * {@inheritdoc}
     *
     * @throws QueryException
     */
    public function parse(Parser $parser): void
    {
        $parser->match(TokenType::T_IDENTIFIER);
        $parser->match(TokenType::T_OPEN_PARENTHESIS);
        $this->subselect = $parser->Subselect();
        $parser->match(TokenType::T_CLOSE_PARENTHESIS);
    }

    /**
     * {@inheritdoc}
     *
     * @throws ASTException
     */
    public function getSql(SqlWalker $sqlWalker): string
    {
        return '(' . $this->subselect->dispatch($sqlWalker) . ' LIMIT 1)';
    }
}
