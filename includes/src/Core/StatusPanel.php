<?php
/**
 * @package   clicksyncr-for-campaign-monitor
 * @author    clicksyncr
 * @copyright 2026 ClickSyncr
 * @license   GPL-2.0-or-later
 */

declare(strict_types=1);

namespace ClickSyncr\CampaignMonitor\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


final class StatusPanel {

	private const SETTINGS_URL = 'https://login.createsend.com';
	private const LEARN_URL    = 'https://clicksyncr.com/integrations/campaignmonitor';

	public static function heading(): string {
		return __( 'Override for this form', 'clicksyncr-for-campaign-monitor' );
	}

	public static function status_label(): string {
		return __( 'Subscriber status', 'clicksyncr-for-campaign-monitor' );
	}

	public static function consent_label(): string {
		return __( 'Consent field', 'clicksyncr-for-campaign-monitor' );
	}

	public static function consent_placeholder(): string {
		return __( 'Not used', 'clicksyncr-for-campaign-monitor' );
	}

	public static function kept_state(): string {
		return '';
	}

	public static function consent_description(): string {
		return __( 'Ticked subscribes them. Unticked sends nothing to Campaign Monitor.', 'clicksyncr-for-campaign-monitor' );
	}

	public static function banner( string $api_key, string $group_id = '' ): string {
		return self::banner_for( Catalog::double_optin( $api_key, $group_id ) );
	}

	public static function intro( string $api_key, string $group_id = '' ): string {
		return self::banner( $api_key, $group_id ) . self::hinge_html();
	}

	public static function hinge_html(): string {
		return '<p style="margin:14px 0 2px;font-size:12px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#787c82">'
			. esc_html( self::heading() ) . '</p>';
	}

	/**
	 * @return array<string,string>
	 */
	public static function status_options( string $api_key, string $group_id = '' ): array {
		return self::status_options_for( Catalog::double_optin( $api_key, $group_id ) );
	}

	public static function banner_for( ?bool $double_optin ): string {
		switch ( true ) {
			case true === $double_optin:
				$state = __( 'On', 'clicksyncr-for-campaign-monitor' );
				break;
			case false === $double_optin:
				$state = __( 'Off', 'clicksyncr-for-campaign-monitor' );
				break;
			default:
				$state = __( 'No list selected', 'clicksyncr-for-campaign-monitor' );
				break;
		}

		switch ( true ) {
			case true === $double_optin:
				$outcome = __( 'New subscribers must confirm by email before they join the list.', 'clicksyncr-for-campaign-monitor' );
				break;
			case false === $double_optin:
				$outcome = __( 'New subscribers join the list right away.', 'clicksyncr-for-campaign-monitor' );
				break;
			default:
				$outcome = __( 'Select a list to see its opt-in setting. The list decides whether Campaign Monitor sends a confirmation email.', 'clicksyncr-for-campaign-monitor' );
				break;
		}

		$badge = true === $double_optin
			? 'background:#eafaf1;border-color:#b6ecd0;color:#068a4b'
			: 'background:#fff;border-color:#c3c4c7;color:#50575e';

		return '<div style="border:1px solid #c5d9ed;background:#f0f6fc;border-radius:6px;padding:12px 14px;margin:12px 0">'
			. '<div style="font-size:11px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#135e96">'
			. esc_html__( 'Your list\'s Campaign Monitor setting', 'clicksyncr-for-campaign-monitor' )
			. '</div>'
			. '<p style="margin:8px 0 0;font-size:14px"><strong>'
			. esc_html__( 'Double opt-in', 'clicksyncr-for-campaign-monitor' )
			. '</strong> <span style="' . esc_attr( $badge ) . ';border-width:1px;border-style:solid;border-radius:999px;padding:1px 9px;font-size:11px;font-weight:700">'
			. esc_html( $state )
			. '</span></p>'
			. '<p style="margin:6px 0 0;color:#50575e">' . esc_html( $outcome ) . '</p>'
			. '<p style="margin:9px 0 0">'
			. '<a href="' . esc_url( self::SETTINGS_URL ) . '" target="_blank" rel="noopener">'
			. esc_html__( 'Change in Campaign Monitor', 'clicksyncr-for-campaign-monitor' ) . ' &#8599;</a>'
			. '<span style="display:inline-block;width:16px"></span>'
			. '<a href="' . esc_url( self::LEARN_URL ) . '" target="_blank" rel="noopener">'
			. esc_html__( 'Learn more', 'clicksyncr-for-campaign-monitor' ) . ' &#8599;</a>'
			. '</p></div>';
	}

	/**
	 * @return array<string,string>
	 */
	public static function status_options_for( ?bool $double_optin ): array {
		return array(
			StatusPreference::Account     => __( 'Use list setting (Campaign Monitor decides)', 'clicksyncr-for-campaign-monitor' ),
			StatusPreference::Active      => __( 'Added, honoring the list\'s opt-in setting', 'clicksyncr-for-campaign-monitor' ),
			StatusPreference::Unconfirmed => __( 'Not synced - nothing is sent to Campaign Monitor', 'clicksyncr-for-campaign-monitor' ),
		);
	}

	public static function confirmation_setting(): string {
		return 'list';
	}

	public static function confirmation_managed(): string {
		return __( 'Confirmed opt-in, Campaign Monitor\'s double opt-in, is a setting of each list.', 'clicksyncr-for-campaign-monitor' );
	}

	public static function confirmation_note(): string {
		return __( 'Campaign Monitor subscribers are Active, Unconfirmed, Unsubscribed, Bounced or Deleted. On a confirmed opt-in list, new subscribers start Unconfirmed and get a verification email; the API cannot skip it.', 'clicksyncr-for-campaign-monitor' );
	}

	public static function status_explanation(): string {
		return __( 'Use list setting and Added both hand the subscriber to the list, which applies its own opt-in. Not synced sends nothing to Campaign Monitor. When a consent field is chosen, it decides instead: see Consent field.', 'clicksyncr-for-campaign-monitor' );
	}
}
