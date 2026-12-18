<?php
/** @package clicksyncr-for-campaign-monitor */
declare(strict_types=1);
namespace ClickSyncr\CampaignMonitor\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ApiHost {
	public static function allows( string $url ): bool {
		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || 'https' !== ( $parts['scheme'] ?? '' ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || ( isset( $parts['port'] ) && 443 !== $parts['port'] ) ) {
			return false;
		}
		$host = strtolower( Val::str( $parts['host'] ?? '' ) );
		return 'api.createsend.com' === $host || (bool) apply_filters( 'clicksyncr_cm_api_host_allowed', false, $host );
	}

	public static function base(): string {
		$base = Val::str( apply_filters( 'clicksyncr_cm_api_base_url', 'https://api.createsend.com' ) );
		return self::allows( $base ) ? rtrim( $base, '/' ) : 'https://api.createsend.com';
	}
}
