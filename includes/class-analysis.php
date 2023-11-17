<?php 

namespace VENDOR\RECAPTCHA_GDPR_COMPLIANT;

defined( 'ABSPATH' ) or die( 'Are you ok?' );

/**
 * Class Dashboard_Widget: Reflects the module for adding a widget to the WP-Dashboard
 */

class Analysis
{
    /** Holding the instance of this class */
    public static $instance;

    /** Get an instance of the class
     * 
     */
    public static function getInstance()
    {
        require_once dirname( __FILE__ ) . '/class-option.php';

        if ( ! self::$instance instanceof self ) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /** Constructor of the class
     */
    public function __construct()
    {
        add_action( 'init', [ $this, 'run' ] );
    }

    /** When the plugin is running
     */
    public function run()
    {
        if( get_option( Option::POW_ANALYSIS_MODE ) && current_user_can( 'manage_options' ) ){
            add_action( 'wp_ajax_get_patterns', [ $this, 'get_patterns' ] );
            add_action( 'wp_ajax_nopriv_get_patterns', [ $this, 'get_patterns' ] );
            $ajax = defined('DOING_AJAX') && DOING_AJAX;
            if( ! $ajax ){
                add_action( 'wp_enqueue_scripts', [ $this, 'add_javascript' ], PHP_INT_MAX );
            }
        }
    }

    /** Function to get the patterns to apply the spam check to the frontend
     * 
     */
    public function get_patterns() {

        $existing_pattern = get_option( Option::POW_PARAMETER_PATTERN );
        $existing_lines_pattern = null;
        $existing_action = get_option( Option::POW_EXPLICIT_ACTION );
        $existing_lines_action = null;
        if( $existing_pattern )
            $existing_lines_pattern = preg_split( "/\r\n|\n|\r/", $existing_pattern );
        if( $existing_action )
            $existing_lines_action = preg_split('/\r\n|\n|\r/', get_option( Option::POW_EXPLICIT_ACTION ), -1, PREG_SPLIT_NO_EMPTY);
        
        error_log('test');

        $array_result = array(
            'patterns' => $existing_lines_pattern,
            'actions' => $existing_lines_action,
        );

        // Make your array as json
        wp_send_json( $array_result );

        // Don't forget to stop execution afterward.
        wp_die();

    }

    public function add_javascript() {
        // Register your script
        wp_register_script('recaptcha-gdpr-analysis', plugins_url('../scripts/recaptcha-gdpr-analysis.js', __FILE__ ), array(), '1.0', true);

        // Enqueue the script with the lowest priority
        wp_enqueue_script('recaptcha-gdpr-analysis');

        // Pass the PHP variable to the enqueued script
        wp_localize_script('recaptcha-gdpr-analysis', 'gdpr_compliant_recaptcha_localized', array(
            'admin_ajax' => admin_url( 'admin-ajax.php' )
        ));
    }

} 
?>