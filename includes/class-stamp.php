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
            add_action( 'login_head', [ $this, 'add_script_to_header' ], 10 );
            add_action( 'wp_signon', [ $this, 'pre_process_submission'], 1, 1 );
            add_action( 'wp_authenticate_user', [ $this, 'pre_process_submission'], 1, 1 );
            add_action( 'check_passwords',[ $this, 'pre_process_submission' ], 1, 1 );
            add_action( 'password_reset',[ $this, 'pre_process_submission' ], 1, 1 );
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
        add_action( 'wp_ajax_nopriv_get_stamp', [ $this, 'get_stamp_call' ] );
        add_action( 'wp_ajax_nopriv_check_stamp', [ $this, 'check_stamp' ] );
        add_action( 'wp_ajax_get_stamp', [ $this, 'get_stamp_call' ] );
        add_action( 'wp_ajax_check_stamp', [ $this, 'check_stamp'] );
        //add_action( 'wp_enqueue_scripts', [ $this, 'my_plugin_assets'] );
        //add_action( "login_enqueue_scripts", [ $this, 'my_plugin_assets']);
    }

    /** If a post from elementor comes in 
    */
    public function pre_process_elementor( $record, $ajax_handler ){
        // get fields using method in Form_Record class
        $this->pre_process_submission( null, $record, $ajax_handler );
    }
    
    /** Pre-Process-variables */
    public function pre_process_submission( $wp = null, $record = null, $ajax_handler = null  ){
        if( ! is_admin() ){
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
            // During loading, Wordpress is calling the server with a post request containing the time. We don't want to catch that
            if( $fields && ! ( isset( $fields[ 'time' ] ) && count( $fields ) == 1 ) ){
                return $this->check_submit( $wp, $fields, $ajax_handler );
            }else{
                return $wp;
            }
        }else{
            return $wp;
        }
    }

    /** Adding a script to the header of each page. 
     * It is not enqeued as within the script domain related variables 
     * from backend have to be set dynamically
    */
    public function add_script_to_header(){
        //Adds div on top-level that is displayed each when PoW is done in order to prevent the user from clicking the submit button
        ?>
        <script>
        var gdpr_compliant_recaptcha_stamp = '<?php echo $this->get_stamp(); ?>';
        var gdpr_compliant_recaptcha_nonce = null;
        //SpamCheckProcessed = false;
        // Full implementation of SHA265 hashing algorithm.
        function sha256( ascii ) {
            function rightRotate( value, amount ) {
                return ( value>>>amount ) | ( value<<(32 - amount ) );
            }

            var mathPow = Math.pow;
            var maxWord = mathPow( 2, 32 );
            var lengthProperty = 'length';

            // Used as a counter across the whole file
            var i, j;
            var result = '';

            var words = [];
            var asciiBitLength = ascii[ lengthProperty ] * 8;

            // Caching results is optional - remove/add slash from front of this line to toggle.
            // Initial hash value: first 32 bits of the fractional parts of the square roots of the first 8 primes
            // (we actually calculate the first 64, but extra values are just ignored).
            var hash = sha256.h = sha256.h || [];

            // Round constants: First 32 bits of the fractional parts of the cube roots of the first 64 primes.
            var k = sha256.k = sha256.k || [];
            var primeCounter = k[ lengthProperty ];

            var isComposite = {};
            for ( var candidate = 2; primeCounter < 64; candidate++ ) {
                if ( ! isComposite[ candidate ] ) {
                    for ( i = 0; i < 313; i += candidate ) {
                        isComposite[ i ] = candidate;
                    }
                    hash[ primeCounter ] = ( mathPow( candidate, 0.5 ) * maxWord ) | 0;
                    k[ primeCounter++ ] = ( mathPow( candidate, 1 / 3 ) * maxWord ) | 0;
                }
            }

            // Append Ƈ' bit (plus zero padding).
            ascii += '\x80';

            // More zero padding
            while ( ascii[ lengthProperty ] % 64 - 56 ){
            ascii += '\x00';
            }

            for ( i = 0, max = ascii[ lengthProperty ]; i < max; i++ ) {
                j = ascii.charCodeAt( i );

                // ASCII check: only accept characters in range 0-255
                if ( j >> 8 ) {
                return;
                }
                words[ i >> 2 ] |= j << ( ( 3 - i ) % 4 ) * 8;
            }
            words[ words[ lengthProperty ] ] = ( ( asciiBitLength / maxWord ) | 0 );
            words[ words[ lengthProperty ] ] = ( asciiBitLength );

            // process each chunk
            for ( j = 0, max = words[ lengthProperty ]; j < max; ) {

                // The message is expanded into 64 words as part of the iteration
                var w = words.slice( j, j += 16 );
                var oldHash = hash;

                // This is now the undefinedworking hash, often labelled as variables a...g
                // (we have to truncate as well, otherwise extra entries at the end accumulate.
                hash = hash.slice( 0, 8 );

                for ( i = 0; i < 64; i++ ) {
                    var i2 = i + j;

                    // Expand the message into 64 words
                    var w15 = w[ i - 15 ], w2 = w[ i - 2 ];

                    // Iterate
                    var a = hash[ 0 ], e = hash[ 4 ];
                    var temp1 = hash[ 7 ]
                        + ( rightRotate( e, 6 ) ^ rightRotate( e, 11 ) ^ rightRotate( e, 25 ) ) // S1
                        + ( ( e&hash[ 5 ] ) ^ ( ( ~e ) &hash[ 6 ] ) ) // ch
                        + k[i]
                        // Expand the message schedule if needed
                        + ( w[ i ] = ( i < 16 ) ? w[ i ] : (
                                w[ i - 16 ]
                                + ( rightRotate( w15, 7 ) ^ rightRotate( w15, 18 ) ^ ( w15 >>> 3 ) ) // s0
                                + w[ i - 7 ]
                                + ( rightRotate( w2, 17 ) ^ rightRotate( w2, 19 ) ^ ( w2 >>> 10 ) ) // s1
                            ) | 0
                        );

                    // This is only used once, so *could* be moved below, but it only saves 4 bytes and makes things unreadble:
                    var temp2 = ( rightRotate( a, 2 ) ^ rightRotate( a, 13 ) ^ rightRotate( a, 22 ) ) // S0
                        + ( ( a&hash[ 1 ] )^( a&hash[ 2 ] )^( hash[ 1 ]&hash[ 2 ] ) ); // maj

                        // We don't bother trimming off the extra ones,
                        // they're harmless as long as we're truncating when we do the slice().
                    hash = [ ( temp1 + temp2 )|0 ].concat( hash );
                    hash[ 4 ] = ( hash[ 4 ] + temp1 ) | 0;
                }

                for ( i = 0; i < 8; i++ ) {
                    hash[ i ] = ( hash[ i ] + oldHash[ i ] ) | 0;
                }
            }

            for ( i = 0; i < 8; i++ ) {
                for ( j = 3; j + 1; j-- ) {
                    var b = ( hash[ i ]>>( j * 8 ) ) & 255;
                    result += ( ( b < 16 ) ? 0 : '' ) + b.toString( 16 );
                }
            }
            return result;
        }

        // Replace with your desired hash function.
        function hashFunc( x ) {
            return sha256( x );
        }

        function setFormData( x, y ) {
        var z = document.querySelector( x );
        if( z ) {
            z.value = y;
        }
        }

        function getFormData( x ) {
        var field = document.querySelector( x );
        if( field ){
            return field.value;
        }else{
            return '';
        }
        }

        // Convert hex char to binary string.
        function hexInBin( x ) {
        var ret = '';
        switch( x.toUpperCase() ) {
            case '0':
            return '0000';
            break;
            case '1':
            return '0001';
            break;
            case '2':
            return '0010';
            break;
            case '3':
            return '0011';
            break;
            case '4':
            return '0100';
            break;
            case '5':
            return '0101';
            break;
            case '6':
            return '0110';
            break;
            case '7':
            return '0111';
            break;
            case '8':
            return '1000';
            break;
            case '9':
            return '1001';
            break;
            case 'A':
            return '1010';
            break;
            case 'B':
            return '1011';
            break;
            case 'C':
            return '1100';
            break;
            case 'D':
            return '1101';
            break;
            case 'E':
            return '1110';
            break;
            case 'F':
            return '1111';
            break;
            default :
            return '0000';
        }
        }

        // Gets the leading number of bits from the string.
        function extractBits( hexString, numBits ) {
        var bitString = '';
        var numChars = Math.ceil( numBits / 4 );
        for ( var i = 0; i < numChars; i++ ){
            bitString = bitString + '' + hexInBin( hexString.charAt( i ) );
        }

        bitString = bitString.substr( 0, numBits );
        return bitString;
        }

        // Check if a given nonce is a solution for this stamp and difficulty
        // the $difficulty number of leading bits must all be 0 to have a valid solution.
        function checkNonce( difficulty, stamp, nonce ) {
        var colHash = hashFunc( stamp + nonce );
        var checkBits = extractBits( colHash, difficulty );
        return ( checkBits == 0 );
        }

        function sleep( ms ) {
        return new Promise( resolve => setTimeout( resolve, ms ) );
        }

        // Iterate through as many nonces as it takes to find one that gives us a solution hash at the target difficulty.
        async function findHash() {
        //var hashStamp = gdpr_compliant_recaptcha.gdpr_stamp;
            var hashStamp = gdpr_compliant_recaptcha_stamp;
            //var hashDifficulty = gdpr_compliant_recaptcha.gdpr_difficulty;
            var hashDifficulty = '<?php echo get_option( Option::POW_DIFFICULTY ); ?>';

            // Check to see if we already found a solution.
            //var formNonce = gdpr_compliant_recaptcha.nonce;
            var formNonce = gdpr_compliant_recaptcha_nonce;

            if ( formNonce && checkNonce( hashDifficulty, hashStamp, formNonce ) ) {

                // We have a valid nonce; enable the form submit button
                document.querySelector('.rcm-loading').style.display = 'none';
                return true;
            }

            nonce = 1;

            while( ! checkNonce( hashDifficulty, hashStamp, nonce ) ) {
                nonce++;
                if ( nonce % 10000 == 0 ) {
                let remaining = Math.round( ( Math.pow( 2, hashDifficulty ) - nonce ) / 10000 );

                // Don't peg the CPU and prevent the browser from rendering these updates
                await sleep( 100 );
                }
            }
            
            //gdpr_compliant_recaptcha.nonce = nonce;
            gdpr_compliant_recaptcha_nonce = nonce;
            
            //fetch(gdpr_compliant_recaptcha.ajaxurl, {
            fetch('<?php echo admin_url( 'admin-ajax.php' ); ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'action=check_stamp&hashStamp=' + hashStamp + '&hashDifficulty=' + hashDifficulty + '&hashNonce=' + nonce
            })
            .then(function (response) {
            });

            return true;
        }

        var stampLoaded = false;
        function initCaptcha(){
            //fetch(gdpr_compliant_recaptcha.ajaxurl, {
            fetch('<?php echo admin_url( 'admin-ajax.php' ); ?>', {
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
                //gdpr_compliant_recaptcha.gdpr_stamp = response.stamp;
                gdpr_compliant_recaptcha_stamp = response.stamp;
                findHash();
            });

        }
        function addStamp(e){
            if( ! stampLoaded){
                stampLoaded = true;
                findHash();

                let forms = document.querySelectorAll('form');
                //This is important to mark password fields. They shall not be posted to the inbox
                forms.forEach(form => {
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
                        hashPWFieldsInput.value = btoa(hashPWFields);
                        form.prepend(hashPWFieldsInput);
                    }
                });
                //setInterval( initCaptcha, gdpr_compliant_recaptcha.gdpr_timeout * 60000 );
                setInterval( initCaptcha, <?php echo esc_js( get_option( Option::POW_TIME_WINDOW ) ); ?> * 60000 );
            }
        }

        function gdpr_recaptcha_no_click(e) {
            e.preventDefault();
        }

        function gdpr_recaptcha_no_key(e) {
            e.preventDefault();
        }
        function gdpr_recaptcha_no_down(e) {
            e.preventDefault();
        }

        window.addEventListener( 'load', function gdpr_compliant_recaptcha_load () {
            document.addEventListener( 'keydown', addStamp, { once : true } );
            document.addEventListener( 'mousemove', addStamp, { once : true } );
            document.addEventListener( 'scroll', addStamp, { once : true } );
            document.addEventListener( 'click', addStamp, { once : true } );
        } );
        </script>
        <?php
    }

    /** Check whether a valid stamp and nonce are given
     * 
     */
    public function check_submit( $wp = null, $fields, $ajax_handler = null  ){
        $this->plugin_spam = false;
        
        // Process the spam check
        if ( ! ( $this->check_request( ) ) ){
            $this->print_debug_information( "Classified as spam" );
            $this->plugin_spam = true;
        }
        
        // Process the spam simulation
        if ( get_option( Option::POW_SIMULATE_SPAM ) ){
            $this->print_debug_information( "Spam simulated" );
            $this->plugin_spam = true;
        }

        if( $fields ){
            // If message shall be saved before flagging
            if( ( get_option( Option::POW_SAVE_SPAM ) && ! get_option( Option::POW_FLAG_SAVE ) && $this->plugin_spam
                || get_option( Option::POW_SAVE_CLEAN ) && ! $this->plugin_spam )
            ){
                $this->save_message( $fields );
                $this->print_debug_information( "Message saved" );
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
                    $this->print_debug_information( "Fields flagged" );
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
                    $this->print_debug_information( "New flag fields added" );
                }
            }

            // If message shall be saved after flagging
            if( get_option( Option::POW_SAVE_SPAM ) 
                && get_option( Option::POW_FLAG_SAVE ) 
                && $this->plugin_spam
            ){
                $this->save_message( $fields );
                $this->print_debug_information( "Message saved" );
            }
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
                $this->print_debug_information( "Spam blocked" );
                // block spam via exit
                exit;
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
        wp_localize_script( 'recaptcha-gdpr-script', 'gdpr_compliant_recaptcha',
            array( 
                'ajaxurl' => admin_url( 'admin-ajax.php' ),
                'gdpr_stamp' => $this->get_stamp(),
                'gdpr_difficulty' => get_option( Option::POW_DIFFICULTY ),
                'gdpr_timeout' => esc_js( get_option( Option::POW_TIME_WINDOW ) ),
            )
	    );
    }

    /** Spam Check
     * 
     */
    public function recaptcha_gdpr_spam_check( $spam, $submission = null ) {
        if( ! is_admin() ){
            if ( $spam ) {
                return $spam;
            }

            // SPAM CHECK #2: Now we check the stamp!
            if ( $this->plugin_spam ) {
                // Chatty Bots!
                $spam = true;

                if ( $submission ) {
                    $submission->add_spam_log( array(
                        'agent' => 'hash key',
                        'reason' => 'The hash key is wrong.',
                    ) );
                }

                return $spam; // There's no need to go on, we've got flies in the honey.
            }
        }
        return $spam;
    }

    /** Function to get a stamp that can be invoked via ajax
     * 
     */
    public function get_stamp_call() {

        // stamp = hash of time (in minutes) . user ip . salt value
        $stamp = $this->get_stamp();
        
        $array_result = array(
            'stamp' => $stamp,
        );
        // Make your array as json
        wp_send_json( $array_result );

        // Don't forget to stop execution afterward.
        wp_die();

    }

    /** Function to generate a stamp
     * 
     */
    public function get_stamp() {
        $ip = $this->get_client_ip();
        $now = intval( time() / 60 );
        $stamp = $this->hash_Values( $now . $ip . get_option( Option::POW_SALT ) );
        return $stamp;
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

    public function check_request() {

        $file = ABSPATH . get_option( Option::POW_STAMP_LOG );
        $versuche = 0;
        $stamp_found = false;
        while ($versuche < 5) { // Schleife für 3 Sekunden (30 * 100ms)
            $line_count = 0;
            $lines = null;
            if ( file_exists( $file ) ){
                $lines = file( $file );
                if ( $lines ) $line_count = count( $lines );
            } else $line_count = 0;
            for ( $i = $line_count - 1; $i >= 0; $i-- ) {
                $data = json_decode( $lines[ $i ] );
                // If client has been checked
                $current_IP = $this->get_client_ip();
                if ( isset( $data[ 1 ] ) && password_verify ( $current_IP , $data[ 1 ] )   )
                {
                    // If stamp is still valid
                    if( isset( $data[ 0 ] ) && $this->check_expiration( $data[ 0 ] ) ){
                        $stamp_found = true;
                    }
                }
                
                if ( $i < $line_count - 50 ) {
                    unset( $lines[ $i ] );
                }
            }
            if ( !$stamp_found ){
                $versuche++;
                usleep(1000000); // Pause für 100ms
            } else {
                file_put_contents ( $file, implode( '', $lines ) );
                break;
            } 
        }
        return $stamp_found;
    
    }

    /** checks validity, expiration, and difficulty target for a stamp
     * 
     */
    public function check_stamp() {
        $fields = $_POST;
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
        if ( $client_difficulty != get_option( Option::POW_DIFFICULTY ) ) wp_die();//return false;

        $expectedLength = strlen( $this->hash_Values( uniqid() ) );
        if ( strlen( $stamp ) != $expectedLength ){
            $this->print_debug_information( "stamp size: " . strlen( $stamp ) . " expected: $expectedLength" );
            wp_die();//return false;
        }

        if ( $this->check_expiration( $stamp ) ) {
            $this->print_debug_information( "PoW puzzle has not expired" );
        } else {
            $this->print_debug_information( "PoW puzzle expired" );
            //return false;
            wp_die();
        }

        // check the actual PoW
        if ( $this->check_proof_of_work( get_option( Option::POW_DIFFICULTY ), $stamp, $nonce ) ) {
            $this->print_debug_information( "Difficulty target met." );
        } else {
            $this->print_debug_information( "Difficulty target was not met." );
            //return false;
            wp_die();
        }

        // check if this puzzle has already been used to submit a message
        $savedStamps = 0;

        if( file_exists(ABSPATH . get_option( Option::POW_STAMP_LOG )) ){
            if ( ( $handle = new \SplFileObject( ABSPATH . get_option( Option::POW_STAMP_LOG ), "r" ) ) !== FALSE ) {
                $handle->setFlags( \SplFileObject::SKIP_EMPTY );
                $handle->seek( PHP_INT_MAX );
                for ($i = $handle->key(); $i >= 0; $i--) {
                    $handle->seek($i);
                    $gets = $handle->current();
                    $handle->next();
                    $data = json_decode( $gets );
                    if ( isset( $data[ 0 ] ) && $data[ 0 ] === $stamp ){
                        wp_die();
                    }
                    ++$savedStamps;
                }
                $handle = null;
            }
        }

        $dataset = json_encode( [ $stamp, password_hash( $this->get_client_ip(), PASSWORD_ARGON2I ) ] );
        file_put_contents( ABSPATH . get_option( Option::POW_STAMP_LOG ), $dataset . PHP_EOL, FILE_APPEND | LOCK_EX );

        // Don't forget to stop execution afterwards.
        wp_die();
    }

    /** check that the stamp is within our allowed time window
     *  this function also implicitly validates that the IP address and salt match
     */
    private function check_expiration( $a_stamp ) {
        $tempnow = intval( time() / 60 );
        $ip = $this->get_client_ip();
        $validated = false;
        // gen hashes for $tempnow - $tolerance to $tempnow + $tolerance
        for( $i = -1*get_option(Option::POW_TIME_WINDOW); $i < get_option(Option::POW_TIME_WINDOW); $i++) {
            
            $this->print_debug_information( "checking $a_stamp versus " . $this->hash_Values( ( $tempnow - $i ) . $ip . get_option(Option::POW_SALT ) ) );
            if ( $a_stamp === $this->hash_Values( ( $tempnow + $i ) . $ip . get_option( Option::POW_SALT ) ) ) {
                $this->print_debug_information( "stamp matched at " . $i . " minutes from now" );
                $validated = true;
                break;
            }
        }

        $this->print_debug_information( "stamp expired" );
        return $validated;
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