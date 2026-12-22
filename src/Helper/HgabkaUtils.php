<?php

namespace Hgabka\UtilsBundle\Helper;

use DateInterval;
use DateMalformedIntervalStringException;
use DatePeriod;
use DateTime;
use DateTimeInterface;
use DateTimeZone;
use Doctrine\ORM\EntityManager;
use Doctrine\Persistence\ManagerRegistry;
use Exception;
use Hgabka\UtilsBundle\Helper\Number\RomanHelper;
use Hgabka\UtilsBundle\Util\HtmlToText;
use InvalidArgumentException;
use Locale;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Exception\ParameterNotFoundException;
use Symfony\Component\DependencyInjection\Exception\ServiceCircularReferenceException;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;
use Symfony\Component\HttpFoundation\Exception\SessionNotFoundException;
use Symfony\Component\HttpFoundation\Exception\SuspiciousOperationException;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\HttpKernel\EventListener\AbstractSessionListener;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Polyfill\Intl\Icu\Exception\MethodNotImplementedException;
use Traversable;

use function array_key_exists;
use function assert;
use function chr;
use function count;
use function function_exists;
use function in_array;
use function is_array;
use function is_callable;
use function is_object;
use function is_string;
use function ord;
use function strlen;

use const CURLOPT_POST;
use const CURLOPT_POSTFIELDS;
use const CURLOPT_RETURNTRANSFER;
use const CURLOPT_URL;
use const DIRECTORY_SEPARATOR;
use const ENT_COMPAT;
use const ENT_NOQUOTES;
use const ENT_XML1;
use const PATH_SEPARATOR;
use const T_COMMENT;
use const T_DOC_COMMENT;

