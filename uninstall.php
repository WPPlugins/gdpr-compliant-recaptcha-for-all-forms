<?php

namespace VENDOR\RECAPTCHA_GDPR_COMPLIANT;

if ( ! defined('WP_UNINSTALL_PLUGIN' ) ) {
    die( 'Are you ok?' );
}

/** Class Uninstall
 * 
 */
class Uninstall
{
    /**
     * @return void
     */
    public static function run()
    {
        require_once dirname( __FILE__ ) . '/includes/class-option.php';

        $constants = (new \ReflectionClass(Option::class))->getConstants();

        foreach ( $constants as $constant ) {
            $constPrefix = substr( $constant, 0, strlen( Option::PREFIX ) );

            if ( $constPrefix === Option::PREFIX ) {
                delete_option( $constant );
            }
        }

        global $wpdb;
        $table_name_mail = 'recaptcha_gdpr_message_rgm';
        $table_name_details = 'recaptcha_gdpr_details_rgd';

        $query = $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table_name_mail ) );

        if ( ! $wpdb->get_var( $query ) == $table_name_mail ) {

            $results = $wpdb->query( "
                    DROP TABLE ".$wpdb->prefix."recaptcha_gdpr_message_rgm;
            " );

        }

        
        $query = $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table_name_details ) );

        if ( ! $wpdb->get_var( $query ) == $table_name_details ) {

            $results = $wpdb->query( "
                DROP TABLE ".$wpdb->prefix."recaptcha_gdpr_details_rgd;
            " );
        }
    }
}

Uninstall::run();
