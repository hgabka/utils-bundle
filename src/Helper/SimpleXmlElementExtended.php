<?php

namespace Hgabka\UtilsBundle\Helper;

use SimpleXMLElement;

class SimpleXmlElementExtended extends SimpleXMLElement
{
    /**
     * Adds a child with $value inside CDATA.
     *
     * @param null       $namespace
     * @param null|mixed $value
     */
    public function addChildWithCDATA(string $name, mixed $value = null, mixed $namespace = null): self
    {
        $newChild = $this->addChild($name, null, $namespace);

        if (null !== $newChild) {
            $node = dom_import_simplexml($newChild);
            $no = $node->ownerDocument;
            $node->appendChild($no->createCDATASection($value));
        }

        return $newChild;
    }
}
