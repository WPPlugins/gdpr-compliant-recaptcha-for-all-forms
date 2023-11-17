<?php 

namespace VENDOR\RECAPTCHA_GDPR_COMPLIANT;

defined( 'ABSPATH' ) or die( 'Are you ok?' );

/**
 * Class Message_Page: Reflects the module for the administration of messages
 */

class Message_Page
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
        add_action( 'wp_ajax_render_messages', [ $this, 'render_messages' ] );
        add_action( 'wp_ajax_render_message', [ $this, 'render_message' ] );
        add_action( 'wp_ajax_change_message_type', [ $this, 'change_message_type' ] );
        add_action( 'wp_ajax_delete_message', [ $this, 'delete_message' ] );
        add_action( 'wp_ajax_save_whitelist_parameter', [ $this, 'save_whitelist_parameter_callback' ] );
        add_action( 'wp_ajax_save_list_parameter', [ $this, 'save_list_parameter_callback' ] );
        add_action( 'wp_ajax_save_pattern', [ $this, 'save_pattern_callback' ] );
    }


    /** Wenn the plugin is run
     */
    public function run()
    {
        add_action( 'admin_init', [ $this, 'admin_init'] );
        add_action( 'admin_menu', [ $this, 'admin_menu'] );
    }

    /** Initialize the admin area*/
    public function admin_init(){
        //Registers the stly for the message_page but don't enqueue it yet
        wp_register_style( 'messagePageStyle', plugins_url( '/css/style.css', __DIR__ ), [], '1.0.0' );
    }

    /** Add the admin menu for messages
     *
     */
    public function admin_menu()
    {
        $main_menu_entry = __( 'ReCaptcha GDPR Messages', 'gdpr-compliant-recaptcha-for-all-forms' );
        $messages_menu_entry = __( 'Messages', 'gdpr-compliant-recaptcha-for-all-forms' );
        $spam_menu_entry = __( 'Spam', 'gdpr-compliant-recaptcha-for-all-forms' );
        $trash_menu_entry = __( 'Trash', 'gdpr-compliant-recaptcha-for-all-forms' );
        $analyse_menu_entry = __( 'Analytic Box', 'gdpr-compliant-recaptcha-for-all-forms' );

        $messages_count = Option::get_rows( '' , 1 );
        $spam_count = Option::get_rows( '' , 2 );
        $trash_count = Option::get_rows( '' , 3 );
        $analyse_count = Option::get_rows( '' , 4 );
        $overall_count = $messages_count + $spam_count + $trash_count;

        function entry_counter( $counter ){
            return '<span class="update-plugins count-' . $counter . '"><span class="plugin-count">' . $counter . '</span></span>';
        }

        $page = add_menu_page(
            $main_menu_entry,
            $main_menu_entry . entry_counter( $overall_count ),
            'edit_pages',
            Option::PREFIX . 'messages',
            [ $this, 'message_page' ],
            'dashicons-email-alt2',
            get_option( Option::POW_MENU_POSITION ) ? get_option( Option::POW_MENU_POSITION ) : 0
        );
        add_action( "admin_print_styles-{$page}", [ $this, 'message_page_styles'] );

        $page = add_submenu_page(
            Option::PREFIX . 'messages',
            $messages_menu_entry,
            $messages_menu_entry . entry_counter( $messages_count ),
            'edit_pages',
            Option::PREFIX . 'messages',
            [$this, 'message_page']
        );
        add_action( "admin_print_styles-{$page}", [ $this, 'message_page_styles'] );

        $page = add_submenu_page(
            Option::PREFIX . 'messages',
            $spam_menu_entry,
            $spam_menu_entry . entry_counter( $spam_count ),
            'edit_pages',
            Option::PREFIX . 'spam',
            [$this, 'spam_page']
        );
        add_action( "admin_print_styles-{$page}", [ $this, 'message_page_styles'] );

        $page = add_submenu_page(
            Option::PREFIX . 'messages',
            $trash_menu_entry,
            $trash_menu_entry . entry_counter( $trash_count ),
            'edit_pages',
            Option::PREFIX . 'trash',
            [ $this, 'trash_page' ]
        );
        add_action( "admin_print_styles-{$page}", [ $this, 'message_page_styles' ] );

        $page = add_submenu_page(
            Option::PREFIX . 'messages',
            $analyse_menu_entry,
            $analyse_menu_entry . entry_counter( $analyse_count ),
            'edit_pages',
            Option::PREFIX . 'analyse',
            [ $this, 'analyse_page' ]
        );
        add_action( "admin_print_styles-{$page}", [ $this, 'message_page_styles' ] );
    }

    /**Add style only for message page */
    function message_page_styles() {
        wp_enqueue_style( 'messagePageStyle' );
    }

    /*Initialize message_page*/
    public function message_page() {
        $this->render_message_page( 1 );
    }

    /*Initialize spam_page*/
    public function spam_page() {
        $this->render_message_page( 2 );
    }

    /*Initialize trash_page*/
    public function trash_page() {
        $this->render_message_page( 3 );
    }

    /*Initialize analyse_page*/
    public function analyse_page() {
        $this->render_message_page( 4 );
    }

    /** Add the page for saved messages */
    public function render_message_page( $messageType ) {
        $titles = [
            1 => __( 'Messages', 'gdpr-compliant-recaptcha-for-all-forms' ),
            2 => __( 'Spam', 'gdpr-compliant-recaptcha-for-all-forms' ),
            3 => __( 'Trash', 'gdpr-compliant-recaptcha-for-all-forms' ),
            4 => __( 'Analytic Box', 'gdpr-compliant-recaptcha-for-all-forms' ),
        ];
        $search = null;
        if ( array_key_exists( 'search', $_POST ) )
            $search = filter_var( $_POST[ 'search' ], FILTER_UNSAFE_RAW );
        $rows = Option::get_rows( $search , $messageType );
        $this->show_evaluation_request( $messageType, $rows );
        ?>
        <h1><?php $titles[ $messageType ]; ?></h1><br>
        <div class="action_bar">
            <?php $this->get_action_bar( $messageType ); ?>
        </div>
        <div class = "paginator"></div>
        <br><div id="results"></div><br>
        <div class = "paginator"></div>
        <script type="text/javascript">
            document.addEventListener('DOMContentLoaded', function () {
                messageSearch(1);
                document.querySelector('.messageSearch').addEventListener('keyup', function() {
                    messageSearch(1);
                });
                document.querySelector('.check_messages').addEventListener('click', function() {
                    var checkboxes = document.querySelectorAll('.check_message');
                    for (var i = 0; i < checkboxes.length; i++) {
                        checkboxes[i].checked = this.checked;
                    }
                });
            });

            function messageSearch( page ) {
                var search = document.querySelector('.messageSearch').value;

                fetch('<?php echo( admin_url( 'admin-ajax.php' ) ); ?>', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: `action=render_messages&page=${page}&search=${search}&messageType=${<?php echo( esc_js( $messageType ) ); ?>}&search_nonce=${'<?php echo( wp_create_nonce( 'render-messages_'.esc_js( $messageType ) ) ); ?>'}`
                    })
                    .then(response => response.json())
                    .then(function(response) {
                    if( response.success == 1 ) {
                        document.querySelector('#results').innerHTML = response.result;
                        document.querySelector('.paginator').innerHTML = response.paginator;
                        var akkordeon = document.getElementsByClassName( 'akkordeonButton' );
                        for (var x = 0; x < akkordeon.length; x++) {
                            akkordeon[x].addEventListener( 'click', function() {
                                this.classList.toggle( 'akkordeonButtonAktiv' );
                                var akkordeonEinheit = this.nextElementSibling;
                                if ( akkordeonEinheit.style.display === 'block' ) {
                                    akkordeonEinheit.style.display = 'none';
                                } else {
                                    akkordeonEinheit.style.display = 'block';
                                }
                            });
                            akkordeon[x].addEventListener( 'click', function() {
                                var id = this.id.split( '_' )[ 1 ];
                                getDetail(id);
                            }, { once: true } );
                        }
                    } else {
                        alert( response.error_message );
                        location.reload();
                    }
                });
            }

            function getDetail(id) {
                var search = document.querySelector('.messageSearch').value;
                fetch('<?php echo( admin_url( 'admin-ajax.php' ) ); ?>', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: `action=render_message&messageType=${ <?php echo( esc_js( $messageType ) ); ?> }&messageID=${ id }&message_nonce=${ document.querySelector(`#messageNonce${ id }`).value }`
                })
                .then(response => response.json())
                .then(function (response) {
                    if (response.success === 1) {
                        const elements = document.createRange().createContextualFragment(response.result);
                        elements.querySelectorAll(".returnAttribute").forEach(function(element) {
                            const regex = new RegExp(search, "gi");
                            element.innerHTML = element.textContent.replace(regex, function(x) {
                            return '<span style="background-color:yellow;">' + x + "</span>";
                            });
                        });
                        document.querySelector("#messageDetails" + id).innerHTML = "";
                        document.querySelector("#messageDetails" + id).appendChild(elements);
                    } else {
                        alert(response.error_message);
                        location.reload();
                    }
                });
            }

            function doDeleteAll( e ){
                e.preventDefault();
                var confirmed = confirm("<?php 
                                            $currentTitle = $titles[ $messageType ];
                                            _e( sprintf( 'You are about to delete all messages from \"%s\". Are you sure?', $currentTitle ) , 'gdpr-compliant-recaptcha-for-all-forms' ); 
                                            ?>");

                // If the user clicked "Yes", process the form
                if (confirmed) {
                    var search = document.querySelector('.messageSearch').value;
                    deleteMessage( null, search );
                }
            }

            function doMessageAction( e ){
                e.preventDefault();
                if ( document.querySelector('#messageAction').value !== 'bulk' ) {
                    var search = document.querySelector('.messageSearch').value;
                    var messageAction = document.querySelector('#messageAction').value;
                    var form = messageAction.split('_')[0];
                    var changeType = messageAction.split('_')[1];
                    if (form == 'deleteForm') {
                        deleteMessages( form, search );
                    } else {
                        moveMessages( changeType, form, search );
                    }
                }
            }

            function moveMessages( changeType, form, search ){

                let check_message = document.querySelectorAll('.check_message:checked');

                let messages = Array.from(check_message).map(el => {
                    let id = el.id.split('_')[2];
                    let formFinal = document.querySelector('#' + form + id);
                    let serialized = Array.from(new FormData(formFinal)).map(kv => kv.join("=")).join("&");
                    return serialized;
                });

                document.querySelectorAll('.check_messages').forEach(function(el) {
                    el.checked = false;
                });

                if( messages.length > 0 ){
                    changeMessageType( messages, changeType, search );
                }
            }

            function moveMessage( e, form, messageID, changeType ){
                e.preventDefault();
                var search = document.querySelector('.messageSearch').value;
                var messages = [];

                const formFinal = document.querySelector('#' + form + messageID);
                const formData = new FormData(formFinal);
                let serialized = "";
                for (const [key, value] of formData.entries()) {
                    serialized += key + "=" + value + "&";
                }
                serialized = serialized.slice(0, -1);

                messages.push( serialized );
                changeMessageType( messages, changeType, search );
            }

            function changeMessageType( messages, changeType, search ) {

                if (document.readyState === 'complete') {
                    var xhr = new XMLHttpRequest();
                    xhr.open('POST', '<?php echo( admin_url( 'admin-ajax.php' ) ); ?>', true);
                    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                    
                    xhr.onreadystatechange = function() {
                        if (this.readyState === XMLHttpRequest.DONE && this.status === 200) {
                            var response = JSON.parse(this.responseText);
                            if (response.success === 1) {
                                document.querySelector('#results').innerHTML = response.result;
                                document.querySelector('.paginator').innerHTML = response.paginator;
                                var akkordeon = document.getElementsByClassName('akkordeonButton');
                                for (var x = 0; x < akkordeon.length; x++) {
                                    akkordeon[x].addEventListener('click', function() {
                                        this.classList.toggle('akkordeonButtonAktiv');
                                        var akkordeonEinheit = this.nextElementSibling;
                                        if (akkordeonEinheit.style.display === 'block') {
                                        akkordeonEinheit.style.display = 'none';
                                        } else {
                                        akkordeonEinheit.style.display = 'block';
                                        }
                                    });
                                    akkordeon[x].addEventListener('click', function() {
                                        var id = this.id.split('_')[1];
                                        getDetail(id);
                                    }, { once: true });
                                }
                            } else {
                                alert(response.error_message);
                            }
                        }
                    };
                    xhr.send(
                        "action=change_message_type" +
                        "&messageType=<?php echo( esc_js( $messageType ) ); ?>" +
                        "&changeType=" + changeType +
                        "&messages=" + encodeURIComponent(JSON.stringify(messages)) +
                        "&search=" + search +
                        "&search_nonce=<?php echo( wp_create_nonce( 'render-messages_'.esc_js( $messageType ) ) ); ?>"
                    );
                }

            }

            function deleteMessages( form, search ){

                let check_message = document.querySelectorAll('.check_message:checked');

                let messages = Array.from(check_message).map(el => {
                    let id = el.id.split('_')[2];
                    let formFinal = document.querySelector('#' + form + id);
                    let serialized = Array.from(new FormData(formFinal)).map(kv => kv.join("=")).join("&");
                    return serialized;
                });

                document.querySelectorAll('.check_messages').forEach(function(el) {
                    el.checked = false;
                });
                
                if( messages.length > 0 ){
                    deleteMessage( messages, search );
                }
            }

            function deleteSingleMessage( e, form, messageID ){
                e.preventDefault();
                var search = document.querySelector('.messageSearch').value;
                var messages = [];


                const formFinal = document.querySelector('#' + form + messageID);
                const formData = new FormData(formFinal);
                let serialized = "";
                for (const [key, value] of formData.entries()) {
                    serialized += key + "=" + value + "&";
                }
                serialized = serialized.slice(0, -1);

                messages.push( serialized );

                deleteMessage( messages, search );
            }

            function deleteMessage( messages, search ) {

                if (document.readyState === 'complete') {
                    var xhr = new XMLHttpRequest();
                    xhr.open("POST", '<?php echo( admin_url( "admin-ajax.php" ) ); ?>');
                    xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");

                    xhr.onload = function() {
                        if (xhr.status === 200) {
                        var response = JSON.parse(xhr.responseText);
                        if (response.success == 1) {
                            document.querySelector("#results").innerHTML = response.result;
                            document.querySelector(".paginator").innerHTML = response.paginator;

                            var akkordeon = document.getElementsByClassName("akkordeonButton");
                            for (var i = 0; i < akkordeon.length; i++) {
                            akkordeon[i].addEventListener("click", function() {
                                this.classList.toggle("akkordeonButtonAktiv");
                                var akkordeonEinheit = this.nextElementSibling;
                                if (akkordeonEinheit.style.display === "block") {
                                akkordeonEinheit.style.display = "none";
                                } else {
                                akkordeonEinheit.style.display = "block";
                                }
                            });
                            akkordeon[i].addEventListener("click", function() {
                                var id = this.id.split("_")[1];
                                getDetail(id);
                            }, { once: true });
                            }
                        } else {
                            alert(response.error_message);
                        }
                        }
                    };

                    xhr.send(
                        "action=delete_message" +
                        "&messageType=<?php echo( esc_js( $messageType ) ); ?>" +
                        "&messages=" + encodeURIComponent(JSON.stringify(messages)) +
                        "&search=" + search +
                        "&search_nonce=<?php echo( wp_create_nonce( "render-messages_".esc_js( $messageType ) )); ?>"
                    );
                }

            }

            function saveListParameter(e, listKey, buttonId) {
                e.preventDefault();
                var xhr = new XMLHttpRequest();
                xhr.open("POST", '<?php echo( admin_url( "admin-ajax.php" ) ); ?>', true);
                xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");

                xhr.onload = function() {
                    if (xhr.status === 200) {
                        var response = JSON.parse(xhr.responseText);
                        if (response.success == 1) {
                            document.getElementById(buttonId).style.display = "none";
                            alert( response.data.message );
                        } else {
                            alert( response.data.error_message );
                        }
                    }
                };

                xhr.send(
                    "action=save_list_parameter" +
                    "&messageType=<?php echo( esc_js( $messageType ) ); ?>" +
                    "&listKey=" + listKey +
                    "&security_nonce=<?php echo( wp_create_nonce( "save_list_nonce_" . esc_js( $messageType ) )); ?>"
                );
            }

            function saveWhitelistParameter(e, whitelistKey, buttonId) {
                e.preventDefault();
                var xhr = new XMLHttpRequest();
                xhr.open("POST", '<?php echo( admin_url( "admin-ajax.php" ) ); ?>', true);
                xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");

                xhr.onload = function() {
                    if (xhr.status === 200) {
                        var response = JSON.parse(xhr.responseText);
                        if (response.success == 1) {
                            // Den Button ausblenden
                            document.getElementById(buttonId).style.display = "none";
                            alert( response.data.message );
                        } else {
                            // Fehler beim Speichern
                            alert( response.data.error_message );
                        }
                    }
                };

                xhr.send(
                    "action=save_whitelist_parameter" +
                    "&messageType=<?php echo( esc_js( $messageType ) ); ?>" +
                    "&whitelistKey=" + whitelistKey +
                    "&security_nonce=<?php echo( wp_create_nonce( "save_whitelist_nonce_" . esc_js( $messageType ) )); ?>"
                );
            }

            function insertIntoNestedObject(existingObject, inputString, value) {
                // String in ein Array aufteilen
                var keys = inputString.split("->");
                
                // Aktuelles Objekt auf das bestehende Objekt setzen
                var currentObject = existingObject;

                // Iteriere durch die Schlüssel und erstelle das verschachtelte assoziative Array
                for (var i = 0; i < keys.length; i++) {
                    var key = keys[i];
                    if (i === keys.length - 1) {
                        // Wenn wir den letzten Schlüssel erreicht haben, setze den Wert
                        currentObject[key] = value;
                    } else {
                        // Andernfalls erstelle ein neues leeres Objekt, wenn der Schlüssel noch nicht existiert
                        if (!currentObject[key]) {
                            currentObject[key] = {};
                        }
                        currentObject = currentObject[key];
                    }
                }
            }

            function savePattern(e, messageID, buttonId) {
                e.preventDefault();
                var elements = document.getElementsByClassName("check_return_attribute_" + messageID);
                var patternArray = {};
                if (elements.length > 0) {
                    // Hier kannst du mit den gefundenen Elementen arbeiten';
                    for (var i = 0; i < elements.length; i++) {
                        var element = elements[i];
                        if(element.checked){                            
                            var peer = document.getElementById(element.getAttribute("peer"));
                            if(peer.checked){
                                insertIntoNestedObject(patternArray, element.value, peer.value);
                            }else{
                                insertIntoNestedObject(patternArray, element.value, null);
                            }
                        }
                    }
                    /*if(pattern){
                        pattern += ']';
                    }*/
                }
                var arrayKeys = Object.keys(patternArray);
                if (arrayKeys.length > 0) {
                    var xhr = new XMLHttpRequest();
                    xhr.open("POST", '<?php echo( admin_url( "admin-ajax.php" ) ); ?>', true);
                    xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");

                    xhr.onload = function() {
                        if (xhr.status === 200) {
                            var response = JSON.parse(xhr.responseText);
                            if (response.success == 1) {
                                // Den Button ausblenden
                                //document.getElementById(buttonId).style.display = "none";
                                alert( response.data.message );
                            } else {
                                // Fehler beim Speichern
                                alert( response.data.error_message );
                            }
                        }
                    };

                    xhr.send(
                        "action=save_pattern" +
                        "&messageType=<?php echo( esc_js( $messageType ) ); ?>" +
                        "&key=" + JSON.stringify(patternArray) +
                        "&security_nonce=<?php echo( wp_create_nonce( "save_pattern_nonce_" . esc_js( $messageType ) )); ?>"
                    );
                }else{
                    alert('<?php echo( __( 'Please choose the message attributes which you want to save as pattern!', 'gdpr-compliant-recaptcha-for-all-forms' ) ); ?>');
                }
            }

        </script>
        <?php
    }

    public function render_message() {
        $message_type;
        $message_id;
        $message_nonce;
        if ( ! ( 
                isset( $_POST[ 'messageID' ] )
                && isset( $_POST[ 'messageType' ] )
                && isset( $_POST[ 'message_nonce' ] )
                ) 
        ){
            $array_result = array(
                'success' => 0,
                'error_message' => __( 'Render action is invalid!', 'gdpr-compliant-recaptcha-for-all-forms' )
            );
            wp_send_json($array_result);
            exit;
        }else{
            $message_type = filter_var( $_POST[ 'messageType' ], FILTER_SANITIZE_NUMBER_INT );
            $message_id = filter_var( $_POST[ 'messageID' ], FILTER_SANITIZE_NUMBER_INT );
            $message_nonce = filter_var( $_POST[ 'message_nonce' ], FILTER_UNSAFE_RAW );
            if( ! wp_verify_nonce( $message_nonce, 'get-detail-'.$message_id.$message_type ) ){
                $array_result = array(
                    'success' => 0,
                    'error_message' => __( 'Render action is invalid!', 'gdpr-compliant-recaptcha-for-all-forms' )
                );
                wp_send_json( $array_result );
                exit;
            }
        }
        $details = $this->get_message_details( $message_id, $message_type );
        $rgm_ajax = false;
        if( isset( $details[ 0 ] ) )
            $rgm_ajax = esc_attr( $details[ 0 ]->rgm_ajax );
        $html_details ='
            <table class="message">
                <thead>
                    <tr class="table-header">
        ';
        if( $message_type == 4 && ! $rgm_ajax )
            $html_details .='<th>' . __( 'Choose<br> pattern', 'gdpr-compliant-recaptcha-for-all-forms' ) . '</th>';
        $html_details .= '<th>' . __( 'Field', 'gdpr-compliant-recaptcha-for-all-forms' ) . '</th>';
        if( $message_type == 4 && ! $rgm_ajax )
            $html_details .='<th>' . __( 'Choose<br> pattern', 'gdpr-compliant-recaptcha-for-all-forms' ) . '</th>';
        $html_details .= '
                        <th>' . __( 'Value', 'gdpr-compliant-recaptcha-for-all-forms' ) . '</th>
                    </tr>
                </thead>
                <tbody>
        ';
        //Set the details page for each message
        foreach ( $details as $detail ) {
            $html_details .= '<tr class="table-body">';
            if( $message_type == 4 && ! $rgm_ajax )
                if( $detail->rgm_posted )
                    $html_details .= '<td class="check_returnAttribute_' . $message_id . '"> <input type="checkbox" value="' . esc_attr( $detail->rgd_attribute )  . '" onchange="document.getElementById(\'check_return_value_' . $message_id . '_' . $detail->rgd_id . '\').checked *= this.checked" name="check_return_attribute" peer="check_return_value_' . $message_id . '_' . $detail->rgd_id . '" class="check_return_attribute_' . $message_id . '" id="check_return_attribute_' . $message_id . '_' . $detail->rgd_id . '" /></td>';
                else
                    $html_details .= '<td class="check_returnAttribute_' . $message_id . '"> </td>';
            $html_details .= '<td class="returnAttribute">' . esc_attr( $detail->rgd_attribute ) . ':</td>';
            if( $message_type == 4 && ! $rgm_ajax )
                if( $detail->rgm_posted )
                    $html_details .= '<td class="check_returnValue_' . $message_id . '"> <input type="checkbox" value="' . esc_attr( $detail->rgd_value )  . '" onchange="document.getElementById(\'check_return_attribute_' . $message_id . '_' . $detail->rgd_id . '\').checked += this.checked " name="check_return_value" class="check_return_value_' . $message_id . '" id="check_return_value_' . $message_id . '_' . $detail->rgd_id . '" /></td>';
                else
                    $html_details .= '<td class="check_returnValue_' . $message_id . '"> </td>';
            $html_details .= '<td class="returnAttribute">' . esc_attr( $detail->rgd_value ) . '</td>
                </tr>';
        }
        $html_details .= '</tbody></table>';
        $array_result = array(
            'success' => 1,
            'result' => $html_details
        );

        wp_send_json( $array_result );
    }

    /** List Ajax-Action*/
    function save_list_parameter_callback() {

        // Überprüfen der Sicherheitsnonce
        $message_type = filter_var( $_POST[ 'messageType' ], FILTER_VALIDATE_INT );
        $security_nonce = filter_var( $_POST[ 'security_nonce' ], FILTER_UNSAFE_RAW );

        if ( ! wp_verify_nonce( $security_nonce, 'save_list_nonce_' . $message_type ) ) {
            $array_result = array(
                'error_message' => __( 'Unauthorized request!', 'gdpr-compliant-recaptcha-for-all-forms' )
            );
            wp_send_json_error( $array_result );
            exit;
        }
    
        // Get whitelisting parameters
        $list_key = sanitize_text_field( $_POST[ 'listKey' ] );
    
        $existing_option = get_option( Option::POW_EXPLICIT_ACTION );
        $existing_lines = preg_split( "/\r\n|\n|\r/", $existing_option );
    
        // Check, whether the listing-parameter already exists
        if ( ! in_array( $list_key, $existing_lines ) ) {
            // If not add the new parameter
            $existing_lines[] = $list_key;
    
            // Transform to String again
            $updated_option = implode( "\n", $existing_lines );
    
            // Save the option
            update_option( Option::POW_EXPLICIT_ACTION, $updated_option );
    
            // Erfolgsmeldung zurückgeben
            wp_send_json_success( 
                array( 
                    'message' => __( 'Ajax-action successfully listed.', 'gdpr-compliant-recaptcha-for-all-forms' ) 
                ) 
            );
        } else {
            // Whitelisting parametert already in place
            wp_send_json_success( array( 'message' => __( 'Ajax-action already listed.', 'gdpr-compliant-recaptcha-for-all-forms' ) ) );
        }
    
        exit;
    }

    /** Whitelist Ajax-Action*/
    function save_whitelist_parameter_callback() {

        // Überprüfen der Sicherheitsnonce
        $message_type = filter_var( $_POST[ 'messageType' ], FILTER_VALIDATE_INT );
        $security_nonce = filter_var( $_POST[ 'security_nonce' ], FILTER_UNSAFE_RAW );

        if ( ! wp_verify_nonce( $security_nonce, 'save_whitelist_nonce_' . $message_type ) ) {
            $array_result = array(
                'error_message' => __( 'Unauthorized request!', 'gdpr-compliant-recaptcha-for-all-forms' )
            );
            wp_send_json_error( $array_result );
            exit;
        }
    
        // Get whitelisting parameters
        $whitelist_key = sanitize_text_field( $_POST[ 'whitelistKey' ] );
    
        $existing_option = get_option( Option::POW_ACTION_WHITELIST );
        $existing_lines = preg_split( "/\r\n|\n|\r/", $existing_option );
    
        // Check, whether the whitelisting-parameter already exists
        if ( ! in_array( $whitelist_key, $existing_lines ) ) {
            // If not add the new parameter
            $existing_lines[] = $whitelist_key;
    
            // Transform to String again
            $updated_option = implode( "\n", $existing_lines );
    
            // Save the option
            update_option( Option::POW_ACTION_WHITELIST, $updated_option );
    
            // Erfolgsmeldung zurückgeben
            wp_send_json_success( 
                array( 
                    'message' => __( 'Ajax-action successfully whitelisted.', 'gdpr-compliant-recaptcha-for-all-forms' ) 
                ) 
            );
        } else {
            // Whitelisting parametert already in place
            wp_send_json_success( array( 'message' => __( 'Ajax-action already whitelisted.', 'gdpr-compliant-recaptcha-for-all-forms' ) ) );
        }
    
        exit;
    }

    /** Whitelist Ajax-Action*/
    function save_pattern_callback() {

        // Check security nonce
        $message_type = filter_var( $_POST[ 'messageType' ], FILTER_VALIDATE_INT );
        $security_nonce = filter_var( $_POST[ 'security_nonce' ], FILTER_UNSAFE_RAW );

        if ( ! wp_verify_nonce( $security_nonce, 'save_pattern_nonce_' . $message_type ) ) {
            $array_result = array(
                'error_message' => __( 'Unauthorized request!', 'gdpr-compliant-recaptcha-for-all-forms' )
            );
            wp_send_json_error( $array_result );
            exit;
        }
    
        // Get whitelisting parameters
        $pattern = stripslashes( sanitize_text_field( $_POST[ 'key' ] ) );
    
        $existing_option = get_option( Option::POW_PARAMETER_PATTERN );
        $existing_lines = preg_split( "/\r\n|\n|\r/", $existing_option );
    
        // Check, whether the whitelisting-parameter already exists
        if ( ! in_array( $pattern, $existing_lines ) ) {
            // If not add the new parameter
            $existing_lines[] = $pattern;
    
            // Transform to String again
            $updated_option = implode( "\n", $existing_lines );
    
            // Save the option
            update_option( Option::POW_PARAMETER_PATTERN, $updated_option );
    
            // Erfolgsmeldung zurückgeben
            wp_send_json_success( 
                array( 
                    'message' => __( 'Pattern added successfully.', 'gdpr-compliant-recaptcha-for-all-forms' ) 
                ) 
            );
        } else {
            // Pattern already in place
            wp_send_json_success( array( 'message' => __( 'Pattern already exists.', 'gdpr-compliant-recaptcha-for-all-forms' ) ) );
        }
    
        exit;
    }

    /** Add the page for saved messages */
    public function render_messages() {
        
        $search;
        $message_type;
        $search_nonce;
        if ( ! ( 
                isset( $_POST[ 'search' ] ) 
                && isset( $_POST[ 'messageType' ] )
                && isset( $_POST[ 'search_nonce' ] )
                ) 
            ){
            $array_result = array(
                'success' => 0,
                'error_message' => __( 'Multiple render action is invalid!', 'gdpr-compliant-recaptcha-for-all-forms' )
            );
            wp_send_json( $array_result );
            exit;
        }else{
            $search = filter_var( $_POST[ 'search' ], FILTER_UNSAFE_RAW );
            $message_type = filter_var( $_POST[ 'messageType' ], FILTER_VALIDATE_INT );
            $search_nonce = filter_var( $_POST[ 'search_nonce' ], FILTER_UNSAFE_RAW );
            if( ! wp_verify_nonce( $search_nonce, 'render-messages_' . $message_type ) ){
                $array_result = array(
                    'success' => 0,
                    'error_message' => __( 'Multiple render action is invalid!', 'gdpr-compliant-recaptcha-for-all-forms' )
                );
                wp_send_json( $array_result );
                exit;
            }
        }

        $rows = Option::get_rows( $search , $message_type );
        $per_page = 25;
        $pages = ceil( $rows / $per_page );

        $page = 1;
        if( isset( $_POST[ 'page' ] ) ){
            $page_raw = filter_var( $_POST[ 'page' ], FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE );
            if( $pages >= $page_raw && $page_raw > 0 ){
                $page = $page_raw;
            }
        }

        $start = ( $page - 1 ) * $per_page;
        $messages = $this->get_messages( $search, $message_type, $start, $per_page );

        $html = "";
        $paginator = $this->get_paginator( $rows, $page, $pages );
        $count = 0;
        foreach ( $messages as $message ) {
            
            $rgm_id = esc_attr( $message->rgm_id );
            $rgm_title = esc_attr( $message->rgm_title );
            $rgm_date = esc_attr( $message->rgm_date );
            $rgm_ajax = esc_attr( $message->rgm_ajax );
            $rgm_action = esc_attr( $message->rgm_action );
            $action_listed = false;
            $action_whitelisted = false;
            $action_patterned = false;
            $explicit_mode = get_option( Option::POW_EXPLICIT_MODE );

            $existing_list = get_option( Option::POW_EXPLICIT_ACTION );
            $existing_lines_list = preg_split( "/\r\n|\n|\r/", $existing_list );
            $existing_whitelist = get_option( Option::POW_ACTION_WHITELIST );
            $existing_lines_whitelist = preg_split( "/\r\n|\n|\r/", $existing_whitelist );
        
            // Check, whether the whitelisting-parameter already exists
            if ( in_array( $rgm_action, $existing_lines_list ) )
                $action_listed = true;
            if ( in_array( $rgm_action, $existing_lines_whitelist ) )
                $action_whitelisted = true;

            $html.= '
                <table id="resultTable">
                <col style="width:40px">
                <tr>
                <td class="check_message_col"> <input type="checkbox" name="check_message" class="check_message" id="check_message_'.$rgm_id.'" /></td>
                <td><button class="akkordeonButton" id="akkordeonButton_'.$rgm_id.'">
                            '.$rgm_date.' '.$rgm_title.'
                </button>
                <div class="akkordeonEinheit">
                    <div id="messageDetails'.$rgm_id.'">
                    </div>
                    <input type="hidden" name="messageNonce" id="messageNonce'.$rgm_id.'" value="'.wp_create_nonce( 'get-detail-'.$rgm_id.$message_type ).'" />
            ';
            $html.= '<table><th>';
            if (  $message_type != 1 && $message_type != 4 ){
                $html.= '
                        <td>
                        <form id="messageForm'.$rgm_id.'" onSubmit="moveMessage( event, \'messageForm\', '.$rgm_id.', 1 );">
                            <input type="hidden" name="messsageID" id="messsageID" value="'.$rgm_id.'" />
                            <input type="hidden" name="moveNonce" id="moveNonce" value="'.wp_create_nonce( 'move-message-'.$rgm_id.$message_type.'1' ).'" />
                            <input type="submit" class="trashButton button-secondary" id="trashButton" name="trashButton" value="'.__( 'Move to Messages', 'gdpr-compliant-recaptcha-for-all-forms' ).'" />
                        </form>
                        </td>
                ';
            }
            if (  $message_type != 2 && $message_type != 4 ){
                $html.= '
                        <td>
                        <form id="spamForm'.$rgm_id.'" onSubmit="moveMessage( event, \'spamForm\', '.$rgm_id.', 2 );">
                            <input type="hidden" name="messsageID" id="messsageID" value="'.$rgm_id.'" />
                            <input type="hidden" name="moveNonce" id="moveNonce" value="'.wp_create_nonce( 'move-message-'.$rgm_id.$message_type.'2' ).'" />
                            <input type="submit" class="trashButton button-secondary" id="trashButton" name="trashButton" value="'.__( 'Move to Spam', 'gdpr-compliant-recaptcha-for-all-forms' ).'" />
                        </form>
                        </td>
                ';
            }
            if ( $message_type != 3 && $message_type != 4 ){
                $html.= '
                        <td>
                        <form id="trashForm'.$rgm_id.'" onSubmit="moveMessage( event, \'trashForm\', '.$rgm_id.', 3 );">
                            <input type="hidden" name="messsageID" id="messsageID" value="'.$rgm_id.'" />
                            <input type="hidden" name="moveNonce" id="moveNonce" value="'.wp_create_nonce( 'move-message-'.$rgm_id.$message_type.'3' ).'" />
                            <input type="submit" class="trashButton button-secondary" id="trashButton" name="trashButton" value="'.__( 'Move to Trash', 'gdpr-compliant-recaptcha-for-all-forms' ).'" />
                        </form>
                        </td>
                ';
            }
            if ( $rgm_ajax && $rgm_action && ! $explicit_mode && ! $action_whitelisted ){
                $html.= '
                    <td>
                    <form id="whitelistForm'.$rgm_id.'" onSubmit="saveWhitelistParameter(event, \''.$rgm_action.'\', \'block_Button_' . $rgm_id . '\');">
                        <input type="hidden" name="messsageID" id="messsageID" value="'.$rgm_id.'" />
                        <input type="submit" id="block_Button_' . $rgm_id . '" class="blockButton button-primary" name="blockButton" value="'.__('Whitelist type of submission', 'gdpr-compliant-recaptcha-for-all-forms').'" />
                    </form>
                    </td>
                ';
            }
            if ( $rgm_ajax && $rgm_action && $explicit_mode && ! $action_listed ){
                $html.= '
                    <td>
                    <form id="whiteList'.$rgm_id.'" onSubmit="saveListParameter(event, \''.$rgm_action.'\', \'list_Button_' . $rgm_id . '\');">
                        <input type="hidden" name="messsageID" id="messsageID" value="'.$rgm_id.'" />
                        <input type="submit" id="list_Button_' . $rgm_id . '" class="listButton button-primary" name="listButton" value="'.__('Enhance spam check on type of action', 'gdpr-compliant-recaptcha-for-all-forms').'" />
                    </form>
                    </td>
                ';
            }
            if ( $message_type == 4 && ! $rgm_ajax ){
                $html.= '
                    <td>
                    <form id="patternForm' . $rgm_id . '" onSubmit=\'savePattern(event, "' . $rgm_id . '", "pattern_Button_' . $rgm_id . '");\'>
                        <input type="hidden" name="messsageID" id="messsageID" value="'.$rgm_id.'" />
                        <input type="submit" id="pattern_Button_' . $rgm_id . '" class="patternButton button-primary" name="patternButton" value="'.__('Enhance spam check on type of submission', 'gdpr-compliant-recaptcha-for-all-forms').'" />
                    </form>
                    </td>
                ';
            }
            if ( $message_type == 3 || $message_type == 4 ){
                $html.= '
                        <td>
                        <form id="deleteForm'.$rgm_id.'" onSubmit="deleteSingleMessage( event, \'deleteForm\', '.$rgm_id.' );">
                            <input type="hidden" name="messsageID" id="messsageID" value="'.$rgm_id.'" />
                            <input type="hidden" name="deleteNonce" id="deleteNonce" value="'.wp_create_nonce( 'delete-message-'.$rgm_id.$message_type ).'" />
                            <input type="submit" class="trashButton button-primary" id="trashButton" name="trashButton" value="'.__( 'Delete', 'gdpr-compliant-recaptcha-for-all-forms' ).'" />
                        </form>
                        </td>
                ';
            }
            $html.= '</th></table>';
            $html.= '</div></td>
            </tr>
            </table>';
        }
        $array_result = array(
            'success' => 1,
            'result' => $html,
            'paginator' => $paginator
        );
        
        wp_send_json($array_result);

    }

    /* Show a request to evaluate the plugin if not yet shown*/
    private function show_evaluation_request( $message_type, $rows ){
        // Firstly check the preconditions
        if( $message_type == 2 // Are we on the spam page for spam messages?
            && $rows > 10 // Is the number of spam messages greater than 10?
        ){

            $review_link = '<a href="https://wordpress.org/support/plugin/gdpr-compliant-recaptcha-for-all-forms/reviews/#new-post">Help us and rate it</a>';
            $faq_link = '<a href="https://wordpress.org/support/plugin/gdpr-compliant-recaptcha-for-all-forms/">Get help in the support forum</a>';
            $line_break = '<br>';
            $smiley = '<span class="large-smiley">&#128578;</span>';
            $thinking_smiley = '<span class="large-smiley">&#129300;</span>';
            
            $message = __('%s Happy with the plugin? %s %s %s Problems, questions, hints, improvements? %s', 'gdpr-compliant-recaptcha-for-all-forms');
            $message_with_links = sprintf($message, $smiley, $review_link, $line_break, $thinking_smiley, $faq_link);

            add_settings_error(
                Option::PREFIX . 'options',
                'my-plugin-success',
                $message_with_links,
                'info'
            );
            settings_errors( Option::PREFIX . 'options' );
        }
    }

    /* Returns the action bar*/
    private function get_action_bar( $messageType ){
        ?>
        <input type="checkbox" class="check_messages" />
        <select name="messageAction" id="messageAction">
            <option value="bulk"><?php _e( 'Bulk actions', 'gdpr-compliant-recaptcha-for-all-forms' ); ?></option>
        <?php
        if( $messageType != 1 && $messageType != 4 ){
            ?>
            <option value="messageForm_1"><?php _e( 'Move to Messages', 'gdpr-compliant-recaptcha-for-all-forms' ); ?></option>
            <?php
        }
        if( $messageType != 2 && $messageType != 4 ){
            ?>
            <option value="spamForm_2"><?php _e( 'Move to Spam', 'gdpr-compliant-recaptcha-for-all-forms' ); ?></option>
            <?php
        }
        if( $messageType != 3 && $messageType != 4 ){
            ?>
            <option value="trashForm_3"><?php _e( 'Move to Trash', 'gdpr-compliant-recaptcha-for-all-forms' ); ?></option>
            <?php
        }
        if( $messageType == 3 || $messageType == 4 ){
            ?>
            <option value="deleteForm"><?php _e( 'Delete', 'gdpr-compliant-recaptcha-for-all-forms' ); ?></option>
            <?php
        }
        ?>
        </select>
        <input type="button" class="ApplyButton button button-primary" id="ApplyButton" name="ApplyButton" value="<?php _e( 'Apply', 'gdpr-compliant-recaptcha-for-all-forms' ); ?>" onClick="doMessageAction(event);" />
        <input type="button" class="DeleteAllButton button button-primary" id="DeleteAllButton" name="DeleteAllButton" value="<?php _e( 'Delete all', 'gdpr-compliant-recaptcha-for-all-forms' ); ?>" onClick="doDeleteAll(event);" />
        <?php
        _e( 'Search', 'gdpr-compliant-recaptcha-for-all-forms' ); ?>: <input type="text" class="messageSearch" name="messageSearch" /><br>
        <?php
        return;
    }

    /* Returns a paginator*/
    private function get_paginator( $rows, $page, $pages ){
        $html = $rows . ' ' . __( 'messages', 'gdpr-compliant-recaptcha-for-all-forms' ) . ' ';
        $html .= '<input type="button" onClick="messageSearch(1);" value="<<" '.( $page > 1 ? '' : 'disabled ').'/>';
        $html .= '<input type="button" onClick="messageSearch( '.( ( $page - 1 ) < 1 ? 1 : ( $page - 1 ) ) .' );" value="<" '.( $page > 1 ? '' : 'disabled ').'/>';
        $html .= $page . ' ' . __( 'out of', 'gdpr-compliant-recaptcha-for-all-forms' ). ' ' . $pages;
        $html .= '<input type="button" onClick="messageSearch( '.( ( $page + 1 ) > $pages ? $pages : ( $page + 1 ) ) .' );" value=">" '.( $page < $pages ? '' : 'disabled ' ).'/>';
        $html .= '<input type="button" onClick="messageSearch('.$pages.');" value=">>" '.( $page < $pages ? '' : 'disabled ' ).'/>';
        return $html;
    }

    /**Get all messages */
    /*private function get_rows( $search, $messageType ){
        global $wpdb;
        $rows = $wpdb->get_results(
            $wpdb->prepare("
                    SELECT COUNT(*) as count
                    FROM(
                        SELECT DISTINCT rgm.rgm_id
                        FROM " . $wpdb->prefix . "recaptcha_gdpr_message_rgm rgm
                        JOIN " . $wpdb->prefix . "recaptcha_gdpr_details_rgd rgd
                        ON rgm.rgm_id = rgd.rgm_id
                        WHERE rgm.rgm_type = %s
                        AND ( rgd.rgd_attribute LIKE CONCAT('%',%s,'%')
                            OR rgd.rgd_value LIKE CONCAT('%',%s,'%')
                            )
                    ) counter
                ", $messageType, $search, $search
            )
        );
        $count = 0;
        foreach ( $rows as $row ) {
            $count = $row->count;
        }
        
        return $count;
    }*/

    /**Get all messages */
    private function get_messages( $search, $messageType, $start, $pages ){
        global $wpdb;

        // Anfrage ausführen
        $results = $wpdb->get_results(
            $wpdb->prepare( "SELECT DISTINCT rgm.*
                            FROM " . $wpdb->prefix . "recaptcha_gdpr_message_rgm rgm
                            JOIN " . $wpdb->prefix . "recaptcha_gdpr_details_rgd rgd
                              ON rgm.rgm_id = rgd.rgm_id
                            WHERE rgm.rgm_type = %s
                              AND ( rgd.rgd_attribute LIKE CONCAT('%',%s,'%')
                                    OR rgd.rgd_value LIKE CONCAT('%',%s,'%')
                                  )
                            ORDER BY rgm.rgm_date DESC
                            LIMIT %d, %d
                           ", $messageType, $search, $search, $start, $pages
            )
        );

        return $results;
    }

    /**Get all message details */
    private function get_message_details( $messageID, $messageType ){
        global $wpdb;
        // Anfrage ausführen
        $results = $wpdb->get_results(
            $wpdb->prepare( "SELECT rgm.rgm_ajax, rgd.*
                            FROM " . $wpdb->prefix . "recaptcha_gdpr_details_rgd rgd
                            JOIN " . $wpdb->prefix . "recaptcha_gdpr_message_rgm rgm
                              ON rgm.rgm_id = rgd.rgm_id
                            WHERE rgd.rgm_id = %d
                              AND rgm.rgm_type = %d
                           ", $messageID, $messageType
            )
        );

        return $results;
    }

    /**Delete message*/
    public function delete_message( $messages ){
        if ( ! ( 
                isset( $_POST[ 'search' ] )
                && isset( $_POST[ 'search_nonce' ] )
                && isset( $_POST[ 'messageType' ] ) 
                )
            ){
            $array_result = array(
                'success' => 0,
                'error_message' => __( 'Delete action is invalid!', 'gdpr-compliant-recaptcha-for-all-forms' )
            );
            wp_send_json( $array_result );
            exit;
        }

        global $wpdb;
        $message;
        $message_type = filter_var( $_POST[ 'messageType' ], FILTER_VALIDATE_INT );
        $wpdb->query( 'START TRANSACTION' );
        $arrayVariable = json_decode(stripslashes($_POST['messages']));

        if( $arrayVariable ){
            foreach( $arrayVariable as $raw_message ) {
                parse_str( $raw_message, $message );
                
                if ( ! ( 
                        isset( $message[ 'deleteNonce' ] )
                        && isset( $message[ 'messsageID' ] )
                        && wp_verify_nonce( $message[ 'deleteNonce' ], 'delete-message-'.$message[ 'messsageID' ].$message_type )
                        )
                ){
                    $array_result = array(
                        'success' => 0,
                        'error_message' => __( 'Delete action is invalid!', 'gdpr-compliant-recaptcha-for-all-forms' )
                    );
                    wp_send_json($array_result);
                }
                $message_id = filter_var( $message[ 'messsageID' ], FILTER_VALIDATE_INT );

                // Anfrage ausführen
                $wpdb->query(
                    $wpdb->prepare("DELETE FROM " . $wpdb->prefix . "recaptcha_gdpr_message_rgm
                                    WHERE rgm_id = %d
                                    AND rgm_type = %d
                                ", $message_id, $message_type
                    )
                );

                // Anfrage ausführen
                $wpdb->query(
                    $wpdb->prepare( "DELETE FROM " . $wpdb->prefix . "recaptcha_gdpr_details_rgd
                                    WHERE rgm_id = %d
                                ", $message_id
                    )
                );

            }
        }else{
            // Anfrage ausführen
            $wpdb->query(
                $wpdb->prepare("DELETE FROM " . $wpdb->prefix . "recaptcha_gdpr_message_rgm
                                WHERE rgm_type = %d
                            ", $message_type
                )
            );

            // Anfrage ausführen
            $wpdb->query("DELETE rgd FROM " . $wpdb->prefix . "recaptcha_gdpr_details_rgd rgd
                            LEFT JOIN " . $wpdb->prefix . "recaptcha_gdpr_message_rgm rgm ON rgd.rgm_id = rgm.rgm_id
                            WHERE rgm.rgm_id IS NULL"
            );
        }
        $wpdb->query( 'COMMIT') ;
        $this->render_messages();

    }

    /**Change the type of the message 1 = clean, 2= spam, 3= trash*/
    public function change_message_type(){

        if ( ! ( 
                isset( $_POST[ 'search' ] )
                && isset( $_POST[ 'search_nonce' ] )
                && isset( $_POST[ 'messageType' ] )
                && isset( $_POST[ 'changeType' ] )
                && isset( $_POST[ 'messages' ] )
               ) 
            ){
            $array_result = array(
                'success' => 0,
                'error_message' => __( 'Change action is invalid!', 'gdpr-compliant-recaptcha-for-all-forms' )
            );
            wp_send_json($array_result);
            exit;
        }

        global $wpdb;
        $message;
        $message_type = filter_var( $_POST[ 'messageType' ], FILTER_VALIDATE_INT );
        $change_type = filter_var( $_POST[ 'changeType' ], FILTER_VALIDATE_INT );
        $arrayVariable = json_decode(stripslashes($_POST['messages']));
        
        foreach( $arrayVariable as $raw_message ) {
            parse_str( $raw_message, $message );
            if ( ! ( 
                    isset( $message[ 'moveNonce' ] )
                    && isset( $message[ 'messsageID' ] )
                    && wp_verify_nonce( $message[ 'moveNonce' ], 'move-message-'.$message[ 'messsageID' ].$message_type.$change_type )
                    )
            ){
                $array_result = array(
                    'success' => 0,
                    'error_message' => __( 'Change action is invalid!', 'gdpr-compliant-recaptcha-for-all-forms' )
                );
                wp_send_json( $array_result );
            }
            $message_id = filter_var( $message[ 'messsageID' ], FILTER_VALIDATE_INT );

            $wpdb->query(
                $wpdb->prepare( "UPDATE " . $wpdb->prefix . "recaptcha_gdpr_message_rgm
                                SET rgm_type = %d
                                WHERE rgm_id = %d
                                  AND rgm_type = %d
                            ", $change_type, $message_id, $message_type
                )
            );

        }
    
        $this->render_messages();
    }

} 
?>