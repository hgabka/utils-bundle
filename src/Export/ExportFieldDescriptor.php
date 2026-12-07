<?php

namespace Hgabka\UtilsBundle\Export;

use Hgabka\UtilsBundle\Helper\HgabkaUtils;
use InvalidArgumentException;
use Symfony\Contracts\Translation\TranslatorInterface;

class ExportFieldDescriptor
{
    /** @var array */
    protected $fields = [];

    /** @var TranslatorInterface */
    protected $translator;

    /** @var HgabkaUtils */
    protected $hgabkaUtils;

    protected $translateLabels = true;

    /**
     * ExportFieldDescriptor constructor.
     */
    public function __construct(TranslatorInterface $translator, HgabkaUtils $hgabkaUtils)
    {
        $this->translator = $translator;
        $this->hgabkaUtils = $hgabkaUtils;
    }

    public function setTranslateLabels(bool $translateLabels): self
    {
        $this->translateLabels = $translateLabels;

        return $this;
    }

    /**
     * @return $this
     */
    public function add($key, ?string $type = null, array $options = []): self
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

    public function remove($key): void
    {
        unset($this->fields[$key]);
    }

    /**
     * @return null|mixed
     */
    public function get($key)
    {
        if (empty($this->fields[$key])) {
            throw new InvalidArgumentException('Invalid export key: ' . $key);
        }

        return $this->fields[$key] ?? null;
    }

    public function setFieldOption($key, $option, $value): void
    {
        $field = $this->get($key);

        $field->setOption($option, $value);
    }

    public function setLabel($key, $label): void
    {
        $this->setFieldOption($key, 'label', $label);
    }

    public function reorder($keys): void
    {
        $newFields = [];
        foreach ($keys as $key) {
            $newFields[$key] = $this->get($key);
        }

        $this->fields = $newFields;
    }

    public function all(): array
    {
        return $this->fields;
    }

    public function clear(): void
    {
        $this->fields = [];
    }

    public function getSchemeAndHttpHost(): string
    {
        return $this->hgabkaUtils->getSchemeAndHttpHost();
    }
}
