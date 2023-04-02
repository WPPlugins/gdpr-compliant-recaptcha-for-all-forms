<?php 

namespace VENDOR\RECAPTCHA_GDPR_COMPLIANT;

defined( 'ABSPATH' ) or die( 'Are you ok?' );

/**
 * Class Stamp: Each instance of that class is intended to hold the Stamp and all checks arount it
 * 
 */
class Stamp
{
    /** Holding the instance of this class */
    public static $instance;

    /** String that holds the spam-information */
    private $plugin_spam;

    /** Get an instance of the class
     * 
     */
    public static function getInstance(): Message_Page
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
        add_action( 'wp_head', [ $this, 'add_script_to_header' ], 10 );
        if( get_option( Option::POW_BLOCK_LOGIN ) ){
            add_action( 'login_head', [ $this, 'add_script_to_login_header' ], 10 );
            add_action( 'wp_signon', [ $this, 'pre_process_submission'], 1, 1 );
            add_action( 'wp_authenticate_user', [ $this, 'pre_process_submission'], 1, 1 );
            add_action( 'check_passwords',[ $this, 'pre_process_submission' ], 1, 1 );
            add_action( 'password_reset',[ $this, 'pre_process_submission' ], 1, 1 );
            if( defined( 'ELEMENTOR_PATH' ) ){
                add_action( 'elementor_pro/forms/validation', [$this, 'pre_process_elementor'], 10, 2 );
            }
        }
        add_action( 'preprocess_comment', [ $this, 'pre_process_submission'] );
        add_action( 'parse_request',[ $this, 'pre_process_submission' ], 1, 1 );
        add_action( 'register_post',[ $this, 'pre_process_submission' ], 1, 1 );
        add_action( 'wpcf7_init', [ $this, 'recaptcha_gdpr_init'], 10 );
        if( defined( 'ELEMENTOR_PATH' ) ){
            add_action( 'elementor_pro/forms/validation', [$this, 'pre_process_elementor'], 10, 2 );
        }
    }

    /** When the plugin is run
     */
    public function run()
    {
        if( ! is_user_logged_in() ){
            add_action( 'wp_ajax_nopriv_get_stamp', [ $this, 'get_stamp'] );    
            add_action( 'wp_enqueue_scripts', [ $this, 'my_plugin_assets'] );
            add_action( "login_enqueue_scripts", [ $this, 'my_plugin_assets']);
        }
    }

    /** If a post from elementor comes in 
    */
    public function pre_process_elementor( $record, $ajax_handler ){
        // get fields using method in Form_Record class
        $this->pre_process_submission( null, $record, $ajax_handler );
    }

    /** Pre-Process-variables */
    public function pre_process_submission( $wp = null, $record = null, $ajax_handler = null  ){
        $fields = $_POST;
        
        if( $record ){
            if( ! $fields ){
                $fields = new \StdClass();
            }
            // Get all fields of the elementor-form
            $raw_fields = $record->get( 'fields' );
            foreach ( $raw_fields as $id => $field ) {
                $fields[ $id ] = $field['value'];
            }
        }

        if( $fields ){
            $this->check_submit( $wp, $fields, $ajax_handler );
        }else{
            return $wp;
        }
    }

    /** Check whether a valid stamp and nonce are given
     * 
     */
    public function check_submit( $wp = null, $fields, $ajax_handler = null  ){
        if( ! is_user_logged_in() ){
            $this->plugin_spam = false;
            
            // Process the spam check
            if ( ! ( isset( $fields[ 'hashStamp' ] ) && isset( $fields[ 'hashNonce' ] ) && $this->check_stamp( $fields ) ) ){
                $this->plugin_spam = true;
            }

            // Process the spam simulation
            if ( get_option( Option::POW_SIMULATE_SPAM ) ){
                $this->plugin_spam = true;
            }

            // If message shall be saved before flagging
            if( ( get_option( Option::POW_SAVE_SPAM ) && ! get_option( Option::POW_FLAG_SAVE ) && $this->plugin_spam
                || get_option( Option::POW_SAVE_CLEAN ) && ! $this->plugin_spam )
            ){
                $this->save_message( $fields );
            }

            // If message shall be flagged and message is spam
            if( get_option( Option::POW_FLAG_SPAM ) && $this->plugin_spam ){
                // Line by line for suffixes
                $lines = preg_split('/\n|\r/', get_option( Option::POW_FLAG_SUFFIXES ), -1, PREG_SPLIT_NO_EMPTY);
                if ( count( $lines ) > 0 ){
                    foreach ($lines as $line) {
                        // Add the suffix to the respective posted technical field in order to flag this message as spam
                        $args =  explode(":", $line);
                        if ( count( $args ) == 2 ){
                            if ( isset( $fields[ $args[ 0 ] ] ) ){
                                $field = filter_var( $args[ 0 ], FILTER_SANITIZE_STRING );
                                $suffix = filter_var( $args[ 1 ], FILTER_SANITIZE_STRING );
                                $fields[ $field ] = $suffix . filter_var( $fields[ $field ], FILTER_SANITIZE_STRING );
                            }
                        }
                    }
                }
                // Line by line for new fields
                $lines = preg_split('/\n|\r/', get_option( Option::POW_FLAG_TAGS ), -1, PREG_SPLIT_NO_EMPTY);
                if ( count( $lines ) > 0 ){
                    foreach ($lines as $line) {
                        // Add the new field to the _POST array in order to flag this message as spam
                        $args =  explode(":", $line);
                        if ( count( $args ) == 2 ){
                            $field = filter_var( $args[ 0 ], FILTER_SANITIZE_STRING );
                            $value = filter_var( $args[ 1 ], FILTER_SANITIZE_STRING );
                            $fields[ $field ] = $value;
                        }
                    }
                }
            }

            // If message shall be saved after flagging
            if( get_option( Option::POW_SAVE_SPAM ) 
                && get_option( Option::POW_FLAG_SAVE ) 
                && $this->plugin_spam
            ){
                $this->save_message( $fields );
            }

            // If spam shall be blocked and message is spam
            if ( get_option( Option::POW_BLOCK ) && $this->plugin_spam ){
                // If not CF7 support + message stems from CF7 form
                if( ! ( get_option( Option::POW_CF7 ) && isset( $fields['_wpcf7'] ) ) ){
                    // Try to return to request page and indicate spam
                    $error_message = __( 'Your message has been classified as spam! If you are a human, we are very sorry. Please give us notice via email.', 'gdpr-compliant-recaptcha-for-all-forms' );
                    if( $wp ){
                        echo( $error_message );
                    }else{
                        $ajax_handler->add_error( 'field_id', '<div class="dummy-error" style="display:none">error message</div>' );
                        $ajax_handler->add_error_message( $error_message );
                        $ajax_handler->is_success = false;
                    } 
                    // block spam via exit
                    exit;
                }
            }
        }
        // Let wordpress do further processing
        return $wp;

    }

    /** Save a message
     * 
     */
    public function save_message( $fields ){
        $forbiddenFields = [];
        if( isset( $fields[ 'hashPWFields' ] ) ){
            $decodedValue=filter_var( base64_decode( $fields[ 'hashPWFields' ] ), FILTER_SANITIZE_STRING );
            $lines = preg_split('/\n|\r/', $decodedValue, -1, PREG_SPLIT_NO_EMPTY);
            if ( count( $lines ) > 0 ){
                foreach ( $lines as $line ) {
                    $value = filter_var( $line, FILTER_SANITIZE_STRING );
                    $forbiddenFields[] = $value;
                }
            }
        }
        global $wpdb;			
        $wpdb->query('START TRANSACTION');
        if( $this->plugin_spam ){
            $message_type = 2;
        }else{
            $message_type = 1;
        }

        //Set the customizable title for the message headers on the message page
        $customTitles;
        $lines = preg_split('/\n|\r/', get_option( Option::POW_MESSAGE_HEADS ), -1, PREG_SPLIT_NO_EMPTY );
        if ( count( $lines ) > 0 ){
            foreach ( $lines as $line ) {
                $value = filter_var( $line, FILTER_SANITIZE_STRING );
                $customTitles[ $value ] = $value;
            }
        }

        $table = $wpdb->prefix.'recaptcha_gdpr_message_rgm';
        $data = array(
                        'rgm_type' => $message_type,
                        'rgm_date' => current_time( 'mysql', 1 )
                    );
        $format = array( '%d','%s' );
        $wpdb->insert( $table, $data, $format );
        $my_id = $wpdb->insert_id;

        $query = "INSERT INTO ".$wpdb->prefix."recaptcha_gdpr_details_rgd (
                                                        rgm_id,
                                                        rgd_attribute,
                                                        rgd_value
                                                        )
                VALUES 
                ";
        $values = [];
        $title='';
        $first = true;
        foreach ( $fields as $key => $value ) {
            if( in_array( $key, $forbiddenFields ) ){
                continue;
            }
            
            if( $first ){
                $first = false;
            }else{
                $query.=",";
            }
            $query.= "(%d, %s, %s)";

            if ( isset( $customTitles[ $key ] ) ){
                $title .= $value.' | ';
            }

            $values[]=$my_id;
            $values[]=$key;
            $values[]=$value;
        }

        if( $title !== '' ){
            $title = substr( $title, 0, -3 );
            $wpdb->update($table, [ 'rgm_title'=>$title ], array( 'rgm_id'=>$my_id ) );
        }

        $wpdb->query( 
            $wpdb->prepare($query,$values)
        );
        $wpdb->query('COMMIT');
    }

    /** Adding a special script to the login header to ensure, that after a logout the login the submit-button to login is not clickt to fast
     * 
    */
    public function add_script_to_login_header(){
        if( ! is_user_logged_in() ){
            ?>
            <script>
                window.addEventListener( 'load', function () {
                    document.querySelectorAll('form').forEach(function(form) {
                        form.addEventListener('submit', function(e) {
                            var localError = false;
                            if (form.querySelector('#hashNonce') === null || form.querySelector('#hashNonce').value === '') {
                                localError = true;
                            }
                            if (localError) {
                                e.preventDefault();
                                alert('<?php echo( esc_js( __( 'You have clicked pretty fast. Please try again, to proof beeing a Human!', 'recaptcha-gdpr-compliant' ) ) ); ?>');
                            }
                        });
                    });
                } );
            </script>
            <?php
            $this->add_script_to_header();
        }
    }

    /** Adding a script to the header of each page. 
     * It is not enqeued as within the script domain related variables 
     * from backend have to be set dynamically
    */
    public function add_script_to_header(){
        //Adds div on top-level that is displayed each when PoW is done in order to prevent the user from clicking the submit button
        if( ! is_user_logged_in() ){
            ?>
            <style type="text/css">
            .rcm-loading {
                position: absolute;
                display: none;
                align-items: center;
                justify-content: center;
                border:1px;
                height: 100%;
                width: 100%;
                background: rgba(0, 0, 0, 0.4);
                font-size: 20;
                position: fixed;
                bottom: 0;
                left: 0;
                color: #fff;
                padding: 10px !important;
                margin: 0 auto !important;
                -webkit-box-sizing: border-box;
                -moz-box-sizing: border-box;
                box-sizing: border-box;
                z-index:9999;
            }
            </style>
            <div class="rcm-loading">
            <span id="countdown" class="countdown" ></span>
            </div>
            <script>
                var stampLoaded = false;
                function initCaptcha(){

                    fetch('<?php echo( esc_js( admin_url( 'admin-ajax.php' ) ) ); ?>', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: 'action=get_stamp'
                    })
                    .then(function (response) {
                        return response.json();
                    })
                    .then(function (response) {
                        let stampFields = document.querySelectorAll('.hashStamp');

                        stampFields.forEach(function(stampField, index) {
                            stampField.value = response.stamp;
                        });
                        findHash();
                    });

                }

                function addStamp(e){
                    if( ! stampLoaded){
                        stampLoaded = true;

                        let forms = document.querySelectorAll('form');
                        forms.forEach(form => {
                            let actionInput = document.createElement('input');
                            actionInput.type = 'hidden';
                            actionInput.name = 'action';
                            actionInput.value = 'check_nonce';
                            form.prepend(actionInput);

                            let hashStampInput = document.createElement('input');
                            hashStampInput.type = 'hidden';
                            hashStampInput.classList.add('hashStamp');
                            hashStampInput.name = 'hashStamp';
                            //hashStampInput.id = 'hashStamp';
                            hashStampInput.value = '';
                            form.prepend(hashStampInput);

                            let hashDifficultyInput = document.createElement('input');
                            hashDifficultyInput.type = 'hidden';
                            hashDifficultyInput.classList.add('hashDifficulty');
                            hashDifficultyInput.name = 'hashDifficulty';
                            //hashDifficultyInput.id = 'hashDifficulty';
                            hashDifficultyInput.value = '<?php esc_attr_e( esc_js( get_option(Option::POW_DIFFICULTY) ) ); ?>';
                            form.prepend(hashDifficultyInput);

                            let hashNonceInput = document.createElement('input');
                            hashNonceInput.type = 'hidden';
                            hashNonceInput.classList.add('hashNonce');
                            hashNonceInput.name = 'hashNonce';
                            //hashNonceInput.id = 'hashNonce';
                            hashNonceInput.value = '';
                            form.prepend(hashNonceInput);

                            let passwordInputs = form.querySelectorAll("input[type='password']");
                            let hashPWFields = '';
                            passwordInputs.forEach(input => {
                                hashPWFields += input.getAttribute('name') + '\n';
                            });

                            if (hashPWFields !== '') {
                                let hashPWFieldsInput = document.createElement('input');
                                hashPWFieldsInput.type = 'hidden';
                                hashPWFieldsInput.classList.add('hashPWFields');
                                hashPWFieldsInput.name = 'hashPWFields';
                                //hashPWFieldsInput.id = 'hashPWFields';
                                hashPWFieldsInput.value = btoa(hashPWFields);
                                form.prepend(hashPWFieldsInput);
                            }
                        });

                        initCaptcha();
                        setInterval( initCaptcha, <?php echo( esc_js( get_option( Option::POW_TIME_WINDOW ) ) ); ?> * 60000 );
                    }
                }
                window.addEventListener( 'load', function () {
                    document.addEventListener( 'keydown', addStamp, { once : true } );
                    document.addEventListener( 'mousemove', addStamp, { once : true } );
                    document.addEventListener( 'scroll', addStamp, { once : true } );
                    document.addEventListener( 'click', addStamp, { once : true } );
                } );
            </script>
            <?php
        }
    }

    /** Initialize the shortcode to let CF7 know about Captcha.
     * 
     */
    public function recaptcha_gdpr_init() {
        add_filter( 'wpcf7_spam', [ $this, 'recaptcha_gdpr_spam_check'], 10, 2 );
    }

    /** Include the Javascript for proof of work calculation on the client-side
     */
    public function my_plugin_assets() {
        wp_enqueue_script('recaptcha-gdpr-script', plugins_url( '/scripts/recaptcha-gdpr-pro.js', __DIR__ ), [], '1.0.0', true );
    }

    /** Spam Check
     * 
     */
    public function recaptcha_gdpr_spam_check( $spam, $submission = null ) {

        if ( $spam ) {
            return $spam;
        }

        $cf7form = \WPCF7_ContactForm::get_current();
        
        //The validation of the hashStamp is what this whole function is about.
        //The stamp is used to determine whether a valid hash and a valid nonce is given.
        //If either or are crap, we know that the input was manipulated.

        if ( ! isset( $_POST[ 'hashStamp' ] ) ){
            $spam = true;
            return $spam;
        }

        $hash_stamp = filter_var( $_POST[ 'hashStamp' ], FILTER_SANITIZE_STRING );

        // SPAM CHECK #2: Now we check the stamp!
        if ( $this->plugin_spam ) {
            // Chatty Bots!
            $spam = true;

            if ( $submission ) {
                $submission->add_spam_log( array(
                    'agent' => 'hashcash',
                    'reason' => 'The hashkey is wrong.',
                ) );
            }

            return $spam; // There's no need to go on, we've got flies in the honey.
        }

        // log that this puzzle has been used. 
        // If the puzzle is not valid, it won't be be logged, as the function will return earlier
        file_put_contents( get_option( Option::POW_STAMP_LOG ), $hash_stamp . "\n", FILE_APPEND | LOCK_EX );

        return $spam;
    }

    /** Function to generate a stamp that can be invoked via ajax
     * 
     */
    public function get_stamp() {
        
        $ip = $this->get_client_ip();
        $now = intval( time() / 60 );
        
        // stamp = hash of time (in minutes) . user ip . salt value
        $stamp = $this->hash_Values( $now . $ip . get_option( Option::POW_SALT ) );
        
        $array_result = array(
            'stamp' => $stamp,
        );
        
        // Make your array as json
        wp_send_json( $array_result );

        // Don't forget to stop execution afterward.
        wp_die();

    }

    /** Attempt to determine the client's IP address
     * 
     */
    private function get_client_ip() {
        $client = "";
        if ( getenv( 'HTTP_CLIENT_IP' ) )
            $client = getenv( 'HTTP_CLIENT_IP' );
        elseif ( getenv( 'HTTP_X_FORWARDED_FOR' ) )
            $client =  getenv( 'HTTP_X_FORWARDED_FOR' );
        elseif ( getenv( 'HTTP_X_FORWARDED' ) )
            $client =  getenv( 'HTTP_X_FORWARDED' );
        elseif ( getenv( 'HTTP_FORWARDED_FOR' ) )
            $client =  getenv( 'HTTP_FORWARDED_FOR' );
        elseif ( getenv( 'HTTP_FORWARDED' ) )
            $client =  getenv( 'HTTP_FORWARDED' );
        elseif ( getenv( 'REMOTE_ADDR' ) )
            $client =  getenv( 'REMOTE_ADDR' );

        $client.= getenv( 'HTTP_USER_AGENT' );
        return $client;
    }

    /** Drop in your desired hash function here
     * 
     */
    private function hash_Values( $x ) {
        return hash( 'sha256', $x );
    }

    /** checks validity, expiration, and difficulty target for a stamp
     * 
     */
    private function check_stamp( $fields ) {
        //The validation of the hashStamp and the nonce is what this whole function is about.
        //The stamp is used to determine whether a valid hash and a valid nonce is given.
        //If either or are crap, we know that the input was manipulated.
        $stamp = filter_var( $fields[ 'hashStamp' ], FILTER_SANITIZE_STRING );
        $nonce = $client_difficulty = '';

        // If the difficulty level is not of type int, it has been manipulated and thus remains empty.
        // This will cause the input to be classified as spam
        if( ctype_digit( $fields[ 'hashDifficulty' ] ) ){
            $client_difficulty = filter_var( $fields[ 'hashDifficulty' ], FILTER_SANITIZE_NUMBER_INT );
        }

        // The same holds for the nonce
        if( ctype_digit( $fields[ 'hashNonce' ] ) ){
            $nonce = filter_var( $fields[ 'hashNonce' ], FILTER_SANITIZE_NUMBER_INT );
        }
        
        $this->print_debug_information( "stamp: $stamp" );
        $this->print_debug_information( "difficulty: $client_difficulty" );
        $this->print_debug_information( "nonce: $nonce" );

        $this->print_debug_information( "difficulty comparison: $client_difficulty vs " . get_option( Option::POW_DIFFICULTY ) );
        if ( $client_difficulty != get_option( Option::POW_DIFFICULTY ) ) return false;

        $expectedLength = strlen( $this->hash_Values( uniqid() ) );
        $this->print_debug_information( "stamp size: " . strlen( $stamp ) . " expected: $expectedLength" );
        if ( strlen( $stamp ) != $expectedLength ) return false;

        if ( $this->check_expiration( $stamp ) ) {
            $this->print_debug_information( "PoW puzzle has not expired" );
        } else {
            $this->print_debug_information( "PoW puzzle expired" );
            return false;
        }

        // check the actual PoW
        if ( $this->check_proof_of_work( get_option( Option::POW_DIFFICULTY ), $stamp, $nonce ) ) {
            $this->print_debug_information( "Difficulty target met." );
        } else {
            $this->print_debug_information( "Difficulty target was not met." );
            return false;
        }

        // check if this puzzle has already been used to submit a message
        $savedStamps = 0;
        if ( ( $handle = fopen( get_option( Option::POW_STAMP_LOG ), "r" ) ) !== FALSE ) {
            while ( ( $data = fgetcsv( $handle, 1000, "\n" ) ) !== FALSE ) {
                if ( $data === $stamp ){
                    return false;
                }
                ++$savedStamps;
            }
            fclose( $handle );
        }

        // truncate the log if it starts getting long
        if ( $savedStamps > 1000 ) {
            file_put_contents( get_option( Option::POW_STAMP_LOG ), "$stamp\n" );
        }

        return true;
    }

    /** check that the stamp is within our allowed time window
     *  this function also implicitly validates that the IP address and salt match
     */
    private function check_expiration( $a_stamp ) {
        $tempnow = intval( time() / 60 );
        $ip = $this->get_client_ip();

        // gen hashes for $tempnow - $tolerance to $tempnow + $tolerance
        for( $i = -1*get_option(Option::POW_TIME_WINDOW); $i < get_option(Option::POW_TIME_WINDOW); $i++) {
            $this->print_debug_information( "checking $a_stamp versus " . $this->hash_Values( ( $tempnow - $i ) . $ip . get_option(Option::POW_SALT ) ) );
            if ( $a_stamp === $this->hash_Values( ( $tempnow + $i ) . $ip . get_option( Option::POW_SALT ) ) ) {
                $this->print_debug_information( "stamp matched at " . $i . " minutes from now" );
            return true;
            }
        }

        $this->print_debug_information( "stamp expired" );
        return false;
    }

    /** check that the hash of the stamp + nonce meets the difficulty target
     *  
     */
    private function check_proof_of_work( $difficulty, $stamp, $nonce ) {
        // get hash of $stamp & $nonce
        $this->print_debug_information( "checking $difficulty bits of work" );
        $work = $this->hash_Values( $stamp . $nonce );

        $leadingBits = $this->hc_ExtractBits( $work, $difficulty );

        $this->print_debug_information( "checking $leadingBits leading bits of $work for difficulty $difficulty match" );

        // if the leading bits are all 0, the difficulty target was met
        return ( strlen( $leadingBits ) > 0 && intval( $leadingBits ) === 0 );
    }

    /** Uncomment the echo statement to get debug info printed to the browser
     *  
     */
    private function print_debug_information( $x ) {
        //echo "<pre>$x</pre>\n";
    }

    /** Get the first num_bits of data from this string
     *  
     */
    private function hc_ExtractBits( $hex_string, $num_bits ) {
        $bit_string = "";
        $num_chars = ceil( $num_bits / 4 );
        for( $i = 0; $i < $num_chars; $i++ )
            $bit_string .= str_pad( base_convert( $hex_string[ $i ], 16, 2 ), 4, "0", STR_PAD_LEFT ); // convert hex to binary and left pad with 0s

        $this->print_debug_information( "requested $num_bits bits from $hex_string, returned $bit_string as " . substr( $bit_string, 0, $num_bits ) );
        return substr( $bit_string, 0, $num_bits );
    }

}

?>