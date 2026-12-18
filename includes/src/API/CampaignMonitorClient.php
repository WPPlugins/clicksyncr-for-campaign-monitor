<?php
/**
 * @package   clicksyncr-for-campaign-monitor
 * @author    clicksyncr
 * @copyright 2026 ClickSyncr
 * @license   GPL-2.0-or-later
 */

declare(strict_types=1);

namespace ClickSyncr\CampaignMonitor\API;

use ClickSyncr\CampaignMonitor\Core\SubscriberStatus;
use ClickSyncr\CampaignMonitor\Core\Val;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class CampaignMonitorClient {

	/**
	 * @readonly
	 */
	private string $api_key;
	private const API_BASE = 'https://api.createsend.com/api/v3.3';

	public function __construct( string $api_key ) {
		$this->api_key = $api_key;
	}

	/**
	 * @return array{success:bool,message:string,data:array<mixed>}
	 */
	public function test(): array {
		$response = $this->get( '/clients.json' );

		return array(
			'success' => $response['success'],
			'message' => $response['success']
				? __( 'Successfully connected to Campaign Monitor', 'clicksyncr-for-campaign-monitor' )
				: Val::str_or( $response['message'], __( 'Failed to connect to Campaign Monitor', 'clicksyncr-for-campaign-monitor' ) ),
			'data'    => $response['data'],
		);
	}

	/**
	 * @return array{success:bool,message:string,data:array<mixed>}
	 */
	public function get_groups(): array {
		$clients = $this->get( '/clients.json' );
		if ( ! $clients['success'] ) {
			return array(
				'success' => false,
				'message' => $clients['message'],
				'data'    => array(),
			);
		}

		$rows = array();
		foreach ( Val::arr( $clients['data'] ?? null ) as $client ) {
			$client    = Val::arr( $client );
			$client_id = Val::str( $client['ClientID'] ?? '' );
			if ( '' === $client_id ) {
				continue;
			}

			$lists = $this->get( '/clients/' . rawurlencode( $client_id ) . '/lists.json' );
			if ( ! $lists['success'] ) {
				continue;
			}

			foreach ( Val::arr( $lists['data'] ?? null ) as $list ) {
				$list = Val::arr( $list );
				$id   = Val::str( $list['ListID'] ?? '' );
				if ( '' === $id ) {
					continue;
				}

				$rows[] = array(
					'id'     => $id,
					'name'   => Val::str( $list['Name'] ?? '' ),
					'client' => Val::str( $client['Name'] ?? '' ),
				);
			}
		}

		return array(
			'success' => true,
			'message' => '',
			'data'    => array( 'data' => $rows ),
		);
	}

	/**
	 * @return array{success:bool,message:string,data:array<mixed>}
	 */
	public function get_group( string $group_id ): array {
		$response = $this->get( '/lists/' . rawurlencode( $group_id ) . '.json' );
		if ( ! $response['success'] ) {
			return array(
				'success' => false,
				'message' => $response['message'],
				'data'    => array(),
			);
		}

		$detail = $response['data'];
		$flag   = $detail['ConfirmedOptIn'] ?? null;

		return array(
			'success' => true,
			'message' => '',
			'data'    => array(
				'id'     => $group_id,
				'name'   => Val::str( $detail['Title'] ?? '' ),
				'opt_in' => is_bool( $flag ) ? ( $flag ? 'double' : 'single' ) : '',
			),
		);
	}

	/**
	 * @return array{success:bool,message:string,data:array<mixed>}
	 */
	public function get_fields( string $group_id = '' ): array {
		if ( '' === $group_id ) {
			return array(
				'success' => true,
				'message' => '',
				'data'    => array( 'data' => array() ),
			);
		}

		$response = $this->get( '/lists/' . rawurlencode( $group_id ) . '/customfields.json' );
		if ( ! $response['success'] ) {
			return array(
				'success' => false,
				'message' => $response['message'],
				'data'    => array(),
			);
		}

		$rows = array(
			array(
				'key'  => 'Name',
				'name' => __( 'Name', 'clicksyncr-for-campaign-monitor' ),
				'type' => 'text',
			),
		);
		foreach ( Val::arr( $response['data'] ?? null ) as $field ) {
			$field = Val::arr( $field );
			$key   = trim( Val::str( $field['Key'] ?? '' ), '[]' );
			if ( '' === $key || 'Name' === $key || 'email' === strtolower( $key ) ) {
				continue;
			}
			$rows[] = array(
				'key'  => $key,
				'name' => Val::str_or( $field['FieldName'] ?? '', $key ),
				'type' => ( function () use ( $field ) {
					switch ( Val::str( $field['DataType'] ?? '' ) ) {
						case 'Number':
							return 'number';
						case 'Date':
							return 'date';
						default:
							return 'text';
					}
				} )(),
			);
		}

		return array(
			'success' => true,
			'message' => '',
			'data'    => array( 'data' => $rows ),
		);
	}

	/**
	 * @param array<array-key,mixed>  $subscriber_data Keyed by field key, plus 'email'.
	 * @param array<string,string> $field_types     Key => type; display hints only.
	 * @return array<array-key,mixed>
	 */
	public function subscribe(
		string $group_id,
		array $subscriber_data,
		array $field_types = array(),
		?string $status = SubscriberStatus::Active
	): array {
		unset( $field_types );

		$email = sanitize_email( Val::str( $subscriber_data['email'] ?? '' ) );
		if ( '' === $email ) {
			return array(
				'success' => false,
				'message' => __( 'Email is required', 'clicksyncr-for-campaign-monitor' ),
			);
		}

		if ( 1 !== preg_match( '/^[a-f0-9]{32}$/i', $group_id ) ) {
			return array(
				'success' => false,
				'message' => __( 'No Campaign Monitor list selected', 'clicksyncr-for-campaign-monitor' ),
			);
		}

		if ( SubscriberStatus::Unconfirmed === $status ) {
			return array(
				'success' => true,
				'skipped' => true,
				'message' => '',
				'data'    => array( 'skipped_consent' => true ),
			);
		}

		$payload = array(
			'EmailAddress'   => $email,
			'ConsentToTrack' => 'Yes',
			'Resubscribe'    => true,
		);

		$custom_fields = array();
		foreach ( $subscriber_data as $key => $value ) {
			$value = sanitize_text_field( Val::flat( $value ) );
			if ( 'email' === $key || '' === $value ) {
				continue;
			}
			if ( 'Name' === $key ) {
				$payload['Name'] = $value;
			} else {
				$custom_fields[] = array(
					'Key'   => '[' . (string) $key . ']',
					'Value' => $value,
				);
			}
		}
		if ( array() !== $custom_fields ) {
			$payload['CustomFields'] = $custom_fields;
		}

		$result = $this->request( 'POST', '/subscribers/' . rawurlencode( $group_id ) . '.json', $payload );

		if ( ! $result['success'] ) {
			return $result;
		}

		return array(
			'success' => true,
			'message' => '',
			'data'    => array(
				'email'   => Val::str( $result['data']['__scalar'] ?? $email ),
				'list_id' => $group_id,
			),
		);
	}

	/**
	 * @return array{success:bool,message:string,data:array<mixed>}
	 */
	private function get( string $endpoint ): array {
		return $this->request( 'GET', $endpoint );
	}

	/**
	 * @param array<array-key,mixed> $data
	 * @return array{success:bool,message:string,data:array<mixed>}
	 */
	private function request( string $method, string $endpoint, array $data = array() ): array {
		$args = array(
			'method'     => $method,
			'headers'    => array(
				'Authorization' => 'Basic ' . base64_encode( $this->api_key . ':x' ),
				'Content-Type'  => 'application/json',
				'Accept'        => 'application/json',
			),
			'timeout'    => 30,
			'user-agent' => 'ClickSyncr-CampaignMonitor/' . SYNCR_CM_VER . ' (WordPress)',
		);

		if ( array() !== $data && in_array( $method, array( 'POST', 'PUT' ), true ) ) {
			$body = wp_json_encode( $data );
			if ( ! is_string( $body ) ) {
				return array(
					'success' => false,
					'message' => __( 'Failed to encode request', 'clicksyncr-for-campaign-monitor' ),
					'data'    => array(),
				);
			}
			$args['body'] = $body;
		}

		$url      = self::API_BASE . $endpoint;
		$response = wp_remote_request( $url, $args );

		return $this->parse_response( $response );
	}

	/**
	 * @param array<mixed>|\WP_Error $response
	 * @return array{success:bool,message:string,data:array<mixed>}
	 */
	private function parse_response( $response ): array {
		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'message' => $response->get_error_message(),
				'data'    => array(),
			);
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		$body        = (string) wp_remote_retrieve_body( $response );
		$decoded     = '' !== $body ? json_decode( $body, true ) : array();
		$data        = is_array( $decoded ) ? $decoded : array( '__scalar' => Val::str( Val::flat( $decoded ) ) );

		if ( in_array( $status_code, array( 200, 201, 202, 204 ), true ) ) {
			return array(
				'success' => true,
				'message' => '',
				'data'    => $data,
			);
		}

		return array(
			'success' => false,
			'message' => Val::str_or( Val::str( $data['Message'] ?? '' ), __( 'API request failed', 'clicksyncr-for-campaign-monitor' ) ),
			'data'    => $data,
		);
	}
}
