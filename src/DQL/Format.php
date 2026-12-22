<?php

namespace Hgabka\UtilsBundle\DQL;

use Doctrine\ORM\Query\AST\ASTException;
use Doctrine\ORM\Query\AST\Functions\FunctionNode;
use Doctrine\ORM\Query\AST\Node;
use Doctrine\ORM\Query\Parser;
use Doctrine\ORM\Query\QueryException;
use Doctrine\ORM\Query\SqlWalker;
use Doctrine\ORM\Query\TokenType;

class Format extends FunctionNode
{
    use DispatchesNodes;

    public const string FUNCTION_NAME = 'FORMAT';

    private Node|string|null $arithmeticExpression = null;

    private Node|string|null $decimals = null;

    /**
     * {@inheritdoc}
     *
     * @throws QueryException
     */
    public function parse(Parser $parser): void
    {
        $lexer = $parser->getLexer();
        $parser->match(TokenType::T_IDENTIFIER);
        $parser->match(TokenType::T_OPEN_PARENTHESIS);
        $this->arithmeticExpression = $parser->SimpleArithmeticExpression();
        // parse second parameter if available
        if (TokenType::T_COMMA === $lexer->lookahead->type) {
            $parser->match(TokenType::T_COMMA);
            $this->decimals = $parser->ArithmeticPrimary();
        }
        $parser->match(TokenType::T_CLOSE_PARENTHESIS);
    }

    /**
     * @throws ASTException
     */
    public function getSql(SqlWalker $sqlWalker): string
    {
        return 'FORMAT(' . $this->dispatchNode($this->arithmeticExpression, $sqlWalker) . (null !== $this->decimals ? ', ' . $this->dispatchNode($this->decimals, $sqlWalker) : '') . ')';
    }
}
