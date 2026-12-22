<?php

namespace Hgabka\UtilsBundle\Export;

use Hgabka\UtilsBundle\Helper\HgabkaUtils;
use InvalidArgumentException;
use Symfony\Component\DependencyInjection\Exception\ServiceCircularReferenceException;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;
use Symfony\Contracts\Translation\TranslatorInterface;

class ExportFieldDescriptor
{
    /** @var array<mixed> */
    protected array $fields = [];

    protected bool $translateLabels = true;

    /**
     * ExportFieldDescriptor constructor.
     */
    public function __construct(protected TranslatorInterface $translator, protected HgabkaUtils $hgabkaUtils)
    {
    }

    public function setTranslateLabels(bool $translateLabels): self
    {
        $this->translateLabels = $translateLabels;

        return $this;
    }

    /**
     * @param mixed                $key
     * @param array<string, mixed> $options
     *
     * @throws InvalidArgumentException
     */
    public function add(mixed $key, ?string $type = null, array $options = []): self
    {
        if (!isset($options['label'])) {
            $options['label'] = 'label.export.' . str_replace('.', '_', $key);
        }

        if ($this->translateLabels) {
            if (!isset($options['translate_label']) || false !== $options['translate_label']) {
                $options['label'] = $this->translator->trans($options['label'], [], 'messages');
            }
        } else {
            if (true === ($options['translate_label'] ?? false)) {
                $options['label'] = $this->translator->trans($options['label'], [], 'messages');
            }
        }

        if (!isset($options['key'])) {
            $options['key'] = $key;
        }

        $this->fields[$key] = new ExportField($type ?? 'auto', $options);

        return $this;
    }

    /**
     * @param mixed $key
     */
    public function remove(mixed $key): void
    {
        unset($this->fields[$key]);
    }

    /**
     * @param mixed $key
     *
     * @throws InvalidArgumentException
     *
     * @return null|mixed
     */
    public function get(mixed $key)
    {
        if (empty($this->fields[$key])) {
            throw new InvalidArgumentException('Invalid export key: ' . $key);
        }

        return $this->fields[$key] ?? null;
    }

    /**
     * @param mixed $key
     * @param mixed $option
     * @param mixed $value
     *
     * @throws InvalidArgumentException
     */
    public function setFieldOption(mixed $key, mixed $option, mixed $value): void
    {
        $field = $this->get($key);

        $field->setOption($option, $value);
    }

    /**
     * @param mixed $key
     * @param mixed $label
     *
     * @throws InvalidArgumentException
     */
    public function setLabel(mixed $key, mixed $label): void
    {
        $this->setFieldOption($key, 'label', $label);
    }

    /**
     * @param mixed $keys
     *
     * @throws InvalidArgumentException
     */
    public function reorder(mixed $keys): void
    {
        $newFields = [];
        foreach ($keys as $key) {
            $newFields[$key] = $this->get($key);
        }

        $this->fields = $newFields;
    }

    /**
     * @return array<mixed>
     */
    public function all(): array
    {
        return $this->fields;
    }

    public function clear(): void
    {
        $this->fields = [];
    }

    /**
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     */
    public function getSchemeAndHttpHost(): string
    {
        return $this->hgabkaUtils->getSchemeAndHttpHost();
    }
}
