<?php
/**
 * Lightweight IP rate limiter backed by WordPress transients.
 *
 * @package Penalis_Event
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Throttles public registration and check-in endpoints per client IP.
 */
final class Penalis_Event_Rate_Limiter {

	/** Object cache group for fixed-window counters when an external cache is active. */
	const CACHE_GROUP = 'penalis_event_rl';

	/** Advisory lock wait timeout (seconds) for the transient fallback path. */
	const LOCK_TIMEOUT = 2;

	/**
	 * Check and consume one rate-limit slot.
	 *
	 * @param string $bucket         Logical action (`register`, `checkin`).
	 * @param int    $limit          Max requests in window.
	 * @param int    $window_seconds Window duration in seconds.
	 * @return bool True when allowed, false when rate-limited.
	 */
	public static function hit( $bucket, $limit, $window_seconds ) {
		$ip     = self::client_ip();
		$key    = 'penalis_event_rl_' . md5( $bucket . '|' . $ip );
		$limit  = (int) $limit;
		$window = max( 1, (int) $window_seconds );

		if ( $limit <= 0 ) {
			return false;
		}

		if ( self::use_ext_object_cache() ) {
			$cache_key = $key . '_' . intdiv( time(), $window );
			if ( (int) wp_cache_get( $cache_key, self::CACHE_GROUP ) >= $limit ) {
				return false;
			}

			wp_cache_add( $cache_key, 0, self::CACHE_GROUP, $window + 1 );
			$new_count = (int) wp_cache_incr( $cache_key, 1, self::CACHE_GROUP );

			return $new_count <= $limit;
		}

		return (bool) self::with_lock(
			$key,
			static function () use ( $key, $limit, $window ) {
				$now = time();
				$row = get_transient( $key );

				if ( ! is_array( $row ) || ! isset( $row['count'], $row['until'] ) || (int) $row['until'] <= $now ) {
					$row = array(
						'count' => 0,
						'until' => $now + $window,
					);
				}

				if ( (int) $row['count'] >= $limit ) {
					return false;
				}

				++$row['count'];
				set_transient( $key, $row, max( 1, (int) $row['until'] - $now ) );

				return true;
			}
		);
	}

	/**
	 * Whether atomic external object-cache counter primitives are available.
	 *
	 * @return bool
	 */
	private static function use_ext_object_cache() {
		return function_exists( 'wp_using_ext_object_cache' )
			&& wp_using_ext_object_cache()
			&& function_exists( 'wp_cache_get' )
			&& function_exists( 'wp_cache_add' )
			&& function_exists( 'wp_cache_incr' );
	}

	/**
	 * Run a callback under a per-bucket MySQL advisory lock on the transient path.
	 *
	 * @param string   $key      Transient key.
	 * @param callable $callback Critical section callback.
	 * @return mixed
	 */
	private static function with_lock( $key, callable $callback ) {
		global $wpdb;

		$can_lock  = is_object( $wpdb ) && method_exists( $wpdb, 'get_var' ) && method_exists( $wpdb, 'prepare' );
		$lock_name = substr( 'penalis_event_rl_' . md5( (string) $key ), 0, 64 );
		$acquired  = false;

		if ( $can_lock ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic MySQL advisory lock for rate limiter.
			$acquired = '1' === (string) $wpdb->get_var(
				$wpdb->prepare( 'SELECT GET_LOCK( %s, %d )', $lock_name, self::LOCK_TIMEOUT )
			);
		}

		try {
			return $callback();
		} finally {
			if ( $acquired ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic MySQL advisory lock release.
				$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK( %s )', $lock_name ) );
			}
		}
	}

	/**
	 * Resolve client IP from REMOTE_ADDR, honoring proxy headers only when
	 * REMOTE_ADDR belongs to the configured trusted proxy list.
	 *
	 * @return string
	 */
	public static function client_ip() {
		$remote = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$cf_ip  = isset( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) : '';
		$xff    = isset( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) : '';

		$trusted = '';
		if ( class_exists( 'Penalis_Event_Schema' ) ) {
			$settings = Penalis_Event_Schema::settings();
			$trusted  = (string) ( $settings['trusted_proxies'] ?? '' );
		}

		return Penalis_Event_Policy::resolve_client_ip( $remote, $cf_ip, $xff, $trusted );
	}
}
