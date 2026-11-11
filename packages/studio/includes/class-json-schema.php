<?php
/**
 * Small JSON Schema validator.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * Validates decoded JSON against a JSON Schema (draft 2020-12 subset): type,
 * enum, const, properties, required, additionalProperties, items, prefixItems,
 * min/maxItems, uniqueItems, contains, min/maxLength, pattern, minimum,
 * maximum, min/maxProperties, allOf, anyOf, oneOf, not, if/then/else and local
 * $ref (#/$defs/...). Values come from json_decode( $json, false ), so objects
 * and arrays stay distinct; PHP arrays from REST input are accepted too (a
 * list is an array, anything else an object, an empty array is both).
 *
 * Used for the agent skill handoffs, so a malformed or inconsistent handoff is
 * found before any work builds on it. No external library: the plugin must run
 * on any WordPress host.
 */
final class Json_Schema {

	/**
	 * Root schema, for $ref.
	 *
	 * @var array
	 */
	private $root;

	/**
	 * Errors as "path: message".
	 *
	 * @var string[]
	 */
	private $errors = array();

	/**
	 * Validate a value.
	 *
	 * @param mixed $value Decoded JSON value.
	 * @param array $schema Schema (decoded as array).
	 * @param int   $limit Maximum number of errors to collect.
	 * @return string[] Errors, empty when valid.
	 */
	public static function validate( $value, $schema, $limit = 25 ) {
		$self       = new self();
		$self->root = $schema;
		$self->check( $value, $schema, '$', $limit );
		return array_slice( $self->errors, 0, $limit );
	}

	/**
	 * Load a schema file.
	 *
	 * @param string $file Path.
	 * @return array|null
	 */
	public static function load( $file ) {
		if ( ! is_readable( $file ) ) {
			return null;
		}
		$data = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local plugin file.
		return is_array( $data ) ? $data : null;
	}

