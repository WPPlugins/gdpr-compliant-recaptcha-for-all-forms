<?php
	
	/**
	 * 
	 * Plugin Name: GDPR Compliant ReCaptcha for all forms
	 * Plugin URI: https://programmiere.de/
	 * Description: This plugin protects all forms and logins against spam and brute-force attacks. Invisible, GDPR compliant and user input is not required.
	 * Version: 1.4.1
	 * Requires at least: 4.8+
	 * Requires PHP: PHP-Version 5.6+
	 * Author: Matthias Nordwig
	 * Author URI: https://programmiere.de
	 * Text Domain: wordpress.org/plugins/gdpr-compliant-recaptcha-for-all-forms
	 * License: GPLv2
	 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
	 * 
	 */

	namespace VENDOR\RECAPTCHA_GDPR_COMPLIANT;

	defined( 'ABSPATH' ) or die( 'Are you ok?' );

	/** Class Core
	 * 
	 */
	class RCM_Main
	{

		/** Holding the instance of this class */
		public static $instance;

		/** Holding an instance of the class Message_Page */
		private $instance_message_page;

		/** Holding an instance of the class Stamp */
		private $instance_stamp;

		/** Holding an instance of the class Settings_Menu */
		private $instance_settings_menu;

		/** An array of options in order to control the plugin */
		private $options;

		/** Get an instance of the class
		 * 
		 */
		public static function getInstance(): RCM_Main
		{
			require_once dirname( __FILE__ ) . '/includes/class-option.php';
			require_once dirname( __FILE__ ) . '/includes/class-message-page.php';
			require_once dirname( __FILE__ ) . '/includes/class-stamp.php';
			require_once dirname( __FILE__ ) . '/includes/class-settings-menu.php';

			if ( ! self::$instance instanceof self ) {
				self::$instance = new self();
			}

			return self::$instance;
		}

		/** Constructor of the class
		 */
		private function __construct()
		{
			add_action( 'admin_init', [ $this, 'gdpr_compliant_recaptcha_state_assets'], 10, 1 );
			add_action( 'activated_plugin', [ $this, 'activated' ] );
			add_action( 'upgrader_process_complete', [ $this, 'gdpr_compliant_recaptcha_upgrade_complete' ], 10, 2 );
			$this->instance_message_page = new Message_Page();
			$this->instance_stamp = new Stamp();
			$this->instance_settings_menu = new Settings_Menu();
			//add_action('plugins_loaded', [$this, 'localization']);
		}

		function localization() {
			load_plugin_textdomain( 'gdpr-compliant-recaptcha-for-all-forms', false, basename( dirname( __FILE__ ) ) . '/languages' );
		}

		/**Update version */
		function gdpr_compliant_recaptcha_upgrade_complete( $upgrader_object, $options ) {
			$current_user = wp_get_current_user();
			$plugin_name = 'gdpr-compliant-recaptcha-for-all-forms/recaptcha-gdpr-compliant.php';
			
			// Check if the upgrade process was for our plugin
			if ( isset( $options['action'] ) && $options['action'] === 'update' && isset( $options['type'] ) && $options['type'] === 'plugin' && isset( $options['plugins'] ) ) {
				$test='';
				foreach ( $options['plugins'] as $plugin ) {
					if ( $plugin === $plugin_name ) {
						if ( ! get_option( Option::POW_KEY ) ){
							$plugin_version =  get_plugin_data( __FILE__ )['Version'];
							//Wenn Erstinstallation
							$site_url = home_url();
							//Hash domain name to keep privacy. The hash is used as unique key for each instance
							$domain_name = hash( 'sha256', parse_url( $site_url, PHP_URL_HOST ) );
							update_option( Option::POW_KEY, $domain_name );
							$data = array(
								'grp_long_id' => $domain_name,
								'grp_state' => 'installed',
								'grp_current_version' => $plugin_version,
							);
							$options = array(
								'body' => http_build_query($data),
								'headers' => array(
									'Content-Type' => 'application/x-www-form-urlencoded'
								)
							);
							$response = wp_remote_post('https://programmiere.de/GDPRCompliantRecaptcha/install.php', $options);
						}else{
							// Upgrade process was for our plugin, send information to server
							$data = array(
								'grp_long_id' => get_option( Option::POW_KEY ),
								'grp_state' => 'updated',
								'grp_current_version' => get_option( Option::POW_VERSION ),
								'grp_reason_long' => '',
								'grp_reason_short' => '',
							);
							$options = array(
								'body' => http_build_query($data),
								'headers' => array(
									'Content-Type' => 'application/x-www-form-urlencoded'
								)
							);
							$response = wp_remote_post('https://programmiere.de/GDPRCompliantRecaptcha/update.php', $options);
						}
					}
				}
			}
		}

		/** Include the Javascript for proof of work calculation on the client-side
		 */
		public function gdpr_compliant_recaptcha_state_assets() {
			global $pagenow;

			if ( $pagenow === 'plugins.php' ) {
				update_option( Option::POW_VERSION, get_plugin_data( __FILE__ )[ 'Version' ] );
				wp_enqueue_script('wp-deactivation-message', plugins_url('/scripts/recaptcha-gdpr-pro-state.js', __FILE__ ), [], '1.0.0', true );
				$script_params = array(
					'key' => get_option( Option::POW_KEY ),
					'version' => get_plugin_data( __FILE__ )['Version'],
				);
				wp_localize_script( 'wp-deactivation-message', 'script_params', $script_params );
			}
		}

		/** Activation of the plugin */
		public function activate(){
			//Create tables to save messages
			global $wpdb;
			//Table for message with standard metainformation
			$table_name_mail = $wpdb->prefix.'recaptcha_gdpr_message_rgm';
			//Table for details for flexible amount of information
			$table_name_details = $wpdb->prefix.'recaptcha_gdpr_details_rgd';
			
			$query = $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table_name_mail ) );
			//Check whether the table exists already
			if ( ! $wpdb->get_var( $query ) == $table_name_mail ) {

				$results = $wpdb->query( "
					CREATE TABLE ".$table_name_mail." (
					rgm_id INT AUTO_INCREMENT NOT NULL
					, rgm_type INT
					, rgm_date DATETIME
					, rgm_title VARCHAR(21844)
					, PRIMARY KEY (rgm_id)
					) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
				");

			}
			
			$query = $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table_name_details ) );
			//Check whether the table exists already
			if ( ! $wpdb->get_var( $query ) == $table_name_details ) {

				$results = $wpdb->query( "
					CREATE TABLE ".$table_name_details." (
					rgd_id INT AUTO_INCREMENT NOT NULL
					, rgm_id INT
					, rgd_attribute VARCHAR(21844)
					, rgd_value VARCHAR(21844)
					, PRIMARY KEY (rgd_id)
					) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
				");

			}

		}

		/** Deactivation of the plugin */
		public function deactivate(){
			flush_rewrite_rules();
		}

		/** On activation go to settings menu*/
		public function activated( string $plugin ){
			/** On activation */
			if ( $plugin === plugin_basename( __FILE__ ) ) {
				$plugin_version =  get_plugin_data( __FILE__ )['Version'];
				if ( ! get_option( Option::POW_INSTALLED ) ){
				//Wenn Erstinstallation
					$site_url = home_url();
					$domain_name = hash( 'sha256', parse_url( $site_url, PHP_URL_HOST ) );
					update_option( Option::POW_KEY, $domain_name );
					$data = array(
						'grp_long_id' => $domain_name,
						'grp_state' => 'installed',
						'grp_current_version' => $plugin_version,
					);
					$options = array(
						'body' => http_build_query($data),
						'headers' => array(
							'Content-Type' => 'application/x-www-form-urlencoded'
						)
					);
					$response = wp_remote_post('https://programmiere.de/GDPRCompliantRecaptcha/install.php', $options);
				}else{
				//Wenn erneute Aktivierung
					$data = array(
						'grp_long_id' => get_option( Option::POW_KEY ),
						'grp_state' => 'reactivated',
						'grp_current_version' => $plugin_version,
						'grp_reason_long' => '',
						'grp_reason_short' => '',
					);
					$options = array(
						'body' => http_build_query($data),
						'headers' => array(
							'Content-Type' => 'application/x-www-form-urlencoded'
						)
					);
					$response = wp_remote_post('https://programmiere.de/GDPRCompliantRecaptcha/update.php', $options);
				}

				$admin_Url = admin_url('options-general.php' . Option::PAGE_QUERY);

				exit( wp_redirect( $admin_Url ) );
			}
		}

	}

	$start_register = RCM_Main::getInstance();

	register_activation_hook( __FILE__, [ $start_register, 'activate' ] );
	register_deactivation_hook( __FILE__, [ $start_register, 'deactivate' ] );

?>