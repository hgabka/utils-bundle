<?php

namespace Hgabka\UtilsBundle\DQL;

use Doctrine\ORM\Query\AST\ASTException;
use Doctrine\ORM\Query\AST\Node;
use Doctrine\ORM\Query\SqlWalker;

/**
 * The parser hands out the operands of a DQL function as nodes (it types them as node or string).
 */
trait DispatchesNodes
{
    /**
     * @throws ASTException
     */
    protected function dispatchNode(Node|string|null $node, SqlWalker $sqlWalker): string
    {
        return $node instanceof Node ? $node->dispatch($sqlWalker) : (string) $node;
    }
}