readonly class HgabkaUtils
{
    /**
     * KumaUtils constructor.
     */
    public function __construct(protected ContainerInterface $container)
    {
    }

    /**
     * @throws ParameterNotFoundException
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     */
    public function getCurrentLocale(?string $baseLocale = null): ?string
    {
        $availableLocales = $this->getAvailableLocales();

        if (!empty($baseLocale) && in_array($baseLocale, $availableLocales, true)) {
            return $baseLocale;
        }

        $request = $this->getRequestStack()->getCurrentRequest();

        $locale = $request ? $request->getLocale() : null;

        if (!empty($locale) && in_array($locale, $availableLocales, true)) {
            return $locale;
        }

        return $baseLocale ?? $this->stringParameter('defaultlocale');
    }

    /**
     * @throws ParameterNotFoundException
     *
     * @return list<string>
     */
    public function getAvailableLocales(): array
    {
        return explode('|', $this->stringParameter('requiredlocales'));
    }

    /**
     * @throws ParameterNotFoundException
     * @throws SessionNotFoundException
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     */
    public function getAdminLocale(): string
    {
        return $this->getSession()->get('hgabka_utils.admin_locale', $this->stringParameter('hgabka_utils.default_admin_locale'));
    }

    /**
     * @throws ParameterNotFoundException
     * @throws SessionNotFoundException
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     */
    public function setAdminLocale(?string $adminLocale): void
    {
        if (in_array($adminLocale, (array) $this->container->getParameter('hgabka_utils.admin_locales'), true)) {
            $this->getSession()->set('hgabka_utils.admin_locale', $adminLocale);
        }
    }

    /**
     * @throws MethodNotImplementedException
     * @throws ParameterNotFoundException
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     *
     * @return array<mixed>
     */
    public function getLocaleChoices(): array
    {
        $locales = $this->getAvailableLocales();

        $result = [];
        foreach ($locales as $locale) {
            $result[$locale] = $this->getIntlLocale($locale);
        }

        return $result;
    }

    /**
     * @throws ParameterNotFoundException
     */
    public function getDefaultLocale(): string
    {
        return $this->stringParameter('defaultlocale');
    }

    /**
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     */
    public function getMasterRequest(): ?Request
    {
        return $this->getRequestStack()->getMainRequest();
    }

    /**
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     */
    public function getRequestStack(): RequestStack
    {
        $requestStack = $this->container->get('request_stack');
        assert($requestStack instanceof RequestStack);

        return $requestStack;
    }

    /**
     * @throws ParameterNotFoundException
     */
    public function getProjectDir(): string
    {
        return $this->stringParameter('kernel.project_dir');
    }

    /**
     * @throws ParameterNotFoundException
     */
    public function getWebDir(): string
    {
        return $this->stringParameter('kernel.project_dir') . '/web';
    }

    /**
     * @param array<mixed> $replace
     */
    public function slugify(?string $text, string $default = '', array $replace = ["'"], string $delimiter = '-'): string
    {
        $slugifier = new Slugifier();

        return $slugifier->slugify($text, $default, $replace, $delimiter);
    }

    /**
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     *
     * @return array<string, mixed> the fields of the entity, the associations (up to $maxLevel deep) as nested arrays
     */
    public function entityToArray(?object $entity, int $maxLevel = 2, int $currentLevel = 0): array
    {
        if ($currentLevel > $maxLevel || empty($entity)) {
            return [];
        }
        /** @var ManagerRegistry $doctrine */
        $doctrine = $this->container->get('doctrine');

        /** @var EntityManager $em */
        $em = $doctrine->getManager();
        $md = $em->getClassMetadata($entity::class);

        $result = [];
        foreach ($md->getFieldNames() as $field) {
            $result[$field] = $md->getFieldValue($entity, $field);
        }
        if ($currentLevel < $maxLevel) {
            foreach ($md->getAssociationMappings() as $field => $data) {
                $mapping = $md->getFieldValue($entity, $field);
                if ($mapping instanceof Traversable) {
                    $result[$field] = [];
                    foreach ($mapping as $ent) {
                        $result[$field][] = $this->entityToArray($ent, $maxLevel, $currentLevel + 1);
                    }
                } else {
                    $result[$field] = $this->entityToArray($mapping, $maxLevel, $currentLevel + 1);
                }
            }
        }

        return $result;
    }

    /**
     * Sets the entity's properties from the array through their setters (the keys without a setter are ignored).
     *
     * @template T of object
     *
     * @param T                    $entity
     * @param array<string, mixed> $array
     *
     * @return T the same entity
     */
    public function entityFromArray(object $entity, array $array): object
    {
        foreach ($array as $key => $value) {
            $method = 'set' . ucfirst($key);
            if (method_exists($entity, $method)) {
                $entity->$method($value);
            }
        }

        return $entity;
    }

    /**
     * Returns subject replaced with regular expression matchs.
     *
     * @param array<string, string> $replacePairs array of search => replace pairs
     *
     * @throws InvalidArgumentException
     */
    public function pregtr(string $search, array $replacePairs): string
    {
        foreach ($replacePairs as $pattern => $replacement) {
            if (preg_match('/(.*)e$/', $pattern, $matches)) {
                $pattern = $matches[1];
                $search = preg_replace_callback($pattern, static function (array $matches) use ($replacement) {
                    preg_match("/('::'\.)?([a-z]*)\('\\\\([0-9]{1})'\)/", $replacement, $match);
                    $function = $match[2] ?? '';
                    if (!is_callable($function)) {
                        throw new InvalidArgumentException(sprintf('The replacement function "%s" does not exist', $function));
                    }

                    return ('' === ($match[1] ?? '') ? '' : '::') . $function($matches[(int) ($match[3] ?? 0)]);
                }, $search);
            } else {
                $search = preg_replace($pattern, $replacement, $search);
            }
        }

        return $search;
    }

    /**
     * Returns a camelized string from a lower case and underscored string by replaceing slash with
     * double-colon and upper-casing each letter preceded by an underscore.
     *
     * @param string $lower_case_and_underscored_word string to camelize
     *
     * @throws InvalidArgumentException
     *
     * @return string camelized string
     */
    public function camelize(string $lower_case_and_underscored_word): string
    {
        return $this->pregtr($lower_case_and_underscored_word, ['#/(.?)#e' => "'::'.strtoupper('\\1')", '/(^|_|-)+(.)/e' => "strtoupper('\\2')"]);
    }

    /**
     * Returns the underscore-syntaxed version of the CamelCased string (null gives an empty string).
     *
     * @throws InvalidArgumentException
     */
    public function underscore(?string $camel_cased_word): string
    {
        $tmp = $camel_cased_word;
        $tmp = str_replace('::', '/', $tmp);
        $tmp = $this->pregtr($tmp, [
            '/([A-Z]+)([A-Z][a-z])/' => '\\1_\\2',
            '/([a-z\d])([A-Z])/' => '\\1_\\2',
        ]);

        return strtolower($tmp);
    }

    /**
     * Returns classname::module with classname:: stripped off.
     *
     * @param string $class_name_in_module classname and module pair
     *
     * @return null|string module name
     */
    public function demodulize(string $class_name_in_module): ?string
    {
        return preg_replace('/^.*::/', '', $class_name_in_module);
    }

    /**
     * Returns classname in underscored form, with "_id" tacked on at the end.
     * This is for use in dealing with foreign keys in the database.
     *
     * @throws InvalidArgumentException
     */
    public function foreign_key(string $class_name, bool $separate_with_underscore = true): string
    {
        return $this->underscore($this->demodulize($class_name)) . ($separate_with_underscore ? '_id' : 'id');
    }

    /**
     * Returns corresponding table name for given classname.
     *
     * @param string $class_name name of class to get database table name for
     *
     * @throws InvalidArgumentException
     *
     * @return string name of the databse table for given class
     */
    public function tableize(string $class_name): string
    {
        return $this->underscore($class_name);
    }

    /**
     * Returns model class name for given database table.
     *
     * @throws InvalidArgumentException
     *
     * @return string classified table name
     */
    public function classify(string $table_name): string
    {
        return $this->camelize($table_name);
    }

    /**
     * Returns a human-readable string from a lower case and underscored word by replacing underscores
     * with a space, and by upper-casing the initial characters.
     *
     * @param string $lower_case_and_underscored_word string to make more readable
     *
     * @return string human-readable string
     */
    public function humanize(string $lower_case_and_underscored_word): string
    {
        if (str_ends_with($lower_case_and_underscored_word, '_id')) {
            $lower_case_and_underscored_word = substr($lower_case_and_underscored_word, 0, -3);
        }

        return ucfirst(str_replace('_', ' ', $lower_case_and_underscored_word));
    }

    /**
     * Adds a path to the PHP include_path setting.
     *
     * @param string $position Either 'front' or 'back'
     *
     * @throws InvalidArgumentException
     *
     * @return false|string The old include path (false on failure)
     */
    public function addIncludePath(string $path, string $position = 'front'): string|false
    {
        $paths = explode(PATH_SEPARATOR, get_include_path());

        // remove what's already in the include_path
        if (false !== $key = array_search(realpath($path), array_map('realpath', $paths), true)) {
            unset($paths[$key]);
        }

        switch ($position) {
            case 'front':
                array_unshift($paths, $path);

                break;
            case 'back':
                $paths[] = $path;

                break;
            default:
                throw new InvalidArgumentException(sprintf('Unrecognized position: "%s"', $position));
        }

        return set_include_path(implode(PATH_SEPARATOR, $paths));
    }

    /**
     * Converts UTF-8 strings to a different encoding. NB. The result may not have been encoded if iconv fails.
     *
     * This file comes from Prado (BSD License)
     *
     * @param string $string the UTF-8 string for conversion
     * @param string $to     new encoding
     *
     * @return string encoded string
     */
    public function I18N_toEncoding(string $string, string $to): string
    {
        $to = strtoupper($to);
        if ('UTF-8' !== $to) {
            $s = iconv('UTF-8', $to, $string);

            return false !== $s ? $s : $string;
        }

        return $string;
    }

    /**
     * Converts strings to UTF-8 via iconv. NB, the result may not by UTF-8 if the conversion failed.
     *
     * This file comes from Prado (BSD License)
     *
     * @param string $string string to convert to UTF-8
     * @param string $from   current encoding
     *
     * @return string UTF-8 encoded string, original string if iconv failed
     */
    public function I18N_toUTF8(string $string, string $from): string
    {
        $from = strtoupper($from);
        if ('UTF-8' !== $from) {
            $s = iconv($from, 'UTF-8', $string);  // to UTF-8

            return false !== $s ? $s : $string; // it could return false
        }

        return $string;
    }

    /**
     * Get path to php cli.
     *
     * @throws Exception If no php cli found
     */
    public function getPhpCli(): string
    {
        $path = getenv('PATH') ?: getenv('Path') ?: '';
        $suffixes = DIRECTORY_SEPARATOR === '\\' ? (getenv('PATHEXT') ? explode(PATH_SEPARATOR, (string) getenv('PATHEXT')) : ['.exe', '.bat', '.cmd', '.com']) : [''];

        $candidates = [];
        foreach (['php5', 'php'] as $phpCli) {
            foreach ($suffixes as $suffix) {
                foreach (explode(PATH_SEPARATOR, $path) as $dir) {
                    $candidates[] = $dir . DIRECTORY_SEPARATOR . $phpCli . $suffix;
                }
            }
        }

        return array_find($candidates, static fn (string $file): bool => is_file($file) && is_executable($file))
            ?? throw new Exception('Unable to find PHP executable.');
    }

    /**
     * Returns an array value for a path (a name like "a[b][c]" addresses nested arrays).
     *
     * @param array<array-key, mixed> $values  The values to search
     * @param mixed                   $default Returned when the path is not found
     */
    public function getArrayValueForPath(array $values, string $name, mixed $default = null): mixed
    {
        if (false === $offset = strpos($name, '[')) {
            return $values[$name] ?? $default;
        }

        if (!isset($values[substr($name, 0, $offset)])) {
            return $default;
        }

        $array = $values[substr($name, 0, $offset)];

        while (false !== $pos = strpos($name, '[', (int) $offset)) {
            $end = strpos($name, ']', $pos);
            if ($end === $pos + 1) {
                // reached a []
                if (!is_array($array)) {
                    return $default;
                }

                break;
            } elseif (!isset($array[substr($name, $pos + 1, $end - $pos - 1)])) {
                return $default;
            } elseif (is_array($array)) {
                $array = $array[substr($name, $pos + 1, $end - $pos - 1)];
                $offset = $end;
            } else {
                return $default;
            }
        }

        return $array;
    }

    /**
     * Checks if a string is an utf8.
     *
     * Yi Stone Li<yili@yahoo-inc.com>
     * Copyright (c) 2007 Yahoo! Inc. All rights reserved.
     * Licensed under the BSD open source license
     *
     * @return bool true if $string is valid UTF-8 and false otherwise
     */
    public function isUTF8(string $string): bool
    {
        for ($idx = 0, $strlen = strlen($string); $idx < $strlen; ++$idx) {
            $byte = ord($string[$idx]);

            if ($byte & 0x80) {
                if (0xC0 === ($byte & 0xE0)) {
                    // 2 byte char
                    $bytes_remaining = 1;
                } elseif (0xE0 === ($byte & 0xF0)) {
                    // 3 byte char
                    $bytes_remaining = 2;
                } elseif (0xF0 === ($byte & 0xF8)) {
                    // 4 byte char
                    $bytes_remaining = 3;
                } else {
                    return false;
                }

                if ($idx + $bytes_remaining >= $strlen) {
                    return false;
                }

                while ($bytes_remaining--) {
                    if (0x80 !== (ord($string[++$idx]) & 0xC0)) {
                        return false;
                    }
                }
            }
        }

        return true;
    }

    /**
     * Checks if array values are empty.
     *
     * @param array<mixed> $array the array to check
     *
     * @return bool true if empty, otherwise false
     */
    public function isArrayValuesEmpty(array $array): bool
    {
        static $isEmpty = true;
        foreach ($array as $value) {
            $isEmpty = (is_array($value)) ? $this->isArrayValuesEmpty($value) : ('' === $value);
            if (!$isEmpty) {
                break;
            }
        }

        return $isEmpty;
    }

    // code from php at moechofe dot com (array_merge comment on php.net)
    /*
     * array arrayDeepMerge ( array array1 [, array array2 [, array ...]] )
     *
     * Like array_merge
     *
     *  arrayDeepMerge() merges the elements of one or more arrays together so
     * that the values of one are appended to the end of the previous one. It
     * returns the resulting array.
     *  If the input arrays have the same string keys, then the later value for
     * that key will overwrite the previous one. If, however, the arrays contain
     * numeric keys, the later value will not overwrite the original value, but
     * will be appended.
     *  If only one array is given and the array is numerically indexed, the keys
     * get reindexed in a continuous way.
     *
     * Different from array_merge
     *  If string keys have arrays for values, these arrays will merge recursively.
     */
    public function arrayDeepMerge(mixed ...$args): mixed
    {
        return match (count($args)) {
            0 => false,
            1 => $args[0],
            2 => $this->mergeTwoDeep($args[0], $args[1]),
            default => $this->arrayDeepMerge($this->mergeTwoDeep($args[0], $args[1]), ...array_slice($args, 2)),
        };
    }

    /**
     * Strip slashes recursively from array.
     *
     * @param array<mixed> $value the value to strip
     *
     * @return array<mixed>|string clean value with slashes stripped
     */
    public function stripslashesDeep(array|string $value): array|string
    {
        return is_array($value) ? array_map($this->stripslashesDeep(...), $value) : stripslashes($value);
    }

    /**
     * Strips comments from php source code.
     *
     * @param string $source PHP source code
     *
     * @return string comment free source code
     */
    public function stripComments(string $source): string
    {
        if (!function_exists('token_get_all')) {
            return $source;
        }

        $ignore = [T_COMMENT => true, T_DOC_COMMENT => true];
        $output = '';

        foreach (token_get_all($source) as $token) {
            // array
            if (isset($token[1])) {
                // no action on comments
                if (!isset($ignore[$token[0]])) {
                    // anything else -> output "as is"
                    $output .= $token[1];
                }
            } else {
                // simple 1-character token
                $output .= $token;
            }
        }

        return $output;
    }

    /**
     * Determine if a filesystem path is absolute.
     */
    public function isPathAbsolute(string $path): bool
    {
        if ('/' === $path[0] || '\\' === $path[0]
            || (
                strlen($path) > 3 && ctype_alpha($path[0])
                && ':' === $path[1]
                && ('\\' === $path[2] || '/' === $path[2])
            )
        ) {
            return true;
        }

        return false;
    }

    /**
     * Clear all files and directories corresponding to a glob pattern.
     *
     * @param string $pattern an absolute filesystem pattern
     */
    public function clearGlob(string $pattern): void
    {
        if (false === $files = glob($pattern)) {
            return;
        }

        // order is important when removing directories
        sort($files);

        foreach ($files as $file) {
            if (is_dir($file)) {
                // delete directory
                $this->clearDirectory($file);
            } else {
                // delete file
                unlink($file);
            }
        }
    }

    /**
     * Clear all files in a given directory.
     *
     * @param string $directory an absolute filesystem path to a directory
     */
    public function clearDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        // open a file point to the cache dir
        $fp = opendir($directory);
        if (false === $fp) {
            return;
        }

        // ignore names
        $ignore = ['.', '..', 'CVS', '.svn'];

        while (false !== ($file = readdir($fp))) {
            if (!in_array($file, $ignore, true)) {
                if (is_link($directory . '/' . $file)) {
                    // delete symlink
                    unlink($directory . '/' . $file);
                } elseif (is_dir($directory . '/' . $file)) {
                    // recurse through directory
                    $this->clearDirectory($directory . '/' . $file);

                    // delete the directory
                    rmdir($directory . '/' . $file);
                } else {
                    // delete the file
                    unlink($directory . '/' . $file);
                }
            }
        }

        // close file pointer
        closedir($fp);
    }

    /**
     * Extract the class or interface name from filename.
     *
     * @return null|string a class or interface name, if one can be extracted, otherwise null
     */
    public function extractClassName(string $filename): ?string
    {
        $retval = null;

        if ($this->isPathAbsolute($filename)) {
            $filename = basename($filename);
        }

        $pattern = '/(.*?)\.(class|interface)\.php/i';

        if (preg_match($pattern, $filename, $match)) {
            $retval = $match[1];
        }

        return $retval;
    }

    public function isRomanNumber(string $roman): bool
    {
        return new RomanHelper()->validate($roman);
    }

    // Conversion: Roman Numeral to Integer
    public function Roman2Int(string $roman): int|false
    {
        return new RomanHelper()->parse($roman);
    }

    // Conversion: Integer to Roman Numeral
    public function Int2Roman(int $integer): string
    {
        return new RomanHelper()->convert($integer);
    }

    public function isSlug(string $slug): bool
    {
        return preg_match('|^[a-zA-Z0-9_-]+$|', $slug) && strlen($slug) >= 3;
    }

    public function mbUcfirst(string $str, string $encoding = 'UTF-8', bool $lower_str_end = false): string
    {
        $first_letter = mb_strtoupper(mb_substr($str, 0, 1, $encoding), $encoding);
        $str_end = mb_substr($str, 1, mb_strlen($str, $encoding), $encoding);

        return $first_letter . ($lower_str_end ? mb_strtolower($str_end, $encoding) : $str_end);
    }

    /**
     * Removes the line breaks of a string; anything else is returned as it is.
     */
    public function stripNewlines(mixed $string): mixed
    {
        if (!is_string($string)) {
            return $string;
        }

        return str_replace(["\r", "\n"], [], $string);
    }

    public function num2text(float|int|string $nsz): string
    {
        $hatv = [
            '',
            'ezer',
            'millió',
            'milliárd',
            'billió',
            'billiárd',
            'trillió',
            'trilliárd',
            'kvadrillió',
            'kvadrilliárd',
            'kvintillió',
            'kvintilliárd',
            'szextillió',
            'szextilliárd',
            'szeptillió',
            'szeptilliárd',
            'oktillió',
            'oktilliárd',
            'nonillió',
            'nonilliárd',
            'decillió',
            'decilliárd',
            'centillió',
        ];

        $tizesek = ['', '', 'harminc', 'negyven', 'ötven', 'hatvan', 'hetven', 'nyolcvan', 'kilencven'];
        $szamok = ['egy', 'kettő', 'három', 'négy', 'öt', 'hat', 'hét', 'nyolc', 'kilenc'];

        $tsz = '';
        $ej = ($nsz < 0 ? '- ' : '');
        $sz = trim('' . floor(abs((float) $nsz)));
        $hj = 0;
        if ('0' === $sz) {
            $tsz = 'nulla';
        } else {
            while ($sz > '') {
                ++$hj;
                $t = '';
                $wsz = substr('00' . substr($sz, -3), -3);
                $tizesek[0] = ('0' === $wsz[2] ? 'tíz' : 'tizen');
                $tizesek[1] = ('0' === $wsz[2] ? 'húsz' : 'huszon');
                /** @var int<0, 9> $c */
                $c = (int) $wsz[0];
                if ($c > 0) {
                    $t = $szamok[$c - 1] . 'száz';
                }
                /** @var int<0, 9> $c */
                $c = (int) $wsz[1];
                if ($c > 0) {
                    $t .= $tizesek[$c - 1];
                }
                /** @var int<0, 9> $c */
                $c = (int) $wsz[2];
                if ($c > 0) {
                    $t .= $szamok[$c - 1];
                }
                //        $tsz=($t?$t.$hatv[$hj-1]:'').($tsz==''?'':'-').$tsz;
                $tsz = ($t ? $t . $hatv[$hj - 1] : '') . ('' === $tsz ? '' : ($nsz > 2000 ? '-' : '')) . $tsz;
                $sz = substr($sz, 0, -3);
            }
        }

        return ucfirst($ej . $tsz);
    }

    /**
     * @return array<mixed>
     */
    public function getKozteruletJellegek(): array
    {
        return [
            'utca',
            'út',
            'útja',
            'tér',
            'tere',
            'körtér',
            'körút',
            'köz',
            'határút',
            'sétány',
            'körönd',
            'árok',
            'átjáró',
            'dűlősor',
            'dűlőút',
            'erdősor',
            'fasor',
            'forduló',
            'gát',
            'határsor',
            'híd',
            'kert',
            'lakótelep',
            'lejáró',
            'lejtő',
            'lépcső',
            'liget',
            'mélyút',
            'orom',
            'országút',
            'ösvény',
            'park',
            'part',
            'pincesor',
            'rakpart',
            'sétaút',
            'sor',
            'sugárút',
            'turistaút',
            'udvar',
            'üdülőpart',
        ];
    }

    /**
     * @param array<mixed> $text
     *
     * @return array<mixed>
     */
    public function removeAccents(array|string $text): array|string
    {
        return str_replace(
            ['Á', 'É', 'Í', 'Ó', 'Ö', 'Ő', 'Ú', 'Ü', 'Ű', 'á', 'é', 'í', 'ó', 'ö', 'ő', 'ú', 'ü', 'ű'],
            ['A', 'E', 'I', 'O', 'O', 'O', 'U', 'U', 'U', 'a', 'e', 'i', 'o', 'o', 'o', 'u', 'u', 'u'],
            $text,
        );
    }

    /**
     * @param array<mixed> $string
     *
     * @return array<mixed>
     */
    public function xmlEscape(array|string $string): array|string
    {
        return str_replace(['&', '<', '>', '\'', '"'], ['&amp;', '&lt;', '&gt;', '&apos;', '&quot;'], $string);
    }

    /**
     *  Egy tömb permutációja.
     *
     * @param array<mixed> $return
     * @param array<mixed> $items
     * @param array<mixed> $perms
     *
     * @return array<mixed>
     */
    public function permuteUnique(array $items, array $perms = [], array &$return = []): ?array
    {
        if (empty($items)) {
            $return[] = $perms;
        } else {
            sort($items);
            $prev = false;
            for ($i = count($items) - 1; $i >= 0; --$i) {
                $newitems = $items;
                $arr = array_splice($newitems, $i, 1);
                $tmp = $arr[0];
                if ($tmp !== $prev) {
                    $prev = $tmp;
                    $newperms = $perms;
                    array_unshift($newperms, $tmp);
                    $this->permuteUnique($newitems, $newperms, $return);
                }
            }

            return $return;
        }

        return null;
    }

    /**
     * DatePeriod hívás shortcut. Két dátum között visszaadja az összes, $interval paraméternek megfelelő dátumot.
     * Ha a végdátum 00:00:00 időpontot tartalmaz akkor nem lesz benne az eredményben, egyébként igen.
     *
     * @param bool $returnArray Tömbben adja vissza a dátumokat?
     *
     * @throws DateMalformedIntervalStringException
     * @throws Exception
     *
     * @return array<mixed>|DatePeriod<DateTimeInterface, null|DateTimeInterface, null|int>
     */
    public function getDatePeriod(DateTimeInterface|int|string $from, DateTimeInterface|int|string $to, ?string $interval = null, bool $returnArray = false, ?int $intervalOptions = null): DatePeriod|array
    {
        $period = new DatePeriod(
            $this->createDateTime($from),
            new DateInterval($interval ?: 'P1D'),
            $this->createDateTime($to),
            $intervalOptions ?? 0,
        );

        if ($returnArray) {
            $ret = [];
            foreach ($period as $dt) {
                $ret[] = $dt->format('Y-m-d');
            }
            $period = $ret;
        }

        return $period;
    }

    /**
     * @throws Exception
     */
    public function getDateDiff(DateTimeInterface|int|string $from, DateTimeInterface|int|string $to, ?string $format = null): int|string
    {
        $from = $this->createDateTime($from);
        $to = $this->createDateTime($to);

        $interval = $from->diff($to);

        if (empty($format)) {
            return $interval->days;
        }

        return $interval->format($format);
    }

    /**
     * Css osztályok összefésülése, főleg generátorhoz.
     *
     * @param array<mixed> $currentClass
     * @param array<mixed> $newClasses
     *
     * @return array<mixed>
     */
    public function mergeClasses(array|string $currentClass, array|string|null $newClasses, bool $returnAsString = false): string|array
    {
        if (!is_array($currentClass)) {
            $currentClass = array_filter(array_map('trim', explode(' ', $currentClass)));
        }

        if (!empty($newClasses)) {
            if (!is_array($newClasses)) {
                $newClasses = array_filter(array_map('trim', explode(' ', $newClasses)));
            }

            foreach ($newClasses as $class) {
                $this->replaceClass($currentClass, $class);
            }
        }

        $currentClass = array_unique($currentClass);

        return $returnAsString ? implode(' ', $currentClass) : $currentClass;
    }

    /**
     * Bootstrap osztályok cserélése. Ha pl btn-primary van egy gombon és btn-default-ra akarjuk
     * cserélni, akkor ez leveszi a primaryt előbb.
     *
     * @param array<mixed> $classes
     *
     * @return array<mixed>
     */
    public function replaceClass(array &$classes, string $newClass): array
    {
        $sizes = [
            'xs',
            'sm',
            'md',
            'lg',
        ];
        $sizesStackedRegexp = '(?P<size>' . implode('|', $sizes) . ')'; // ha minden méretből lehet egy
        $sizesRegexp = '(' . implode('|', $sizes) . ')'; // ha csak egy féle méret lehet

        $states = [
            'default',
            'primary',
            'success',
            'info',
            'warning',
            'danger',
            'link',
            'muted',
        ];
        $statesRegexp = '(' . implode('|', $states) . ')';

        $map = [
            'glyphicon-.+',
            'col-' . $sizesStackedRegexp . '-\d+',
            'col-' . $sizesStackedRegexp . '-push-\d+',
            'col-' . $sizesStackedRegexp . '-pull-\d+',
            'col-' . $sizesStackedRegexp . '-offset-\d+',
            'btn-' . $sizesRegexp,
            'btn-' . $statesRegexp,
            'btn-group-' . $sizesRegexp,
            'bg-' . $statesRegexp,
            'text-' . $statesRegexp,
            'hidden-' . $sizesStackedRegexp,
            'visible-' . $sizesStackedRegexp . '-block',
            'visible-' . $sizesStackedRegexp . '-inline',
            'visible-' . $sizesStackedRegexp . '-inline-block',
            'well-' . $sizesRegexp,
            'panel-' . $statesRegexp,
            'alert-' . $statesRegexp,
            'label-' . $statesRegexp,
            'pull-(left|right)',
        ];

        foreach ($map as $regexp) {
            $matches = [];
            $pattern = '/^' . $regexp . '$/';
            if (preg_match($pattern, $newClass, $matches)) {
                foreach ($classes as $idx => $cls) {
                    $submatches = [];
                    if (preg_match($pattern, $cls, $submatches)) {
                        if (isset($matches['size'])) {
                            $unset = $matches['size'] === ($submatches['size'] ?? null);
                        } else {
                            $unset = true;
                        }

                        if ($unset) {
                            unset($classes[$idx]);
                        }
                    }
                }
            }
        }

        $classes[] = $newClass;

        return $classes;
    }

    /**
     * DateTime készítése egy bejövő dátumból vagy timestampból (egész szám vagy számjegyekből álló szöveg).
     *
     * @throws Exception
     */
    public function createDateTime(DateTimeInterface|int|string|null $date, bool $throwOnError = false): ?DateTime
    {
        if ($date instanceof DateTimeInterface && !($date instanceof DateTime)) {
            // an immutable date (the entities hand out DateTimeImmutable) becomes a DateTime
            return DateTime::createFromInterface($date);
        }

        if (null !== $date && !($date instanceof DateTime)) {
            try {
                if (ctype_digit((string) $date)) {
                    $dt = new DateTime();
                    $dt->setTimestamp((int) $date);

                    $date = $dt;
                } else {
                    $date = new DateTime((string) $date);
                }
            } catch (Exception $e) {
                if ($throwOnError) {
                    throw $e;
                }

                $date = null;
            }
        }

        return $date;
    }

    /**
     * Egy tömb minden eleme elé rak egy szöveget.
     *
     * @param array<mixed> $choices
     *
     * @return array<mixed>
     */
    public function prefixArrayElements(array $choices, string $prefix): array
    {
        $data = [];
        foreach ($choices as $choice) {
            $data[$choice] = $prefix . $choice;
        }

        return $data;
    }

    public function htmlToText(string $html): ?string
    {
        return preg_replace("/\n\s+/", "\n", rtrim(html_entity_decode(strip_tags($html))));
    }

    public function truncateToNearestWord(string $text, int $length, string $encoding = 'UTF-8'): string
    {
        if (mb_strlen($text, $encoding) <= $length) {
            return $text;
        }

        $newtext = mb_substr($text, 0, $length, $encoding);

        if (' ' === mb_substr($text, mb_strlen($newtext, $encoding) - 1, 1, $encoding)) {
            return rtrim($newtext);
        }

        if (',' === mb_substr($text, mb_strlen($newtext, $encoding) - 1, 1, $encoding)) {
            return rtrim($newtext, ', ');
        }

        $newtext = rtrim($newtext);

        for ($i = mb_strlen($newtext, $encoding) - 1; $i >= 0; --$i) {
            if (' ' === mb_substr($newtext, $i, 1, $encoding) || ',' === mb_substr($newtext, $i, 1, $encoding)) {
                return mb_substr($newtext, 0, $i, $encoding);
            }
        }

        return $newtext;
    }

    public function convertToMetaText(?string $text): bool|string
    {
        return empty($text) ? false : trim((string) preg_replace('/\s\s+/', ' ', str_replace("\n", ' ', strip_tags(html_entity_decode(str_replace(['<br />', '<br>'], ' ', $text), ENT_NOQUOTES, 'utf-8')))));
    }

    /**
     * Szövegek rövidítése.
     *
     * @param int  $max         Hány karakternél vágjuk le?
     * @param bool $addEllipsis ... hozzáadása a végéhez, ha rövidítés történt?
     */
    public function shortenText(string $text, int $max = 100, bool $addEllipsis = false): string
    {
        $len = mb_strlen($text, 'UTF-8');
        if ($len > $max) {
            $max = $addEllipsis ? $max - 3 : $max;
            $truncated = mb_substr($text, 0, $max, 'UTF-8');

            if (!$addEllipsis) {
                $endChars = [
                    '.',
                    '!',
                    '?',
                ];
                // mondat befejezése
                do {
                    $char = mb_substr($text, $max, 1, 'UTF-8');
                    $truncated .= $char;

                    ++$max;
                } while ($char && !in_array($char, $endChars, true));
            } else {
                $truncated .= '&hellip;';
            }

            $text = $truncated;
        }

        return $text;
    }

    /**
     * @param non-empty-string     $url
     * @param array<string, mixed> $params
     */
    public function curlPost(string $url, array $params): bool|string
    {
        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        return curl_exec($ch);
    }

    /**
     * @param non-empty-string     $url
     * @param array<string, mixed> $params
     */
    public function curlGet(string $url, array $params): bool|string
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url . (empty($params) ? '' : ('?' . http_build_query($params))));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        return curl_exec($ch);
    }

    /**
     * @return array<string, string> the timezone identifiers as keys and values (for choice lists)
     */
    public function getTimezoneChoices(int $what = DateTimeZone::ALL): array
    {
        $timezones = [];
        $zones = DateTimeZone::listIdentifiers($what);
        foreach ($zones as $timezone) {
            $timezones[$timezone] = $timezone;
        }

        return $timezones;
    }

    /**
     * @return list<string> the timezone identifiers
     */
    public function getTimezones(int $what = DateTimeZone::ALL): array
    {
        $timezones = [];
        $zones = DateTimeZone::listIdentifiers($what);
        foreach ($zones as $timezone) {
            $timezones[] = $timezone;
        }

        return $timezones;
    }

    /**
     * @return array<string, array<string, string>> the timezone identifiers (as keys and values) grouped by region
     */
    public function getGroupedTimezoneChoices(): array
    {
        $regions = [
            'Africa' => DateTimeZone::AFRICA,
            'America' => DateTimeZone::AMERICA,
            'Antarctica' => DateTimeZone::ANTARCTICA,
            'Asia' => DateTimeZone::ASIA,
            'Atlantic' => DateTimeZone::ATLANTIC,
            'Europe' => DateTimeZone::EUROPE,
            'Indian' => DateTimeZone::INDIAN,
            'Pacific' => DateTimeZone::PACIFIC,
        ];
        $timezones = [];
        foreach ($regions as $name => $mask) {
            $zones = DateTimeZone::listIdentifiers($mask);
            foreach ($zones as $timezone) {
                $timezones[$name][$timezone] = $timezone;
            }
        }

        return $timezones;
    }

    public function getObjectProperty(?object $object, string $property, mixed $default = null): mixed
    {
        if (!is_object($object) || !property_exists($object, $property)) {
            return $default;
        }

        return $object->$property;
    }

    /**
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     */
    public function getSchemeAndHttpHost(): string
    {
        $router = $this->getRouter();
        $request = $this->getRequestStack()->getCurrentRequest();
        $context = $router->getContext();

        return $request ? $request->getSchemeAndHttpHost() : $context->getScheme() . '://' . $context->getHost();
    }

    /**
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     */
    public function getScheme(): string
    {
        $router = $this->getRouter();
        $request = $this->getRequestStack()->getCurrentRequest();
        $context = $router->getContext();

        return $request ? $request->getScheme() : $context->getScheme();
    }

    /**
     * @throws SuspiciousOperationException
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     */
    public function getHost(): string
    {
        $router = $this->getRouter();
        $request = $this->getRequestStack()->getCurrentRequest();
        $context = $router->getContext();

        return $request ? $request->getHost() : $context->getHost();
    }

    /**
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     */
    public function getPort(): int|string|null
    {
        $router = $this->getRouter();
        $request = $this->getRequestStack()->getCurrentRequest();
        $context = $router->getContext();
        $scheme = $context->getScheme();

        return $request ? $request->getPort() : ('https' === $scheme ? $context->getHttpsPort() : $context->getHttpPort());
    }

    /**
     * Returns the HTTP host being requested.
     *
     * The port name will be appended to the host if it's non-standard.
     *
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     */
    public function getHttpHost(): string
    {
        $router = $this->getRouter();
        $request = $this->getRequestStack()->getCurrentRequest();
        $context = $router->getContext();
        if ($request) {
            return $request->getHttpHost();
        }

        $scheme = $context->getScheme();
        $port = 'https' === $scheme ? $context->getHttpsPort() : $context->getHttpPort();

        if (('http' === $scheme && 80 === $port) || ('https' === $scheme && 443 === $port)) {
            return $context->getHost();
        }

        return $context->getHost() . ':' . $port;
    }

    /**
     * @throws MethodNotImplementedException
     * @throws ParameterNotFoundException
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     */
    public function getIntlLocale(?string $culture, ?string $locale = null): string|false
    {
        $locale = $this->getCurrentLocale($locale);

        return Locale::getDisplayName($culture ?? '', $locale);
    }

    /**
     * Generates a HTTP Content-Disposition field-value.
     *
     * @param string $disposition      One of "inline" or "attachment"
     * @param string $filename         A unicode string
     * @param string $filenameFallback A string containing only ASCII characters that
     *                                 is semantically equivalent to $filename. If the filename is already ASCII,
     *                                 it can be omitted, or just copied from $filename
     *
     * @throws InvalidArgumentException
     *
     * @return string A string suitable for use as a Content-Disposition field-value
     *
     * @see RFC 6266
     */
    public function makeUtf8Disposition(string $disposition, string $filename, string $filenameFallback = ''): string
    {
        if (!in_array($disposition, [HeaderUtils::DISPOSITION_ATTACHMENT, HeaderUtils::DISPOSITION_INLINE], true)) {
            throw new InvalidArgumentException(sprintf('The disposition must be either "%s" or "%s".', HeaderUtils::DISPOSITION_ATTACHMENT, HeaderUtils::DISPOSITION_INLINE));
        }

        if ('' === $filenameFallback) {
            $filenameFallback = $filename;
        }

        // percent characters aren't safe in fallback.
        if (str_contains($filenameFallback, '%')) {
            throw new InvalidArgumentException('The filename fallback cannot contain the "%" character.');
        }

        // path separators aren't allowed in either.
        if (str_contains($filename, '/') || str_contains($filename, '\\') || str_contains($filenameFallback, '/') || str_contains($filenameFallback, '\\')) {
            throw new InvalidArgumentException('The filename and the fallback cannot contain the "/" and "\\" characters.');
        }

        $params = ['filename' => $filenameFallback];
        if ($filename !== $filenameFallback) {
            $params['filename*'] = "utf-8''" . rawurlencode($filename);
        }

        return $disposition . '; ' . HeaderUtils::toString($params, ';');
    }

    public function sanitizeXML(?string $string, string $encoding = 'UTF-8'): ?string
    {
        if (!empty($string)) {
            $string = htmlspecialchars($string, ENT_XML1 | ENT_COMPAT, $encoding);
            // remove EOT+NOREP+EOX|EOT+<char> sequence (FatturaPA)
            $string = preg_replace('/(\x{0004}(?:\x{201A}|\x{FFFD})(?:\x{0003}|\x{0004}).)/u', '', $string);

            $regex = '/(
            [\xC0-\xC1] # Invalid UTF-8 Bytes
            | [\xF5-\xFF] # Invalid UTF-8 Bytes
            | xE0[\x80-\x9F] # Overlong encoding of prior code point
            | xF0[\x80-\x8F] # Overlong encoding of prior code point
            | [\xC2-\xDF](?![\x80-\xBF]) # Invalid UTF-8 Sequence Start
            | [\xE0-\xEF](?![\x80-\xBF]{2}) # Invalid UTF-8 Sequence Start
            | [\xF0-\xF4](?![\x80-\xBF]{3}) # Invalid UTF-8 Sequence Start
            | (?<=[\x0-\x7F\xF5-\xFF])[\x80-\xBF] # Invalid UTF-8 Sequence Middle
            | (?<![\xC2-\xDF]|[\xE0-\xEF]|[\xE0-\xEF][\x80-\xBF]|[\xF0-\xF4]|[\xF0-\xF4][\x80-\xBF]|[\xF0-\xF4][\x80-\xBF]{2})[\x80-\xBF] # Overlong Sequence
            | (?<=[\xE0-\xEF])[\x80-\xBF](?![\x80-\xBF]) # Short 3 byte sequence
            | (?<=[\xF0-\xF4])[\x80-\xBF](?![\x80-\xBF]{2}) # Short 4 byte sequence
            | (?<=[\xF0-\xF4][\x80-\xBF])[\x80-\xBF](?![\x80-\xBF]) # Short 4 byte sequence (2)
        )/x';
            $string = preg_replace($regex, '', $string);

            // keep the valid XML characters, the others are stripped
            $result = '';
            $length = strlen($string);
            for ($i = 0; $i < $length; ++$i) {
                $current = ord($string[$i]);
                // the bytes of the valid (utf-8) characters; the control characters are stripped
                if (0x9 === $current || 0xA === $current || 0xD === $current || $current >= 0x20) {
                    $result .= chr($current);
                }
            }
            $string = $result;
        }

        return $string;
    }

    /**
     * @throws InvalidArgumentException
     */
    public function setNoCacheResponseHeaders(?Response $response = null): ?Response
    {
        if (null === $response) {
            $response = new Response();
        }

        $response->headers->set(AbstractSessionListener::NO_AUTO_CACHE_CONTROL_HEADER, 'true');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, post-check=0, pre-check=0');
        $response->headers->set('Expires', 'Thu, 19 Nov 1981 08:52:00 GMT');

        return $response;
    }

    /**
     * @param array<string, mixed> $options
     */
    public function convertHtml(string $html, array $options = []): ?string
    {
        $defaultOptions = ['width' => 0];

        $converter = new HtmlToText($html, array_merge($defaultOptions, $options));

        return $converter->getText();
    }

    public function replaceExtension(string $file, string $newExtension): string
    {
        $pathinfo = pathinfo($file);

        if (str_starts_with($newExtension, '.')) {
            $newExtension = substr($newExtension, 1);
        }

        return ($pathinfo['dirname'] ?? '.') . '/' . $pathinfo['filename'] . (empty($newExtension) ? '' : ('.' . $newExtension));
    }

    /**
     * There is no "session" service any more (Symfony 6+): the session belongs to the request.
     *
     * @throws SessionNotFoundException
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     */
    private function getSession(): SessionInterface
    {
        return $this->getRequestStack()->getSession();
    }

    /**
     * @throws ParameterNotFoundException
     */
    private function stringParameter(string $name): string
    {
        /** @var string $value */
        $value = $this->container->getParameter($name);

        return $value;
    }

    /**
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     */
    private function getRouter(): RouterInterface
    {
        $router = $this->container->get('router');
        assert($router instanceof RouterInterface);

        return $router;
    }

    /**
     * Merges two values: two arrays are merged key by key (the arrays under the same key recursively), in any
     * other case the second value wins.
     */
    private function mergeTwoDeep(mixed $first, mixed $second): mixed
    {
        if (!is_array($first) || !is_array($second)) {
            return $second;
        }

        $merged = [];
        foreach (array_unique(array_merge(array_keys($first), array_keys($second))) as $key) {
            $inFirst = array_key_exists($key, $first);
            $inSecond = array_key_exists($key, $second);

            if ($inFirst && $inSecond) {
                $merged[$key] = is_array($first[$key]) && is_array($second[$key])
                    ? $this->arrayDeepMerge($first[$key], $second[$key])
                    : $second[$key];
            } else {
                $merged[$key] = $inFirst ? $first[$key] : $second[$key];
            }
        }

        return $merged;
    }
}
