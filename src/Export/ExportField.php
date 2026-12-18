<?php

namespace Hgabka\UtilsBundle\Export;

class ExportField
{
    /** @var array<mixed> */
    protected array $options = [];

    /**
     * ExportField constructor.
     *
     * @param array<string, mixed> $options
     */
    public function __construct(protected ?string $type = null, array $options = [])
    {
        $this->options = $options;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): self
    {
        $this->type = $type;

        return $this;
    }

    /**
     * @return array<mixed>
     */
    public function getOptions(): array
    {
        return $this->options;
    }

    /**
     * @param array<string, mixed> $options
     */
    public function setOptions(array $options): self
    {
        $this->options = $options;

        return $this;
    }

    /**
     * @return mixed
     */
    public function getOption(string $key): mixed
    {
        return $this->options[$key] ?? null;
    }

    /**
     * @param mixed $key
     * @param mixed $value
     */
    public function setOption(mixed $key, mixed $value): void
    {
        $this->options[$key] = $value;
    }

    /**
     * @return mixed
     */
    public function getLabel(): mixed
    {
        return $this->getOption('label');
    }
}
