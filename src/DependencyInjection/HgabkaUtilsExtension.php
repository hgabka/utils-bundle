<?php

namespace Hgabka\UtilsBundle\DependencyInjection;

use Exception;
use Hgabka\UtilsBundle\Doctrine\Hydrator\ColumnHydrator;
use Hgabka\UtilsBundle\Doctrine\Hydrator\CountHydrator;
use Hgabka\UtilsBundle\Doctrine\Hydrator\IndexedHydrator;
use Hgabka\UtilsBundle\Doctrine\Hydrator\KeyValueHydrator;
use Hgabka\UtilsBundle\Doctrine\Type\AbstractEnumType;
use Hgabka\UtilsBundle\Doctrine\Type\EnumTypeInterface;
use Hgabka\UtilsBundle\Doctrine\Type\LongblobType;
use Hgabka\UtilsBundle\DQL\Cast;
use Hgabka\UtilsBundle\DQL\CharLength;
use Hgabka\UtilsBundle\DQL\Date;
use Hgabka\UtilsBundle\DQL\Day;
use Hgabka\UtilsBundle\DQL\First;
use Hgabka\UtilsBundle\DQL\Format;
use Hgabka\UtilsBundle\DQL\IfElse;
use Hgabka\UtilsBundle\DQL\IfNull;
use Hgabka\UtilsBundle\DQL\Instr;
use Hgabka\UtilsBundle\DQL\Left;
use Hgabka\UtilsBundle\DQL\Month;
use Hgabka\UtilsBundle\DQL\Rand;
use Hgabka\UtilsBundle\DQL\Regexp;
use Hgabka\UtilsBundle\DQL\Repeat;
use Hgabka\UtilsBundle\DQL\Round;
use Hgabka\UtilsBundle\DQL\Substr;
use Hgabka\UtilsBundle\DQL\Year;
use Hgabka\UtilsBundle\Form\Extension\LocalizedDatePickerExtension;
use Hgabka\UtilsBundle\Form\Extension\LocalizedDateTimePickerExtension;
use Hgabka\UtilsBundle\Helper\Menu\MenuBuilder;
use Sonata\Form\Type\DatePickerType;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\BadMethodCallException;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
use Symfony\Component\DependencyInjection\Exception\OutOfBoundsException;
use Symfony\Component\DependencyInjection\Exception\ParameterNotFoundException;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader;
use Symfony\Component\DependencyInjection\Reference;

/**
 * This is the class that loads and manages your bundle configuration.
 *
 * To learn more see {@link http://symfony.com/doc/current/cookbook/bundles/extension.html}
 */
class HgabkaUtilsExtension extends Extension implements PrependExtensionInterface, CompilerPassInterface
{
    protected string $formTypeTemplate = '@HgabkaUtils/Form/fields.html.twig';

    /**
     * {@inheritdoc}
     *
     * @throws Exception
     * @throws OutOfBoundsException
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        /** @var string $requiredLocalesParameter */
        $requiredLocalesParameter = $container->getParameter('requiredlocales');
        $requiredLocales = explode('|', $requiredLocalesParameter);
        $container->setParameter('hgabka_utils.available_locales', $requiredLocales);
        $container->setParameter('hgabka_utils.admin_locales', $requiredLocales);
        $container->setParameter('hgabka_utils.default_admin_locale', $container->getParameter('defaultlocale'));

        $container->setParameter('hgabka_utils.session_security.ip_check', false);
        $container->setParameter('hgabka_utils.session_security.user_agent_check', false);

        $container->setParameter('hgabka_utils.google_signin.enabled', false);
        $container->setParameter('hgabka_utils.google_signin.client_id', $config['google']['client_id'] ?? null);
        $container->setParameter('hgabka_utils.google_signin.client_secret', $config['google']['client_secret'] ?? null);
        $container->setParameter('hgabka_utils.google_api_key', $config['google']['api_key'] ?? null);
        $container->setParameter('hgabka_utils.google_signin.hosted_domains', []);

        $container->setParameter('hgabka_utils.backend_user_class', $config['backend_user_class']);
        $container->setParameter('hgabka_utils.public_access_role', $config['public_access_role']);
        $container->setParameter('hgabka_utils.admin_firewall_name', $config['admin_firewall_name']);

        $container->setParameter('hgabka_utils.recaptcha.site_key', $config['recaptcha']['site_key'] ?? null);
        $container->setParameter('hgabka_utils.recaptcha.secret', $config['recaptcha']['secret'] ?? null);

        $loader = new Loader\YamlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.yaml');
        if ($config['system_info']['enabled']) {
            SystemInfoRegistrar::register($container, $config['system_info']['disk_warning_percent'], $config['system_info']['role']);
        }

