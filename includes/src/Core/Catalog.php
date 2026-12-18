<?php
/**
 * @package   clicksyncr-for-campaign-monitor
 * @author    clicksyncr
 * @copyright 2026 ClickSyncr
 * @license   GPL-2.0-or-later
 */

declare(strict_types=1);

namespace ClickSyncr\CampaignMonitor\Core;

use ClickSyncr\CampaignMonitor\API\CampaignMonitorClient;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Catalog {

	private const TTL_SUCCESS  = 900;
	private const TTL_COOLDOWN = 120;
	private const TIMEOUT      = 8;

	/**
	 * @return array<int,mixed>
	 */
	public static function groups( string $api_key ): array {
		return array_values( self::cached( $api_key, 'groups' ) );
	}

	/**
	 * @return array<int,mixed>
	 */
	public static function fields( string $api_key, string $group_id = '' ): array {
		if ( '' !== $group_id ) {
			return array_values( self::cached( $api_key, 'fields_' . $group_id ) );
		}

		$union = array();
		foreach ( self::groups( $api_key ) as $group ) {
			$id = Val::str( Val::arr( $group )['id'] ?? '' );
			if ( '' === $id ) {
				continue;
			}
			foreach ( self::fields( $api_key, $id ) as $row ) {
				$row = Val::arr( $row );
				$key = Val::str( $row['key'] ?? '' );
				if ( '' !== $key && ! isset( $union[ $key ] ) ) {
					$union[ $key ] = $row;
				}
			}
		}
		return array_values( $union );
	}

	public static function double_optin( string $api_key, string $group_id = '' ): ?bool {
		if ( '' === $api_key || '' === $group_id ) {
			return null;
		}

		$row = self::cached( $api_key, 'doi_' . $group_id );

		switch ( Val::str( $row['opt_in'] ?? '' ) ) {
			case 'double':
				return true;
			case 'single':
				return false;
			default:
				return null;
		}
	}

	/**
	 * @return array<string,string>
	 */
	public static function group_options( string $api_key ): array {
		$options = array();
		foreach ( self::groups( $api_key ) as $group ) {
			$group = Val::arr( $group );
			$id    = Val::str( $group['id'] ?? '' );
			if ( '' !== $id ) {
				$options[ $id ] = self::group_label(
					Val::str_or( $group['name'] ?? '', $id ),
					Val::str_or( $group['client'] ?? '', __( 'Campaign Monitor', 'clicksyncr-for-campaign-monitor' ) )
				);
			}
		}
		return $options;
	}

	public static function group_label( string $name, string $client_label ): string {
		return sprintf(
			/* translators: 1: list name, 2: owning client name */
			__( '%1$s (%2$s)', 'clicksyncr-for-campaign-monitor' ),
			$name,
			$client_label
		);
	}

	/**
	 * @return array<string,string>
	 */
	public static function mappable_fields( string $api_key, string $group_id = '' ): array {
		return array_map(
			static fn ( array $f ): string => $f['label'],
			self::mappable_fields_typed( $api_key, $group_id )
		);
	}

	/**
	 * @return array<string,array{label:string,type:string}>
	 */
	public static function mappable_fields_typed( string $api_key, string $group_id = '' ): array {
		$fields = array();
		foreach ( self::fields( $api_key, $group_id ) as $field ) {
			$field = Val::arr( $field );
			$key   = Val::str( $field['key'] ?? '' );
			if ( '' !== $key && 'email' !== $key ) {
				$fields[ $key ] = array(
					'label' => Val::str_or( $field['name'] ?? '', $key ),
					'type'  => Val::str_or( $field['type'] ?? '', 'text' ),
				);
			}
		}
		return $fields;
	}

	public static function label_with_type( string $label, string $type ): string {
		return $label . ' · [' . ( '' !== $type ? $type : 'text' ) . ']';
	}

	/**
	 * @return array<string,string>
	 */
	public static function field_types( string $api_key, string $group_id = '' ): array {
		$types = array();
		foreach ( self::fields( $api_key, $group_id ) as $field ) {
			$field = Val::arr( $field );
			$key   = Val::str( $field['key'] ?? '' );
			if ( '' !== $key ) {
				$types[ $key ] = Val::str_or( $field['type'] ?? '', 'text' );
			}
		}
		return $types;
	}

	/**
	 * @return array<string,string>
	 */
	public static function field_names( string $api_key, string $group_id = '' ): array {
		$names = array();
		foreach ( self::fields( $api_key, $group_id ) as $field ) {
			$field = Val::arr( $field );
			$key   = Val::str( $field['key'] ?? '' );
			if ( '' !== $key ) {
				$names[ $key ] = Val::str_or( $field['name'] ?? '', $key );
			}
		}
		return $names;
	}

	public static function cache_key( string $what, string $api_key ): string {
		return 'syncr_cm_cat_' . hash( 'sha256', $what . '|' . $api_key );
	}

	/**
	 * @return \Closure(array<string,mixed>):array<string,mixed>
	 */
	private static function timeout_cap(): \Closure {
		return static function ( array $args ): array {
			$args['timeout'] = min( (float) ( $args['timeout'] ?? self::TIMEOUT ), (float) self::TIMEOUT );
			return $args;
		};
	}

	/**
	 * @return array<mixed>
	 */
	private static function cached( string $api_key, string $what ): array {
		if ( '' === $api_key ) {
			return array();
		}

		$transient = self::cache_key( $what, $api_key );
		$cached    = get_transient( $transient );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$cap = self::timeout_cap();
		add_filter( 'http_request_args', $cap, 99 );

		$client = new CampaignMonitorClient( $api_key );
		if ( strncmp( $what, 'doi_', strlen( 'doi_' ) ) === 0 ) {

			$response = $client->get_group( (string) substr( $what, 4 ) );
			$row      = Val::arr( $response['data'] ?? null );
			set_transient( $transient, $row, ! empty( $response['success'] ) ? self::TTL_SUCCESS : self::TTL_COOLDOWN );
			remove_filter( 'http_request_args', $cap, 99 );

			return $row;
		}
		$response = strncmp( $what, 'fields_', strlen( 'fields_' ) ) === 0
			? $client->get_fields( (string) substr( $what, 7 ) )
			: $client->get_groups();

		remove_filter( 'http_request_args', $cap, 99 );

		$success = ! empty( $response['success'] );
		$rows    = Val::arr( $response['data']['data'] ?? null );

		set_transient( $transient, $rows, $success ? self::TTL_SUCCESS : self::TTL_COOLDOWN );

		return $rows;
	}

	/**
	 * @return array{success:bool,message:string,data:array<mixed>}
	 */
	public static function panel_response( string $api_key, string $what ): array {
		$transient = self::cache_key( 'panel_' . $what, $api_key );
		$cached    = get_transient( $transient );
		if ( is_array( $cached ) && ! empty( $cached['success'] ) ) {
			return array(
				'success' => true,
				'message' => '',
				'data'    => Val::arr( $cached['data'] ?? null ),
			);
		}

		$cap = self::timeout_cap();
		add_filter( 'http_request_args', $cap, 99 );

		$client   = new CampaignMonitorClient( $api_key );
		$response = strncmp( $what, 'fields_', strlen( 'fields_' ) ) === 0
			? $client->get_fields( (string) substr( $what, strlen( 'fields_' ) ) )
			: $client->get_groups();

		remove_filter( 'http_request_args', $cap, 99 );

		if ( ! empty( $response['success'] ) ) {
			set_transient( $transient, $response, self::TTL_SUCCESS );
			set_transient( self::cache_key( $what, $api_key ), Val::arr( $response['data']['data'] ?? null ), self::TTL_SUCCESS );
		}

		return $response;
	}

	/** @return list<array{value:string,label:string,group:string}> */
	public static function rule_targets( string $api_key ): array {
		unset( $api_key );
		return array();
	}
}
