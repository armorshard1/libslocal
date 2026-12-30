<?php

declare(strict_types=1);

namespace armorshard\libslocal\translator;

use armorshard\libslocal\locale\Locale;
use armorshard\libslocal\renderer\MessageRenderer;
use DirectoryIterator;
use ErrorException;
use pocketmine\errorhandler\ErrorToExceptionHandler;
use pocketmine\plugin\PluginBase;
use PrefixedLogger;
use Symfony\Component\Filesystem\Path;
use UnexpectedValueException;

use function explode;
use function file_get_contents;
use function is_array;
use function is_string;
use function preg_match;
use function print_r;
use function sprintf;
use function yaml_parse;

/**
 * Convenience methods to create {@see Translator} instances.
 *
 * @phpstan-type StringArr array<string, string|StringArr>
 */
final class TranslatorFactory {
    private const array POCKETMINE_SERVER_LANGUAGE_TO_LOCALE = [
        'eng' => 'en_US',
        //TODO(armorshard1): expand this
    ];

    /**
     * Creates a {@see Translator} instance from the given {@see PluginBase}
     * and {@see MessageRenderer}.
     * Messages are read from yml files in a 'lang' directory located in the
     * plugin's resources folder. The filename of those files must be xx_YY.yml
     * in order of them to be recognized (e.g. en_US.yml).
     * Supported locales are listed in the {@see Locale} enum.
     *
     * @throws TranslatorFactoryException
     */
    public static function fromPluginBaseWithLangDirectory(
        PluginBase $plugin,
        MessageRenderer $messageRenderer,
    ): Translator {
        $serverLanguage = $plugin->getServer()->getLanguage();
        $localeString = self::POCKETMINE_SERVER_LANGUAGE_TO_LOCALE[$serverLanguage->getName()] ?? null;
        $defualtLocale = $localeString === null ? Locale::en_US : Locale::from($localeString);

        $logger = new PrefixedLogger($plugin->getLogger(), 'ArrayTranslator');

        $langDir = Path::join($plugin->getResourceFolder(), 'lang');
        try {
            $config = self::load($langDir);
        } catch (UnexpectedValueException|ErrorException $e) {
            throw new TranslatorFactoryException(
                sprintf('There was an error while loading the lang files: %s', $e->getMessage()),
                previous: $e,
            );
        }

        return new ArrayTranslator($config, $defualtLocale, $messageRenderer, $logger);
    }

    /**
     * @return StringArr
     * @throws UnexpectedValueException from DirectoryIterator
     * @throws ErrorException from trapAndRemoveFalse
     */
    private static function load(string $langDir): array {
        $rv = [];
        foreach (new DirectoryIterator($langDir) as $fileInfo) {
            $fileName = $fileInfo->getFilename();
            if (preg_match('/[a-z][a-z]_[A-Z][A-Z]\.yml/', $fileName) !== 1) {
                continue;
            }
            $locale = Locale::tryFrom(explode('.', $fileName, limit: 2)[0]);
            if ($locale === null) {
                continue;
            }
            $rv[$locale->value] = self::yamlParseLangArray($fileInfo->getPathname());
        }
        return $rv;
    }

    /**
     * @return StringArr
     * @throws ErrorException from trapAndRemoveFalse
     * @throws UnexpectedValueException
     */
    private static function yamlParseLangArray(string $path): array {
        $fileContents = ErrorToExceptionHandler::trap(static fn(): mixed => file_get_contents($path));
        if (!is_string($fileContents)) {
            throw new UnexpectedValueException('$fileContents is not a string');
        }
        //@mago-expect analyzer:mixed-assignment
        $content = ErrorToExceptionHandler::trap(static fn(): mixed => yaml_parse($fileContents));
        if (!is_array($content)) {
            throw new UnexpectedValueException(sprintf('File %s does not parse to an array', $path));
        }
        self::validateStringArr($content, $path);
        return $content;
    }

    /**
     * @param array<int|string, mixed> $a
     * @throws UnexpectedValueException
     * @phpstan-assert StringArr $a
     */
    private static function validateStringArr(array $a, string $path): void {
        //@mago-expect analyzer:mixed-assignment
        foreach ($a as $k => $v) {
            if (!is_string($k)) {
                throw new UnexpectedValueException(sprintf(
                    'File %s contains non string key: %s',
                    $path,
                    print_r($k, return: true),
                ));
            }
            if (is_string($v)) {
                continue;
            }
            if (!is_array($v)) {
                throw new UnexpectedValueException(sprintf(
                    'File %s contains non string value: %s',
                    $path,
                    print_r($v, return: true),
                ));
            }
            self::validateStringArr($v, $path);
        }
    }
}
