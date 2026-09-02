<?php
/**
 * Email notification system.
 *
 * @package LoginSentinel
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Rayetun_LSN_Notifications
 *
 * Sends transactional email alerts for security events.
 * All emails use wp_mail() so they respect any SMTP plugin.
 */
class Rayetun_LSN_Notifications {

	/** @var Rayetun_LSN_Notifications|null */
	private static ?Rayetun_LSN_Notifications $instance = null;

	/** @var Rayetun_LSN_Settings */
	private Rayetun_LSN_Settings $settings;

	/**
	 * Singleton accessor.
	 */
	public static function get_instance(): Rayetun_LSN_Notifications {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->settings = Rayetun_LSN_Settings::get_instance();
	}

	// -------------------------------------------------------------------------
	// Alert senders
	// -------------------------------------------------------------------------

	/**
	 * Send an alert when repeated failed login attempts are detected.
	 *
	 * @param string $username      Username that was attempted.
	 * @param string $ip            Client IP address.
	 * @param int    $attempt_count Number of attempts recorded.
	 */
	public function send_failed_login_alert( string $username, string $ip, int $attempt_count ): void {
		if ( ! $this->settings->email_alerts_enabled() ) {
			return;
		}

		$site_name = get_bloginfo( 'name' );
		$to        = $this->settings->get_alert_email();
		$subject   = sprintf(
			// translators: 1: site name, 2: username
			__( '[%1$s] Security Alert: Multiple Failed Logins for "%2$s"', 'sentrilog' ),
			$site_name,
			$username
		);

		$message = $this->build_email_header( __( 'Failed Login Alert', 'sentrilog' ) );
		$message .= $this->build_email_row( __( 'Username', 'sentrilog' ), esc_html( $username ) );
		$message .= $this->build_email_row( __( 'IP Address', 'sentrilog' ), esc_html( $ip ) );
		$message .= $this->build_email_row(
			__( 'Failed Attempts', 'sentrilog' ),
			esc_html( (string) $attempt_count )
		);
		$message .= $this->build_email_row(
			__( 'Time (UTC)', 'sentrilog' ),
			esc_html( gmdate( 'Y-m-d H:i:s' ) )
		);
		$message .= $this->build_email_row(
			__( 'Site URL', 'sentrilog' ),
			esc_url( home_url() )
		);
		$message .= $this->build_email_row(
			__( 'Manage Lockouts', 'sentrilog' ),
			'<a href="' . esc_url( admin_url( 'admin.php?page=login-sentinel-lockouts' ) ) . '">'
			. esc_html__( 'View Lockouts', 'sentrilog' ) . '</a>'
		);
		$message .= $this->build_email_footer();

		$this->send( $to, $subject, $message );
	}

	/**
	 * Send an alert when an IP is locked out.
	 *
	 * @param string $username Username that triggered the lockout.
	 * @param string $ip       IP address that has been locked out.
	 * @param int    $duration Lockout duration in minutes.
	 */
	public function send_lockout_alert( string $username, string $ip, int $duration ): void {
		if ( ! $this->settings->email_alerts_enabled() ) {
			return;
		}

		$site_name = get_bloginfo( 'name' );
		$to        = $this->settings->get_alert_email();
		$subject   = sprintf(
			// translators: 1: site name, 2: IP address
			__( '[%1$s] Security Alert: IP %2$s Has Been Locked Out', 'sentrilog' ),
			$site_name,
			$ip
		);

		$message = $this->build_email_header( __( 'IP Lockout Alert', 'sentrilog' ) );
		$message .= $this->build_email_row( __( 'Username', 'sentrilog' ), esc_html( $username ) );
		$message .= $this->build_email_row( __( 'IP Address', 'sentrilog' ), esc_html( $ip ) );
		$message .= $this->build_email_row(
			__( 'Lockout Duration', 'sentrilog' ),
			esc_html( Rayetun_LSN_Helpers::minutes_to_human( $duration ) )
		);
		$message .= $this->build_email_row(
			__( 'Time (UTC)', 'sentrilog' ),
			esc_html( gmdate( 'Y-m-d H:i:s' ) )
		);
		$message .= $this->build_email_row(
			__( 'Manage Lockouts', 'sentrilog' ),
			'<a href="' . esc_url( admin_url( 'admin.php?page=login-sentinel-lockouts' ) ) . '">'
			. esc_html__( 'View & Clear Lockouts', 'sentrilog' ) . '</a>'
		);
		$message .= $this->build_email_footer();

		$this->send( $to, $subject, $message );
	}