	/**
	 * Check one value.
	 *
	 * @param mixed  $value Value.
	 * @param mixed  $schema Schema.
	 * @param string $path Path.
	 * @param int    $limit Error limit.
	 * @return bool Valid.
	 */
	private function check( $value, $schema, $path, $limit ) {
		if ( true === $schema ) {
			return true;
		}
		if ( false === $schema ) {
			return $this->fail( $path, 'is not allowed' );
		}
		if ( ! is_array( $schema ) || count( $this->errors ) >= $limit ) {
			return count( $this->errors ) < $limit;
		}
		$before = count( $this->errors );
		if ( isset( $schema['$ref'] ) ) {
			$target = $this->ref( $schema['$ref'] );
			if ( null === $target ) {
				$this->fail( $path, 'unresolvable $ref ' . $schema['$ref'] );
			} else {
				$this->check( $value, $target, $path, $limit );
			}
		}
		if ( isset( $schema['type'] ) && ! $this->is_type( $value, $schema['type'] ) ) {
			return $this->fail( $path, 'must be ' . implode( ' or ', (array) $schema['type'] ) . ', got ' . $this->type_of( $value ) );
		}
		if ( array_key_exists( 'const', $schema ) && ! $this->equal( $value, $schema['const'] ) ) {
			$this->fail( $path, 'must be ' . wp_json_encode( $schema['const'] ) );
		}
		if ( isset( $schema['enum'] ) ) {
			$found = false;
			foreach ( (array) $schema['enum'] as $option ) {
				if ( $this->equal( $value, $option ) ) {
					$found = true;
					break;
				}
			}
			if ( ! $found ) {
				$this->fail( $path, 'must be one of ' . implode( ', ', array_map( 'wp_json_encode', (array) $schema['enum'] ) ) );
			}
		}
		if ( is_string( $value ) ) {
			$length = function_exists( 'mb_strlen' ) ? mb_strlen( $value ) : strlen( $value );
			if ( isset( $schema['minLength'] ) && $length < $schema['minLength'] ) {
				$this->fail( $path, 'must have at least ' . $schema['minLength'] . ' characters' );
			}
			if ( isset( $schema['maxLength'] ) && $length > $schema['maxLength'] ) {
				$this->fail( $path, 'must have at most ' . $schema['maxLength'] . ' characters' );
			}
			if ( isset( $schema['pattern'] ) && ! @preg_match( '~' . str_replace( '~', '\~', $schema['pattern'] ) . '~u', $value ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- A broken pattern counts as no match.
				$this->fail( $path, 'does not match ' . $schema['pattern'] );
			}
		}
		if ( is_int( $value ) || is_float( $value ) ) {
			if ( isset( $schema['minimum'] ) && $value < $schema['minimum'] ) {
				$this->fail( $path, 'must be at least ' . $schema['minimum'] );
			}
			if ( isset( $schema['maximum'] ) && $value > $schema['maximum'] ) {
				$this->fail( $path, 'must be at most ' . $schema['maximum'] );
			}
		}
		if ( $this->is_type( $value, 'array' ) ) {
			$this->check_array( $this->items( $value ), $schema, $path, $limit );
		}
		if ( $this->is_type( $value, 'object' ) ) {
			$this->check_object( $this->props( $value ), $schema, $path, $limit );
		}
		foreach ( isset( $schema['allOf'] ) ? (array) $schema['allOf'] : array() as $sub ) {
			$this->check( $value, $sub, $path, $limit );
		}
		if ( isset( $schema['anyOf'] ) ) {
			$ok = false;
			foreach ( (array) $schema['anyOf'] as $sub ) {
				if ( ! self::validate( $value, $this->with_root( $sub ), 1 ) ) {
					$ok = true;
					break;
				}
			}
			if ( ! $ok ) {
				$this->fail( $path, 'matches none of the allowed forms (anyOf)' );
			}
		}
		if ( isset( $schema['oneOf'] ) ) {
			$matches = 0;
			foreach ( (array) $schema['oneOf'] as $sub ) {
				$matches += self::validate( $value, $this->with_root( $sub ), 1 ) ? 0 : 1;
			}
			if ( 1 !== $matches ) {
				$this->fail( $path, 'must match exactly one form (oneOf), matches ' . $matches );
			}
		}
		if ( isset( $schema['not'] ) && ! self::validate( $value, $this->with_root( $schema['not'] ), 1 ) ) {
			$this->fail( $path, 'matches a forbidden form (not)' );
		}
		if ( isset( $schema['if'] ) ) {
			$branch = self::validate( $value, $this->with_root( $schema['if'] ), 1 ) ? 'else' : 'then';
			if ( isset( $schema[ $branch ] ) ) {
				$this->check( $value, $schema[ $branch ], $path, $limit );
			}
		}
		return count( $this->errors ) === $before;
	}

	/**
	 * Array keywords.
	 *
	 * @param array  $items Items.
	 * @param array  $schema Schema.
	 * @param string $path Path.
	 * @param int    $limit Limit.
	 * @return void
	 */
	private function check_array( $items, $schema, $path, $limit ) {
		$count = count( $items );
		if ( isset( $schema['minItems'] ) && $count < $schema['minItems'] ) {
			$this->fail( $path, 'must have at least ' . $schema['minItems'] . ' items' );
		}
		if ( isset( $schema['maxItems'] ) && $count > $schema['maxItems'] ) {
			$this->fail( $path, 'must have at most ' . $schema['maxItems'] . ' items' );
		}
		if ( ! empty( $schema['uniqueItems'] ) ) {
			$seen = array();
			foreach ( $items as $item ) {
				$key = wp_json_encode( $this->normalize( $item ) );
				if ( isset( $seen[ $key ] ) ) {
					$this->fail( $path, 'items must be unique' );
					break;
				}
				$seen[ $key ] = true;
			}
		}
		$prefix = isset( $schema['prefixItems'] ) ? (array) $schema['prefixItems'] : array();
		foreach ( $items as $i => $item ) {
			if ( isset( $prefix[ $i ] ) ) {
				$this->check( $item, $prefix[ $i ], $path . '[' . $i . ']', $limit );
			} elseif ( isset( $schema['items'] ) ) {
				$this->check( $item, $schema['items'], $path . '[' . $i . ']', $limit );
			}
		}
		if ( isset( $schema['contains'] ) ) {
			$hits = 0;
			foreach ( $items as $item ) {
				$hits += self::validate( $item, $this->with_root( $schema['contains'] ), 1 ) ? 0 : 1;
			}
			$min = isset( $schema['minContains'] ) ? (int) $schema['minContains'] : 1;
			if ( $hits < $min ) {
				$this->fail( $path, 'must contain at least ' . $min . ' matching item(s)' );
			}
			if ( isset( $schema['maxContains'] ) && $hits > $schema['maxContains'] ) {
				$this->fail( $path, 'must contain at most ' . $schema['maxContains'] . ' matching item(s)' );
			}
		}
	}

	/**
	 * Object keywords.
	 *
	 * @param array  $props Properties.
	 * @param array  $schema Schema.
	 * @param string $path Path.
	 * @param int    $limit Limit.
	 * @return void
	 */
	private function check_object( $props, $schema, $path, $limit ) {
		foreach ( isset( $schema['required'] ) ? (array) $schema['required'] : array() as $name ) {
			if ( ! array_key_exists( $name, $props ) ) {
				$this->fail( $path . '.' . $name, 'is required' );
			}
		}
		if ( isset( $schema['minProperties'] ) && count( $props ) < $schema['minProperties'] ) {
			$this->fail( $path, 'must have at least ' . $schema['minProperties'] . ' properties' );
		}
		if ( isset( $schema['maxProperties'] ) && count( $props ) > $schema['maxProperties'] ) {
			$this->fail( $path, 'must have at most ' . $schema['maxProperties'] . ' properties' );
		}
		$known = isset( $schema['properties'] ) && is_array( $schema['properties'] ) ? $schema['properties'] : array();
		foreach ( $props as $name => $item ) {
			if ( array_key_exists( $name, $known ) ) {
				$this->check( $item, $known[ $name ], $path . '.' . $name, $limit );
			} elseif ( array_key_exists( 'additionalProperties', $schema ) ) {
				if ( false === $schema['additionalProperties'] ) {
					$this->fail( $path . '.' . $name, 'is not an allowed property' );
				} else {
					$this->check( $item, $schema['additionalProperties'], $path . '.' . $name, $limit );
				}
			}
		}
		if ( isset( $schema['dependentRequired'] ) && is_array( $schema['dependentRequired'] ) ) {
			foreach ( $schema['dependentRequired'] as $name => $needs ) {
				if ( array_key_exists( $name, $props ) ) {
					foreach ( (array) $needs as $need ) {
						if ( ! array_key_exists( $need, $props ) ) {
							$this->fail( $path . '.' . $need, 'is required when ' . $name . ' is present' );
						}
					}
				}
			}
		}
	}

	/**
	 * Subschema that keeps the root for $ref.
	 *
	 * @param mixed $sub Subschema.
	 * @return mixed
	 */
	private function with_root( $sub ) {
		if ( is_array( $sub ) && isset( $this->root['$defs'] ) && ! isset( $sub['$defs'] ) ) {
			$sub['$defs'] = $this->root['$defs'];
		}
		return $sub;
	}

	/**
	 * Resolve a local $ref.
	 *
	 * @param string $ref Reference.
	 * @return mixed|null
	 */
	private function ref( $ref ) {
		if ( '#' === $ref ) {
			return $this->root;
		}
		if ( 0 !== strpos( (string) $ref, '#/' ) ) {
			return null;
		}
		$node = $this->root;
		foreach ( explode( '/', substr( $ref, 2 ) ) as $part ) {
			$part = str_replace( array( '~1', '~0' ), array( '/', '~' ), $part );
			if ( ! is_array( $node ) || ! array_key_exists( $part, $node ) ) {
				return null;
			}
			$node = $node[ $part ];
		}
		return $node;
	}

	/**
	 * Whether a value has a JSON type.
	 *
	 * @param mixed        $value Value.
	 * @param string|array $types Type(s).
	 * @return bool
	 */
	private function is_type( $value, $types ) {
		foreach ( (array) $types as $type ) {
			switch ( $type ) {
				case 'null':
					$ok = null === $value;
					break;
				case 'boolean':
					$ok = is_bool( $value );
					break;
				case 'integer':
					$ok = is_int( $value ) || ( is_float( $value ) && floor( $value ) === $value );
					break;
				case 'number':
					$ok = is_int( $value ) || is_float( $value );
					break;
				case 'string':
					$ok = is_string( $value );
					break;
				case 'array':
					$ok = is_array( $value ) && ( array() === $value || array_keys( $value ) === range( 0, count( $value ) - 1 ) );
					break;
				case 'object':
					$ok = is_object( $value ) || ( is_array( $value ) && ( array() === $value || array_keys( $value ) !== range( 0, count( $value ) - 1 ) ) );
					break;
				default:
					$ok = false;
			}
			if ( $ok ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * JSON type name of a value.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	private function type_of( $value ) {
		foreach ( array( 'null', 'boolean', 'integer', 'number', 'string', 'array', 'object' ) as $type ) {
			if ( $this->is_type( $value, $type ) ) {
				return $type;
			}
		}
		return 'unknown';
	}

	/**
	 * Items of an array value.
	 *
	 * @param mixed $value Value.
	 * @return array
	 */
	private function items( $value ) {
		return is_array( $value ) ? array_values( $value ) : array();
	}

	/**
	 * Properties of an object value.
	 *
	 * @param mixed $value Value.
	 * @return array
	 */
	private function props( $value ) {
		return is_object( $value ) ? get_object_vars( $value ) : ( is_array( $value ) ? $value : array() );
	}

	/**
	 * Comparable form (objects to sorted arrays).
	 *
	 * @param mixed $value Value.
	 * @return mixed
	 */
	private function normalize( $value ) {
		if ( is_object( $value ) ) {
			$value = get_object_vars( $value );
		}
		if ( is_array( $value ) ) {
			$value = array_map( array( $this, 'normalize' ), $value );
			if ( array_keys( $value ) !== range( 0, count( $value ) - 1 ) ) {
				ksort( $value );
			}
		}
		if ( is_float( $value ) && floor( $value ) === $value ) {
			$value = (int) $value;
		}
		return $value;
	}

	/**
	 * JSON equality.
	 *
	 * @param mixed $a A.
	 * @param mixed $b B.
	 * @return bool
	 */
	private function equal( $a, $b ) {
		return $this->normalize( $a ) === $this->normalize( $b );
	}

	/**
	 * Record an error.
	 *
	 * @param string $path Path.
	 * @param string $message Message.
	 * @return bool Always false.
	 */
	private function fail( $path, $message ) {
		$this->errors[] = $path . ': ' . $message;
		return false;
	}
}