        if (class_exists(DatePickerType::class)) {
            foreach ([LocalizedDatePickerExtension::class, LocalizedDateTimePickerExtension::class] as $extension) {
                $container->register($extension, $extension)->addTag('form.type_extension');
            }
        }

        $recaptchaTypeDefinition = $container->getDefinition('hgabka_utils.form.recaptcha_type');
        $recaptchaTypeDefinition->replaceArgument(0, $config['recaptcha']['site_key'] ?? null);

        $invisibleRecaptchaTypeDefinition = $container->getDefinition('hgabka_utils.form.invisible_recaptcha_type');
        $invisibleRecaptchaTypeDefinition->replaceArgument(0, $config['recaptcha']['site_key'] ?? null);

        $recaptchaValidatorDefinition = $container->getDefinition('hgabka_utils.validator.recaptcha');
        $recaptchaValidatorDefinition->replaceArgument(2, $config['recaptcha']['secret'] ?? null);

        $googleDriveDownloaderDefinition = $container->getDefinition('hgabka_utils.google_drive_downloader');
        $googleDriveDownloaderDefinition->replaceArgument(1, $config['google']['api_key'] ?? null);
        $googleDriveDownloaderDefinition->replaceArgument(2, $config['google']['client_id'] ?? null);
        $googleDriveDownloaderDefinition->replaceArgument(3, $config['google']['client_secret'] ?? null);

