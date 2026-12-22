<?php

namespace Hgabka\UtilsBundle\Export\Writer;

use Exception;
use Hgabka\UtilsBundle\Helper\SimpleXmlElementExtended;

use function is_array;
use function is_string;

use const ENT_COMPAT;
use const ENT_XML1;

class XmlWriter implements TypedWriterInterface
{
    protected ?SimpleXmlElementExtended $xml = null;

    protected ?string $rootTag = null;

    protected ?string $rowTag = null;

    protected ?bool $useCDATA = null;

    private ?string $filename = null;

    public function __construct(?string $filename, ?string $rootTag, ?string $rowTag, bool $useCDATA = true)
    {
        $this->filename = $filename;
        $this->rootTag = $rootTag;
        $this->useCDATA = $useCDATA;
        $this->rowTag = $rowTag;
    }

    /**
     * {@inheritdoc}
     */
    final public function getDefaultMimeType(): string
    {
        return 'application/xml';
    }

    /**
     * {@inheritdoc}
     */
    final public function getFormat(): string
    {
        return 'xml';
    }

    /**
     * @throws Exception
     */
    public function open(): void
    {
        $this->xml = new SimpleXmlElementExtended('<?xml version="1.0" encoding="utf-8" ?><' . $this->rootTag . ' />');
    }

    /**
     * @param array<mixed> $data
     */
    public function write(array $data): void
    {
        /** @var SimpleXmlElementExtended $root */
        $root = $this->xml->addChild($this->rowTag);
        foreach ($data as $header => $value) {
            if (!is_array($value)) {
                if ($this->useCDATA) {
                    $root->addChildWithCDATA($header, $value);
                } else {
                    $root->addChild($header, htmlspecialchars($value, ENT_XML1 | ENT_COMPAT, 'UTF-8'));
                }
            } else {
                $this->addNodesFromArray($root->addChild($header), $value);
            }
        }
    }

    public function close(): void
    {
        $this->xml->asXML($this->filename);
    }

    /**
     * @param mixed $data
     * @param mixed $parent
     */
    protected function addNodesFromArray(mixed $parent, mixed $data): void
    {
        foreach ($data as $subKey => $subData) {
            if (is_string($subData)) {
                if ($this->useCDATA) {
                    $parent->addChildWithCDATA($subKey, $subData);
                } else {
                    $parent->addChild($subKey, htmlspecialchars($subData, ENT_XML1 | ENT_COMPAT, 'UTF-8'));
                }
            } else {
                $node = $parent->addChild($subKey);
                $this->addNodesFromArray($node, $subData);
            }
        }
    }
}
