<?php
/**
 * Public-only, DNS-pinned HTTP transport for authorized clone jobs.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Native;

defined( 'ABSPATH' ) || exit;

/**
 * The crawler cannot use WordPress cookies, ambient proxies or redirects.
 * Its only network primitive connects to a freshly validated public IPv4.
 */
final class Clone_Http {
	/**
	 * Normalize a bounded HTTP URL; hostnames only.
	 *
	 * @param string $url URL.
	 * @return array
	 * @throws \RuntimeException Invalid source URL.
	 */
	public static function parse( $url ) {
		if ( ! is_string( $url ) || strlen( $url ) > 2048 || preg_match( '/[\x00-\x20\x7f\\\\]|%0[ad]|%00/i', $url ) ) {
			throw new \RuntimeException( 'Invalid public source URL.' );
		}
		$p = wp_parse_url( $url );
		if ( ! is_array( $p ) || ! in_array( $p['scheme'] ?? '', array( 'http', 'https' ), true ) || empty( $p['host'] ) || isset( $p['user'] ) || isset( $p['pass'] ) ) {
			throw new \RuntimeException( 'Public HTTP(S) hostname without credentials required.' );
		}
		$host = strtolower( $p['host'] );
		if ( strlen( $host ) > 253 || ! preg_match( '/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{0,62}$/D', $host ) || preg_match( '/\.(?:localhost|local|internal|test|invalid|example|onion|arpa)$/D', $host ) ) {
			throw new \RuntimeException( 'A public DNS hostname is required.' );
		}
		$port = 'https' === $p['scheme'] ? 443 : 80;
		if ( isset( $p['port'] ) && $port !== $p['port'] ) {
			throw new \RuntimeException( 'Nonstandard source ports are not supported.' );
		}
		$path = isset( $p['path'] ) && '' !== $p['path'] ? $p['path'] : '/';
		return array(
			'host'   => $host,
			'scheme' => $p['scheme'],
			'port'   => $port,
			'path'   => $path,
			'url'    => $p['scheme'] . '://' . $host . $path . ( isset( $p['query'] ) ? '?' . $p['query'] : '' ),
		);
	}

	/**
	 * Test binary IP against a network prefix, independent of integer width.
	 *
	 * @param string $address Binary IP.
	 * @param string $network Text network IP.
	 * @param int    $bits Prefix width.
	 * @return bool
	 */
	private static function in_range( $address, $network, $bits ) {
		$net = inet_pton( $network );
		if ( false === $net || strlen( $net ) !== strlen( $address ) ) {
			return false;
		}
		$whole = intdiv( $bits, 8 );
		$rest  = $bits % 8;
		if ( substr( $address, 0, $whole ) !== substr( $net, 0, $whole ) ) {
			return false;
		}
		return 0 === $rest || ( ord( $address[ $whole ] ) >> ( 8 - $rest ) ) === ( ord( $net[ $whole ] ) >> ( 8 - $rest ) );
	}

