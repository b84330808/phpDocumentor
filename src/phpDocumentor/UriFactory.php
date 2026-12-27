<?php

declare(strict_types=1);

/**
 * This file is part of phpDocumentor.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 *
 * @link https://phpdoc.org
 */

namespace phpDocumentor;

use InvalidArgumentException;
use League\Uri\Contracts\UriInterface;
use League\Uri\Uri as LeagueUri;
use Throwable;

use function preg_match;
use function preg_replace_callback;
use function rawurldecode;
use function rawurlencode;
use function sprintf;
use function str_replace;
use function str_starts_with;
use function strlen;
use function substr;

use const DIRECTORY_SEPARATOR;

final class UriFactory
{
    public const WINDOWS_URI_FORMAT = '~^(file:\/\/\/)?(?<root>[a-zA-Z][:|\|])~';

    private const SCHEME_FORMAT = '~^[a-zA-Z][a-zA-Z0-9+.\-]*:~';

    /** Every character that is not allowed in the path of a URI, see https://tools.ietf.org/html/rfc3986#section-3.3 */
    private const NOT_ALLOWED_IN_PATH = '~[^a-zA-Z0-9\-._\~!$&\'()*+,;=:@/]~';

    /** Every character that is not allowed anywhere in a URI, see https://tools.ietf.org/html/rfc3986#section-2 */
    private const NOT_ALLOWED_IN_URI = '~[^a-zA-Z0-9\-._\~!$&\'()*+,;=:@/%?#\[\]]~';

    /**
     * Creates a URI from either a path on the local file system, or a URI.
     *
     * A string without a scheme, a Windows path and a `phar://` location are what file system functions use; these are
     * taken literally and are encoded in full. Any other string is already a URI, whose escape sequences are preserved.
     */
    public static function createUri(string $uriString): UriInterface
    {
        try {
            $uriString = str_replace(DIRECTORY_SEPARATOR, '/', $uriString);
            if (str_starts_with($uriString, 'phar://')) {
                return self::createPharUri($uriString);
            }

            if (preg_match(self::WINDOWS_URI_FORMAT, $uriString)) {
                if (str_starts_with($uriString, 'file:///')) {
                    // fromWindowsPath() encodes the path that it is given
                    $uriString = rawurldecode(substr($uriString, strlen('file:///')));
                }

                return LeagueUri::fromWindowsPath($uriString);
            }

            if (preg_match(self::SCHEME_FORMAT, $uriString) !== 1) {
                return LeagueUri::new(self::encodePath($uriString));
            }

            return LeagueUri::new(self::encode(self::NOT_ALLOWED_IN_URI, $uriString));
        } catch (Throwable $exception) {
            throw new InvalidArgumentException(
                sprintf(
                    'The uri "%s" could not be parsed, the following error occured: %s',
                    $uriString,
                    $exception->getMessage(),
                ),
                0,
                $exception,
            );
        }
    }

    /**
     * Encodes a path as used by the file system so that it can be used as the path of a URI.
     */
    public static function encodePath(string $path): string
    {
        return self::encode(self::NOT_ALLOWED_IN_PATH, $path);
    }

    private static function encode(string $charactersToEncode, string $value): string
    {
        return (string) preg_replace_callback(
            $charactersToEncode,
            static fn (array $match): string => rawurlencode($match[0]),
            $value,
        );
    }

    private static function createPharUri(string $uriString): UriInterface
    {
        $path = substr($uriString, strlen('phar://'));
        if (! str_starts_with($path, '/')) {
            $path = '/' . $path;
        }

        return LeagueUri::fromComponents(
            [
                'scheme' => 'phar',
                'host' => '',
                'path' => self::encodePath($path),
            ],
        );
    }
}