	/**
	 * Send a test email so admins can verify their notification config.
	 *
	 * @param string $to Recipient email address. Defaults to the configured alert email.
	 */
	public function send_test_email( string $to = '' ): bool {
		if ( '' === $to || ! is_email( $to ) ) {
			$to = $this->settings->get_alert_email();
		}

		$subject = sprintf(
			// translators: %s: site name
			__( '[%s] SentriLog — Test Email', 'sentrilog' ),
			get_bloginfo( 'name' )
		);
		$message  = $this->build_email_header( __( 'Test Notification', 'sentrilog' ) );
		$message .= '<p>' . esc_html__( 'This is a test email from SentriLog. If you received this, email alerts are working correctly.', 'sentrilog' ) . '</p>';
		$message .= $this->build_email_footer();

		return $this->send( $to, $subject, $message );
	}

	// -------------------------------------------------------------------------
	// Email building helpers
	// -------------------------------------------------------------------------

	/**
	 * Build the HTML email header block.
	 *
	 * @param string $title Alert title.
	 * @return string HTML snippet.
	 */
	private function build_email_header( string $title ): string {
		return '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body style="font-family:Arial,sans-serif;background:#f5f5f5;padding:20px;">'
			. '<div style="max-width:600px;margin:0 auto;background:#fff;border-radius:6px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);">'
			. '<div style="background:#1e293b;padding:24px 30px;">'
			. '<h2 style="color:#fff;margin:0;font-size:18px;">🔒 SentriLog — ' . esc_html( $title ) . '</h2>'
			. '<p style="color:#94a3b8;margin:4px 0 0;font-size:13px;">' . esc_html( get_bloginfo( 'name' ) ) . ' · ' . esc_html( home_url() ) . '</p>'
			. '</div>'
			. '<table style="width:100%;border-collapse:collapse;padding:0;">';
	}

	/**
	 * Build a single label/value table row.
	 *
	 * @param string $label Row label (already translated).
	 * @param string $value Row value (caller responsible for escaping).
	 * @return string HTML snippet.
	 */
	private function build_email_row( string $label, string $value ): string {
		return '<tr>'
			. '<td style="padding:12px 30px;background:#f8fafc;width:35%;font-size:13px;color:#64748b;font-weight:600;">'
			. esc_html( $label )
			. '</td>'
			. '<td style="padding:12px 30px;font-size:14px;color:#1e293b;">'
			. wp_kses( $value, array( 'a' => array( 'href' => array() ) ) )
			. '</td>'
			. '</tr>';
	}

	/**
	 * Build the email footer.
	 *
	 * @return string HTML snippet.
	 */
	private function build_email_footer(): string {
		return '</table>'
			. '<div style="padding:20px 30px;border-top:1px solid #e2e8f0;">'
			. '<p style="font-size:12px;color:#94a3b8;margin:0;">'
			. sprintf(
				// translators: %s: plugin settings URL
				esc_html__( 'This alert was sent by the SentriLog plugin. To manage notifications, visit %s.', 'sentrilog' ),
				'<a href="' . esc_url( admin_url( 'admin.php?page=login-sentinel-settings' ) ) . '" style="color:#3b82f6;">'
					. esc_html__( 'Plugin Settings', 'sentrilog' )
				. '</a>'
			)
			. '</p>'
			. '</div>'
			. '</div></body></html>';
	}

	/**
	 * Dispatch an HTML email via wp_mail().
	 *
	 * @param string $to      Recipient address.
	 * @param string $subject Subject line.
	 * @param string $message HTML body.
	 * @return bool Whether wp_mail() succeeded.
	 */
	private function send( string $to, string $subject, string $message ): bool {
		add_filter( 'wp_mail_content_type', array( $this, 'set_html_content_type' ) );
		$result = wp_mail( $to, $subject, $message );
		remove_filter( 'wp_mail_content_type', array( $this, 'set_html_content_type' ) );
		return $result;
	}

	/**
	 * Set the wp_mail content type to HTML.
	 *
	 * @return string MIME type.
	 */
	public function set_html_content_type(): string {
		return 'text/html';
	}
}