        $container
            ->registerForAutoconfiguration(EnumTypeInterface::class)
            ->addTag('hg_utils.doctrine_enum_type')
        ;
    }

    /**
     * {@inheritdoc}
     *
     * @throws BadMethodCallException
     * @throws ParameterNotFoundException
     */
    public function prepend(ContainerBuilder $container): void
    {
        $configs = $container->getExtensionConfig($this->getAlias());
        $config = $this->processConfiguration(new Configuration(), $configs);
        $this->configureTwigBundle($container, $config);
        $this->configureDoctrineBundle($container);
        $this->configureEnabledLocales($container);
        $this->configureSonataDateTemplates($container);
    }

    /**
     * @throws InvalidArgumentException
     * @throws ParameterNotFoundException
     * @throws ServiceNotFoundException
     */
    public function process(ContainerBuilder $container): void
    {
        $keyValueHydrator = [KeyValueHydrator::HYDRATOR_NAME, KeyValueHydrator::class];
        $columnHydrator = [ColumnHydrator::HYDRATOR_NAME, ColumnHydrator::class];
        $countHydrator = [CountHydrator::HYDRATOR_NAME, CountHydrator::class];
        $indexedHydrator = [IndexedHydrator::HYDRATOR_NAME, IndexedHydrator::class];

        foreach ((array) $container->getParameter('doctrine.entity_managers') as $name => $serviceName) {
            $definition = $container->getDefinition('doctrine.orm.' . $name . '_configuration');
            $definition->addMethodCall('addCustomHydrationMode', $keyValueHydrator);
            $definition->addMethodCall('addCustomHydrationMode', $columnHydrator);
            $definition->addMethodCall('addCustomHydrationMode', $countHydrator);
            $definition->addMethodCall('addCustomHydrationMode', $indexedHydrator);
            $definition->addMethodCall('addCustomStringFunction', [Cast::FUNCTION_NAME, Cast::class]);
            $definition->addMethodCall('addCustomNumericFunction', [Rand::FUNCTION_NAME, Rand::class]);
            $definition->addMethodCall('addCustomStringFunction', [IfElse::FUNCTION_NAME, IfElse::class]);
            $definition->addMethodCall('addCustomStringFunction', [IfNull::FUNCTION_NAME, IfNull::class]);
            $definition->addMethodCall('addCustomStringFunction', [Repeat::FUNCTION_NAME, Repeat::class]);
            $definition->addMethodCall('addCustomStringFunction', [Instr::FUNCTION_NAME, Instr::class]);
            $definition->addMethodCall('addCustomStringFunction', [Date::FUNCTION_NAME, Date::class]);
            $definition->addMethodCall('addCustomNumericFunction', [Round::FUNCTION_NAME, Round::class]);
            $definition->addMethodCall('addCustomNumericFunction', [Format::FUNCTION_NAME, Format::class]);
            $definition->addMethodCall('addCustomStringFunction', [Regexp::FUNCTION_NAME, Regexp::class]);
            $definition->addMethodCall('addCustomStringFunction', [Substr::FUNCTION_NAME, Substr::class]);
            $definition->addMethodCall('addCustomStringFunction', [Left::FUNCTION_NAME, Left::class]);
            $definition->addMethodCall('addCustomStringFunction', [CharLength::FUNCTION_NAME, CharLength::class]);
            $definition->addMethodCall('addCustomStringFunction', [First::FUNCTION_NAME, First::class]);
            $definition->addMethodCall('addCustomStringFunction', [Year::FUNCTION_NAME, Year::class]);
            $definition->addMethodCall('addCustomStringFunction', [Month::FUNCTION_NAME, Month::class]);
            $definition->addMethodCall('addCustomStringFunction', [Day::FUNCTION_NAME, Day::class]);
        }

        $filterSets = (array) $container->getParameter('liip_imagine.filter_sets');
        $filterSets['hgabka_utils_slider_fill'] = [
            'quality' => 95,
            'format' => 'jpg',
            'filters' => [
                'hg_fill' => [
                    'size' => [600, 400],
                ],
            ],
        ];

        $container->setParameter('liip_imagine.filter_sets', $filterSets);

        if ($container->hasDefinition(MenuBuilder::class)) {
            $definition = $container->getDefinition(MenuBuilder::class);
            foreach ($container->findTaggedServiceIds('hgabka_utils.menu.adaptor') as $id => $attributes) {
                $priority = $attributes[0]['priority'] ?? 0;

                $definition->addMethodCall('addAdaptMenu', [new Reference($id), $priority]);
            }
        }

        $typesDefinition = [];
        if ($container->hasParameter('doctrine.dbal.connection_factory.types')) {
            $typesDefinition = (array) $container->getParameter('doctrine.dbal.connection_factory.types');
        }
        $taggedEnums = $container->findTaggedServiceIds('hg_utils.doctrine_enum_type');

        foreach (array_keys($taggedEnums) as $enumType) {
            if (is_a($enumType, AbstractEnumType::class, true)) {
                $typesDefinition[constant($enumType . '::NAME')] = ['class' => $enumType];
            }
        }
        $container->setParameter('doctrine.dbal.connection_factory.types', $typesDefinition);
    }

    /**
     * The dates of the lists and of the show pages of every admin in the common form.
     */
    protected function configureSonataDateTemplates(ContainerBuilder $container): void
    {
        if (!$container->hasExtension('sonata_doctrine_orm_admin')) {
            return;
        }

        $types = [];
        foreach (['list', 'show'] as $page) {
            foreach (['date' => 'date', 'datetime' => 'datetime'] as $type => $template) {
                $types[$page][$type] = '@HgabkaUtils/Admin/Field/' . $page . '_' . $template . '.html.twig';
            }
        }

        $container->prependExtensionConfig('sonata_doctrine_orm_admin', ['templates' => ['types' => $types]]);
    }

    /**
     * Registers the longblob type through DoctrineBundle: the static Type registry is deprecated since DBAL 4.6.
     */
    /**
     * The locales of the site ("requiredlocales") are the enabled locales of the framework, unless the application gives its own.
     *
     * @throws ParameterNotFoundException
     */
    protected function configureEnabledLocales(ContainerBuilder $container): void
    {
        if (!$container->hasExtension('framework') || !$container->hasParameter('requiredlocales')) {
            return;
        }

        foreach ($container->getExtensionConfig('framework') as $config) {
            if (array_key_exists('enabled_locales', $config)) {
                return;
            }
        }

        $locales = $container->getParameterBag()->resolveValue($container->getParameter('requiredlocales'));
        // a value of an environment variable is not known yet, the framework needs the list itself
        if (!is_string($locales) || str_contains($locales, '%') || str_starts_with($locales, 'env_')) {
            return;
        }

        $locales = array_values(array_filter(array_map(trim(...), explode('|', $locales))));
        if ([] !== $locales) {
            $container->prependExtensionConfig('framework', ['enabled_locales' => $locales]);
        }
    }

    protected function configureDoctrineBundle(ContainerBuilder $container): void
    {
        if (!$container->hasExtension('doctrine')) {
            return;
        }

        $connectionNames = [];
        foreach ($container->getExtensionConfig('doctrine') as $doctrineConfig) {
            $connectionNames += $doctrineConfig['dbal']['connections'] ?? [];
        }

        $mappingTypes = ['mapping_types' => ['longblob' => LongblobType::TYPE]];
        $dbal = ['types' => [LongblobType::TYPE => LongblobType::class]];

        // The top level shorthand would create a "default" connection next to the named ones.
        if (empty($connectionNames)) {
            $dbal += $mappingTypes;
        } else {
            $dbal['connections'] = array_fill_keys(array_keys($connectionNames), $mappingTypes);
        }

        $container->prependExtensionConfig('doctrine', ['dbal' => $dbal]);
    }

    /**
     * @param array<string, mixed> $config
     */
    protected function configureTwigBundle(ContainerBuilder $container, array $config): void
    {
        if ($container->hasExtension('twig')) {
            $container->prependExtensionConfig(
                'twig',
                [
                    'form_themes' => [$this->formTypeTemplate],
                    'globals' => [
                        'recaptcha_sitekey' => $config['recaptcha']['site_key'],
                        'recaptcha_secret' => $config['recaptcha']['secret'],
                    ],
                ]
            );
        }
    }
}