	/**
	 * Conservative public address policy. IPv6 is checked but not connected.
	 *
	 * @param string $ip Address.
	 * @return bool
	 */
	public static function public_ip( $ip ) {
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
			return false;
		}
		$bin = inet_pton( $ip );
		if ( false === $bin ) {
			return false;
		}
		$ranges = array(
			'0.0.0.0'      => 8,
			'10.0.0.0'     => 8,
			'100.64.0.0'   => 10,
			'127.0.0.0'    => 8,
			'169.254.0.0'  => 16,
			'172.16.0.0'   => 12,
			'192.0.0.0'    => 24,
			'192.0.2.0'    => 24,
			'192.88.99.0'  => 24,
			'192.168.0.0'  => 16,
			'198.18.0.0'   => 15,
			'198.51.100.0' => 24,
			'203.0.113.0'  => 24,
			'224.0.0.0'    => 4,
			'240.0.0.0'    => 4,
			'2001::'       => 23,
			'2001:db8::'   => 32,
			'2002::'       => 16,
			'3fff::'       => 20,
		);
		if ( 16 === strlen( $bin ) && ! self::in_range( $bin, '2000::', 3 ) ) {
			return false;
		}
		foreach ( $ranges as $network => $bits ) {
			if ( self::in_range( $bin, $network, $bits ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Resolve and pin a public IPv4 address, refusing mixed private answers.
	 *
	 * @param string $host Validated hostname.
	 * @return string
	 * @throws \RuntimeException DNS unavailable or not public.
	 */
	private static function resolve( $host ) {
		if ( ! function_exists( 'dns_get_record' ) ) {
			throw new \RuntimeException( 'Public DNS validation is unavailable.' );
		}
		$records = dns_get_record( $host, DNS_A | DNS_AAAA );
		if ( ! is_array( $records ) || count( $records ) > 32 ) {
			throw new \RuntimeException( 'No bounded public DNS answer.' );
		}
		$v4 = array();
		foreach ( $records as $record ) {
			$ip = $record['ip'] ?? $record['ipv6'] ?? '';
			if ( '' === $ip ) {
				continue;
			}
			if ( ! self::public_ip( $ip ) ) {
				throw new \RuntimeException( 'Nonpublic DNS address refused.' );
			}
			if ( isset( $record['ip'] ) ) {
				$v4[] = $ip;
			}
		}
		if ( ! $v4 ) {
			throw new \RuntimeException( 'No public IPv4 address available.' );
		}
		return $v4[0];
	}

	/**
	 * Resolve an HTML reference without making a network request.
	 *
	 * @param string $base Base URL.
	 * @param string $reference Relative or absolute URL.
	 * @return string
	 */
	public static function relative( $base, $reference ) {
		$reference = trim( (string) $reference );
		if ( '' === $reference || '#' === $reference[0] || strlen( $reference ) > 2048 ) {
			return '';
		}
		try {
			$p = self::parse( $base );
			if ( 0 === strpos( $reference, '//' ) ) {
				$reference = $p['scheme'] . ':' . $reference;
			} elseif ( ! preg_match( '/^[a-z][a-z0-9+.-]*:/i', $reference ) ) {
				$reference = \WP_Http::make_absolute_url( $reference, $p['url'] );
			}
			return self::parse( $reference )['url'];
		} catch ( \RuntimeException $e ) {
			return '';
		}
	}

	/**
	 * GET one resource, validating every manually followed redirect.
	 *
	 * @param string $url Source URL.
	 * @param array  $hosts Exact host allowlist.
	 * @param int    $limit Maximum decoded response bytes.
	 * @param float  $deadline Overall monotonic wall-time deadline.
	 * @return array
	 * @throws \RuntimeException Request refused or exceeded budget.
	 */
	public static function fetch( $url, array $hosts, $limit, $deadline ) {
		$original = self::parse( $url );
		$https    = 'https' === $original['scheme'];
		for ( $hop = 0; $hop < 4; ++$hop ) {
			$p = self::parse( $url );
			if ( ! in_array( $p['host'], $hosts, true ) || ( $https && 'https' !== $p['scheme'] ) || microtime( true ) >= $deadline ) {
				throw new \RuntimeException( 'Source host, redirect or time budget refused.' );
			}
			$https  = $https || 'https' === $p['scheme'];
			$result = self::pinned_get( $p, self::resolve( $p['host'] ), $limit, $deadline );
			if ( in_array( $result['status'], array( 301, 302, 303, 307, 308 ), true ) ) {
				$url = self::relative( $p['url'], $result['location'] );
				continue;
			}
			if ( 200 !== $result['status'] ) {
				throw new \RuntimeException( 'Public source did not return HTTP 200.' );
			}
			$result['url'] = $p['url'];
			return $result;
		}
		throw new \RuntimeException( 'Redirect limit reached.' );
	}

	/**
	 * Low-level GET. Pinning cannot be guaranteed by WordPress's generic HTTP
	 * transports, so use cURL with explicit protocol, address and proxy rules.
	 *
	 * @param array  $p Validated URL.
	 * @param string $ip Validated public IPv4.
	 * @param int    $limit Byte limit.
	 * @param float  $deadline Request deadline.
	 * @return array
	 * @throws \RuntimeException On transport failure.
	 */
	private static function pinned_get( array $p, $ip, $limit, $deadline ) {
		if ( ! function_exists( 'curl_init' ) || ! defined( 'CURLOPT_RESOLVE' ) || ! self::public_ip( $ip ) ) {
			throw new \RuntimeException( 'Pinned cURL transport is unavailable.' );
		}
		$ms = (int) min( 4000, floor( ( $deadline - microtime( true ) ) * 1000 ) );
		if ( $ms < 200 ) {
			throw new \RuntimeException( 'Capture time budget exhausted.' );
		}
		$body         = '';
		$location     = '';
		$header_bytes = 0;
		// phpcs:ignore WordPress.WP.AlternativeFunctions.curl_curl_init -- Required DNS pinning and no ambient proxy; see transport contract above.
		$ch = curl_init( $p['url'] );
		if ( false === $ch ) {
			throw new \RuntimeException( 'Unable to initialize pinned transport.' );
		}
		try {
			$options = array(
				CURLOPT_HTTPGET           => true,
				CURLOPT_FOLLOWLOCATION    => false,
				CURLOPT_RESOLVE           => array( $p['host'] . ':' . $p['port'] . ':' . $ip ),
				CURLOPT_IPRESOLVE         => CURL_IPRESOLVE_V4,
				CURLOPT_PROXY             => '',
				CURLOPT_NOPROXY           => '*',
				CURLOPT_NETRC             => CURL_NETRC_IGNORED,
				CURLOPT_HTTPAUTH          => CURLAUTH_NONE,
				CURLOPT_SSL_VERIFYPEER    => true,
				CURLOPT_SSL_VERIFYHOST    => 2,
				CURLOPT_TIMEOUT_MS        => $ms,
				CURLOPT_CONNECTTIMEOUT_MS => min( 2000, $ms ),
				CURLOPT_NOSIGNAL          => true,
				CURLOPT_ENCODING          => '',
				CURLOPT_USERAGENT         => 'TFV-Nexus-Authorized-Clone/1.0',
				CURLOPT_HEADERFUNCTION    => static function ( $handle, $line ) use ( &$location, &$header_bytes ) {
					$header_bytes += strlen( $line );
					if ( $header_bytes > 32768 ) {
						return 0;
					}
					if ( 0 === stripos( $line, 'HTTP/' ) ) {
						$location = '';
					} elseif ( 0 === stripos( $line, 'Location:' ) ) {
						$location = trim( substr( $line, 9 ) );
					}
					return strlen( $line );
				},
				CURLOPT_WRITEFUNCTION     => static function ( $handle, $chunk ) use ( &$body, $limit ) {
					if ( strlen( $body ) + strlen( $chunk ) > $limit ) {
						return 0;
					}
					$body .= $chunk;
					return strlen( $chunk );
				},
			);
			if ( defined( 'CURLOPT_PROTOCOLS_STR' ) ) {
				$options[ constant( 'CURLOPT_PROTOCOLS_STR' ) ] = 'http,https';
			} else {
				$options[ CURLOPT_PROTOCOLS ] = CURLPROTO_HTTP | CURLPROTO_HTTPS;
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.curl_curl_setopt_array -- Security-sensitive transport options must all be applied.
			if ( ! curl_setopt_array( $ch, $options ) ) {
				throw new \RuntimeException( 'Pinned transport configuration refused.' );
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.curl_curl_exec -- Bounded, DNS-pinned GET.
			if ( false === curl_exec( $ch ) ) {
				throw new \RuntimeException( 'Source request failed or exceeded its byte/time budget.' );
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.curl_curl_getinfo -- Verify the actual connected peer.
			$info = curl_getinfo( $ch );
			$peer = $info['primary_ip'] ?? '';
			if ( $ip !== $peer ) {
				throw new \RuntimeException( 'Pinned source peer mismatch.' );
			}
			return array(
				'status'   => (int) ( $info['http_code'] ?? 0 ),
				'type'     => strtolower( trim( explode( ';', (string) ( $info['content_type'] ?? '' ) )[0] ) ),
				'body'     => $body,
				'location' => $location,
			);
		} finally {
			if ( is_resource( $ch ) ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.curl_curl_close, Generic.PHP.DeprecatedFunctions.Deprecated -- Release PHP 7.4 resource; PHP 8 objects release automatically.
				curl_close( $ch );
			}
			unset( $ch );
		}
	}
}
