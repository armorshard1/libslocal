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
use function preg_match;
use function sprintf;
use function yaml_parse_file;

/**
 * Convenience methods to create {@see Translator} instances.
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
     * @return array<string, array<string, string>>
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
            $locale = Locale::tryFrom(explode('.', $fileName, 2)[0]);
            if ($locale === null) {
                continue;
            }
            $fileRealPath = $fileInfo->getRealPath();
            if ($fileRealPath === false) {
                continue;
            }
            $content = ErrorToExceptionHandler::trapAndRemoveFalse(static fn() => yaml_parse_file($fileRealPath));
            $rv[$locale->value] = $content;
        }
        //TODO(armorshard1): validate types
        return $rv; //@phpstan-ignore-line
    }
}
