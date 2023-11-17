<?php
	
	/**
	 * 
	 * Plugin Name: GDPR Compliant ReCaptcha for all forms
	 * Plugin URI: https://programmiere.de/
	 * Description: This plugin protects all forms and logins against spam and brute-force attacks. Invisible, GDPR compliant and user input is not required.
	 * Version: 3.0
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

		/** Holding an instance of the class Scoring */
		private $instance_scoring;

		/** Holding an instance of the class Dashboard_Widget */
		private $dashboard_widget;

		/** Holding an instance of the class Settings_Menu */
		private $instance_settings_menu;

		/** An array of options in order to control the plugin */
		private $options;

		/** Get an instance of the class
		 * 
		 */
		public static function getInstance()
		{
			require_once dirname( __FILE__ ) . '/includes/class-option.php';
			require_once dirname( __FILE__ ) . '/includes/class-message-page.php';
			require_once dirname( __FILE__ ) . '/includes/class-stamp.php';
			require_once dirname( __FILE__ ) . '/includes/class-settings-menu.php';
			require_once dirname( __FILE__ ) . '/includes/class-dashboard-widget.php';

			if ( ! self::$instance instanceof self ) {
				self::$instance = new self();
			}

			return self::$instance;
		}

		/** Constructor of the class
		 */
		private function __construct()
		{
			$this->activate();
			$this->instance_stamp = new Stamp();
			add_action( 'admin_init', [ $this, 'gdpr_compliant_recaptcha_state_assets'], 10, 1 );
			add_action( 'activated_plugin', [ $this, 'activated' ] );
			$this->instance_message_page = new Message_Page();
			$this->instance_settings_menu = new Settings_Menu();
			$this->dashboard_widget = new Dashboard_Widget();
			if ( ! defined( 'GDPR_COMPLIANT_RECAPTCHA' ) ) {
				// in main plugin file 
				define( 'GDPR_COMPLIANT_RECAPTCHA', plugin_basename( __FILE__ ) );
			}
			//add_action('plugins_loaded', [$this, 'localization']);
		}

		function localization() {
			load_plugin_textdomain( 'gdpr-compliant-recaptcha-for-all-forms', false, basename( dirname( __FILE__ ) ) . '/languages' );
		}

		/** Include the Javascript for proof of work calculation on the client-side
		 */
		public function gdpr_compliant_recaptcha_state_assets() {
			global $pagenow;

			if ( $pagenow === 'plugins.php' ) {
				wp_enqueue_script('wp-deactivation-message', plugins_url('/scripts/recaptcha-gdpr-pro-state.js', __FILE__ ), [], '1.0.0', true );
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
			//Table for the spam-check-stamps
			$table_name_stamp = $wpdb->prefix.'recaptcha_gdpr_stamp_rgs';
			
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

			$query = $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table_name_stamp ) );
			//Check whether the table exists already
			if ( ! $wpdb->get_var( $query ) == $table_name_stamp ) {

				$results = $wpdb->query( "
					CREATE TABLE ".$table_name_stamp." (
					rgs_id INT AUTO_INCREMENT NOT NULL
					, rgs_ip VARCHAR(255)
					, rgs_stamp VARCHAR(255)
					, rgs_time DATETIME
					, PRIMARY KEY (rgs_id)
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
				$admin_Url = admin_url('options-general.php' . Option::PAGE_QUERY);
				exit( wp_redirect( $admin_Url ) );
			}
		}

	}

	$start_register = RCM_Main::getInstance();

	register_activation_hook( __FILE__, [ $start_register, 'activate' ] );
	register_deactivation_hook( __FILE__, [ $start_register, 'deactivate' ] );

?>