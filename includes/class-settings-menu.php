<?php 

namespace VENDOR\RECAPTCHA_GDPR_COMPLIANT;

defined( 'ABSPATH' ) or die( 'Are you ok?' );

/**
 * Class Message_Page: Reflects the module for the administration of messages
 */

class Settings_Menu
{

    /** Holding the instance of this class */
    public static $instance;

    /** String that represents the name of the plugin */
    private $plugin_name;

    /** Option based action */
    const RCM_ACTION = Option::PREFIX . 'action';

    /** What to do with the action */
    const UPDATE = 'update';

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

    public function prepare_options(){
        //$boolOptionType = Option::BOOL;
        $POW_SAVE_SPAM_LABEL = sprintf(__( "If you want to check that only spam messages are blocked. You can see your saved spam messages <a href='%s'>here</a>", 'gdpr-compliant-recaptcha-for-all-forms' ), admin_url( 'admin.php', 'https' ) . Option::PAGE_QUERY_SPAM );
        $this->options = [
            Option::POW_SAVE_SPAM => new Option( __( 'Save spam messages', 'gdpr-compliant-recaptcha-for-all-forms' ),
                                            Option::BOOL,
                                            true,
                                            sprintf(__( "If you want to check that only spam messages are blocked. You can see your saved spam messages <a href='%s'>here</a>", 'gdpr-compliant-recaptcha-for-all-forms' ), admin_url( 'admin.php', 'https' ) . Option::PAGE_QUERY_SPAM )
                                        ),
            Option::POW_SAVE_CLEAN => new Option( __( 'Save clean messages', 'gdpr-compliant-recaptcha-for-all-forms' ),
                                        Option::BOOL,
                                        true,
                                        sprintf(__( "If you want to store your clean messages to the databse. You can see your saved clean messages <a href='%s'>here</a>", 'gdpr-compliant-recaptcha-for-all-forms' ), admin_url( 'admin.php', 'https' ) . Option::PAGE_QUERY_MESSAGES )
                                    ),
            Option::POW_MENU_POSITION => new Option( __( 'Messages Inbox Position', 'gdpr-compliant-recaptcha-for-all-forms' ),
                                        Option::INT,
                                        0,
                                        __("<br>Specifies on which position the messages inbox appears in the administration menu of Wordpress.<br>
                                        The default '0' means that the menu appears on the last position. The positioning number considers also submenu entries of wordpress.<br>
                                        Thus a position like '40' in fact may result in a real position of 8.<br>
                                        Therefore you have to try a bit with the figures to get your preferred position.<br>
                                        ", 'gdpr-compliant-recaptcha-for-all-forms' )
                                    ),
            Option::POW_BLOCK => new Option( __( 'Block spam', 'gdpr-compliant-recaptcha-for-all-forms' ),
                                                Option::BOOL,
                                                true,
                                                __( "If you want to block spam. If you want to flag spam, usually you will not block spam", 'gdpr-compliant-recaptcha-for-all-forms' )
                                            ),
            Option::POW_IP_WHITELIST => new Option( __( 'IP-Whitelist', 'gdpr-compliant-recaptcha-for-all-forms' ),
                                            Option::TEXT,
                                            true,
                                            __( "Add line by line and without seperator IPs, that you wish to whitelist. Example: <br> <br>192.0.0.1<br>241.x.x.xxx<br>...", 'gdpr-compliant-recaptcha-for-all-forms' )
                                        ),
            Option::POW_CF7 => new Option( __( 'Contcat Form 7 support', 'gdpr-compliant-recaptcha-for-all-forms' ),
                                    Option::BOOL,
                                    true,
                                    __( "When spam is identified, the contact form 7 processing is applied for a better contact form 7 integration<br>
                                    If you use contact form 7, this option is recommended<br>
                                    Does not affect messages that are not submitted via contact form 7",
                                    'gdpr-compliant-recaptcha-for-all-forms'
                                    )
                                ),
            Option::POW_FLAG_SPAM => new Option( __( 'Flag spam messages', 'gdpr-compliant-recaptcha-for-all-forms' ),
                                    Option::BOOL,
                                    false,
                                    __("If you just want to flag spam messages in a specific field or by creating a new field instead of blocking them<br>
                                    In this case you should disable 'Block spam'<br>
                                    This could be useful for example, if your message are routed to your mail-adress and you still want to get all mails, <br>
                                    but spam messages shall be flagged respectively and you use your mail programm to order the flagged mails into a spam folder",
                                    'gdpr-compliant-recaptcha-for-all-forms'
                                    )
                                ),
            Option::POW_FLAG_SAVE => new Option( __( 'Save spam messages with flag', 'gdpr-compliant-recaptcha-for-all-forms' ),
                                Option::BOOL,
                                true,
                                __("Indicates whether spam messages shall be saved with, or without flag<br>
                                For testing whether the flagging works as desired, it may be usefull to save the messages with flags",
                                'gdpr-compliant-recaptcha-for-all-forms'
                                )
                            ),
            Option::POW_FLAG_SUFFIXES => new Option( __( 'Fieldname:suffix to flag spam', 'gdpr-compliant-recaptcha-for-all-forms' ),
                                Option::TEXT,
                                "",
                                sprintf(__( "<br>When you have multiple sources for incoming messages (i.e. a contact form, a form to buy products, comments),<br>
                                you should add a field:suffix combination for each source, if the technical field names differ<br>
                                For each combination of field:suffix, add a new line<br> 
                                Example:<br>
                                subject:[spam]<br>
                                title: [spam]<br>
                                The subject of a flagged spam message with the following text 'New Request from xxx' would turn into '[spam]New Request from xxx'<br>
                                Usually the 'subject field' is appropriate in order to apply rules in your mail client easily<br>
                                The fieldname has to be the specific technical fieldname of the message which you want to flag<br>
                                If you don't know the exact technical fieldnames of the respective forms, you can get them this way:<br>
                                <ol>
                                    <li>Tick the box for 'Save clean messages'</li>
                                    <li>Post a message from the respective form</li>
                                    <li>Open the <a href='%s'>\"Messages\" inbox</a> and open your message that has been saved</li>
                                    <li>Look for the field you want to use for flagging, and take the name of the respective attribute without apostrophs</li>
                                </ol>",
                                'gdpr-compliant-recaptcha-for-all-forms' 
                        ), admin_url( 'admin.php', 'https' ) . Option::PAGE_QUERY_MESSAGES )
                            ),
            Option::POW_FLAG_TAGS => new Option( __( 'New "POST" fields to flag spam', 'gdpr-compliant-recaptcha-for-all-forms' ),
                            Option::TEXT,
                            "",
                            __( "<br>This option is usefull if you want to flag spam via specific new post fields<br>
                            These fields can be used during further processing (i.e. a mailer, some routines to store messages in your database, a mail client, ...)<br>
                            <strong>Beware: </strong> This option overrides existing fields with the same name, which may affect further processing<br>
                            If you want to be sure, that you do not override existing fields. Check the technical field names of your messages, like described for the suffixes<br>
                            If you have different follow-up processings, which require for different specific fields to flag spam,<br>
                            you can add multiple fields<br>
                            For each combination of field:value add a new line<br> 
                            Example: spam_filter:spam<br>
                            A flagged spam message with the following POST attributes ...<br>
                            {'name': 'Matthias Nordwig', 'email':'matthias.nordwig@programmiere.de', 'message':'Hi there'}<br>
                            ... would turn into ...
                            {'name': 'Matthias Nordwig', 'email':'matthias.nordwig@programmiere.de', 'message':'Hi there', 'spam_filter':'spam'}<br>",
                            'gdpr-compliant-recaptcha-for-all-forms' )
                        ),
            Option::POW_SIMULATE_SPAM => new Option( __( 'Simulate spam messages', 'gdpr-compliant-recaptcha-for-all-forms' ),
                        Option::BOOL,
                        false,
                        __("If checked, each incoming submission is treated as spam. This option can be used in order to test whether the flagging of a spam message works as desired. <br><strong>Do not forget to uncheck this option, as soon as your testing is done</strong>",
                        'gdpr-compliant-recaptcha-for-all-forms'
                        )
                    ),
            Option::POW_MESSAGE_HEADS => new Option( __( 'Subject fields', 'gdpr-compliant-recaptcha-for-all-forms' ),
                        Option::TEXT,
                        "",
                        sprintf(__( "<br>Custom the subject fields for your different forms, in order to see meaningfull titles on your saved messages page<br>
                        For each relevant field field:value add a new line<br> 
                        Example: subject<br>
                        The fieldname has to be the specific technical fieldname of the message which you want to flag<br>
                        If you don't know the exact technical fieldname of the respective field, you can get it this way:<br>
                        <ol>
                            <li>Tick the box for 'Save clean messages'</li>
                            <li>Post a message from the respective form</li>
                            <li>Open the <a href='%s'>\"Messages\" inbox</a> and open your message that has been saved</li>
                            <li>Look for the field you want to use for flagging, and take the name of the respective attribute without apostrophs</li>
                        </ol>",
                        'gdpr-compliant-recaptcha-for-all-forms' ), admin_url( 'admin.php', 'https' ) . Option::PAGE_QUERY_MESSAGES )
                    ),
            Option::POW_BLOCK_LOGIN => new Option( __( 'Apply for WordPress-Login', 'gdpr-compliant-recaptcha-for-all-forms' ),
                    Option::BOOL,
                    false,
                    __( "<strong>Beware</strong>: For every plugin that is securing the WP login I recommend to use this only,<br>
                        if you know how to switch it off without login. (i.e. by deleting the plugin files from your plugin directory)<br>
                        Because, if anything goes wrong the plugin will block your login", 'gdpr-compliant-recaptcha-for-all-forms' )
            ),
            Option::POW_SALT => new Option( __( 'Salt', 'gdpr-compliant-recaptcha-for-all-forms' ),
                                                Option::STRING,
                                                hash( 'sha256', date( "Y-m-d H:i:s.u" ) ),
                                                __("<br>Set this to a random string in order to give some unknown salt into the puzzle. It increases security, as it can't be guessed from client-side
                                                    <br>By default, this salt is generated as a hash from the point in time of your installation",
                                                    'gdpr-compliant-recaptcha-for-all-forms' )
                                        ),
            Option::POW_STAMP_LOG => new Option( __( 'Directory for used puzzles', 'gdpr-compliant-recaptcha-for-all-forms' ),
                                                    Option::STRING,
                                                    'gdpr_puzzles.txt',
                                                    __("<br>
                                                        <ol>
                                                            <li>Set this to a path and file name to store recently submitted puzzles</li>
                                                            <li>The current dir is the root directory of your Wordpress installation</li>
                                                            <li>Used hash-puzzles are saved and will not be re-used anymore</li> 
                                                            <li>This mechanism is important to avoid spamming during the period of validity of a puzzle, after it has been solved</li>
                                                            <li>Every 1000 entries the file is reseted</li>
                                                        </ol>",
                                                        'gdpr-compliant-recaptcha-for-all-forms'
                                                        )
                                                ),
            Option::POW_TIME_WINDOW => new Option( __( 'Time Window', 'gdpr-compliant-recaptcha-for-all-forms' ),
                                                        Option::INT,
                                                        10,
                                                        __("<br>The time a hash-puzzle is valid and has to be computed and solved anew", 'gdpr-compliant-recaptcha-for-all-forms' )
                                                ),
            Option::POW_DIFFICULTY => new Option( __( 'Difficulty', 'gdpr-compliant-recaptcha-for-all-forms' ),
                                                    Option::INT,
                                                    12,
                                                    __("<br>Set this to control the amount of computing power required to solve the hash-puzzle<br>
                                                        If you don't know about the concept of proof-of-work, don't change it<br>
                                                        Approximate number of hash guesses needed for difficulty target of:<br>
                                                        <ol>
                                                            <li>Difficulty 1-4: 10</li>
                                                            <li>Difficulty 5-8: 100</li>
                                                            <li>Difficulty 9-12: 1,000</li>
                                                            <li>Difficulty 13-16: 10,000</li>
                                                            <li>Difficulty 17-20: 100,000</li>
                                                            <li>Difficulty 21-24: 1,000,000</li>
                                                            <li>Difficulty 25-28: 10,000,000</li>
                                                            <li>Difficulty 29-32: 100,000,000</li>
                                                        </ol>",
                                                        'gdpr-compliant-recaptcha-for-all-forms'
                                                        )
                                                ),
        ];

        //Check whether the installation was done already
        if ( ! get_option( Option::POW_INSTALLED ) ){

            update_option( Option::POW_INSTALLED, true );

            foreach ( $this->options as $id => $option ) {

                update_option( $id, $option->getDefault() );

            }
        }
			
        //Name the plugin
        $this->plugin_name = __("GDPR-Compliant ReCaptcha",'gdpr-compliant-recaptcha-for-all-forms');

        $this->update_settings();

        foreach ( $this->options as $id => $option ) {

            $type = $option->getType();
            $filter = $this->get_option_filter( $type );
            $filtered_value = filter_var( get_option( $id ), $filter );

            $option->setValue( $type === Option::INT || $type === Option::BOOL ? intval( $filtered_value ) : strval( $filtered_value ) );
        }

        $this->display_options();
    }

    /** Wenn the plugin is run
     */
    public function run()
    {
        add_filter( sprintf( 'plugin_action_links_%s', plugin_basename( __FILE__ ) ), [ $this, 'get_action_links'] );
        add_action( 'admin_menu', [ $this, 'admin_menu'] );
        add_action( 'admin_init', [ $this, 'prepare_options' ] );
        add_filter( 'plugin_action_links_' . GDPR_COMPLIANT_PLUGIN_BASE, [ $this, 'add_settings_link' ] );
    }

    /**  Get links for settings page
     * 
     */
    public function get_action_links( $links )
    {
        return array_merge( ['settings' => sprintf( '<a href="options-general.php%s">%s</a>', Option::PAGE_QUERY, __( 'Settings', 'gdpr-compliant-recaptcha-for-all-forms' ) )], $links );
    }

    /** Add the admin menu for the plugin
     *
     */
    public function admin_menu()
    {
        $page = add_submenu_page( 'options-general.php'
                        , $this->plugin_name
                        , __( 'ReCaptcha GDPR Compliant', 'gdpr-compliant-recaptcha-for-all-forms' )
                        , 'manage_options'
                        , Option::PREFIX . 'options'
                        , [ $this, 'options_page']
        );
        add_action( "admin_print_styles-{$page}", [ $this, 'settings_page_styles'] );
    }

    // Add a "Settings" link to the plugin action links
    function add_settings_link( $links ) {
        $url = get_admin_url() . "options-general.php?page=" . Option::PREFIX . 'options';
        $settings_link = '<a href="' . $url . '">' . __('Settings', 'gdpr-compliant-recaptcha-for-all-forms') . '</a>';
        array_unshift($links, $settings_link);
        //$links[] = $settings_link;
        return $links;
    }

    /**Add style only for settings page */
    function settings_page_styles() {
        wp_enqueue_style( 'settingsPageStyle' );
    }

    /** Iterates through each option for the settings page of the plugin in order to show the input fields
     * 
     */
    public function display_options()
    {
        $args = [ 'before_section'  => '<div class="recaptchaSection">',
            'after_section'  => '</div>',
            'section_class' => 'recaptchaSectionInner',
        ];
        add_settings_section( Option::PREFIX . 'header_section', 
                            __( '
                                <ol>
                                <li>The plugin is now active on all of your forms and logins.</li>
                                <li>Facing problems? Give a note in the support forum and you will get help quickly.</li>
                                <li>Happy with the plugin? Please rate it <a href="https://wordpress.org/support/plugin/gdpr-compliant-recaptcha-for-all-forms/reviews/#new-post">here</a>.</li>
                                </ol>
                                ', 
                                'gdpr-compliant-recaptcha-for-all-forms' 
                            ),
                            [],
                            Option::PREFIX . 'options',
                            $args
        );

        foreach ( $this->options as $key => $option ) {
            
            $args = ['key'  => $key,
                    'type' => $option->getType(),
                    'class' => 'recaptchaOption',
                    ];
            
            //Suffix for the  follows in the diesplay_input - function, as add_settings_field directly echoes
            $html_prefix_left = '<div class="recaptchaOptionLeft">';
            $html_sufix = '</div>';

            add_settings_field( $key, $html_prefix_left.$option->getName().$html_sufix, [ $this, 'display_input' ], Option::PREFIX . 'options', Option::PREFIX . 'header_section', $args );
            register_setting( Option::PREFIX . 'header_section', $key );
        }

        //Registers the stly for the settings-page but don't enqueue it yet
        wp_register_style( 'settingsPageStyle', plugins_url( '/css/style_admin.css', __DIR__ ), [], '1.0.0' );
    }

    /** Retrieving the value for each option on the settings page for the plugin
     *
     */
    private function get_option_value( $id )
    {
        return isset($this->options[$id]) ? $this->options[$id]->getValue() : '';
    }

    /** Retrieving the hint for each option on the settings page for the plugin
     *
     */
    private function get_option_hint( $id )
    {
        $hint = $this->options[ $id ]->getHint();
        return isset( $hint ) ? $hint : '';
    }

    /** Insert the input fields on the admins page of the plugin
     *
     */
    public function display_input( $atts )
    {
        $key = $atts['key'];
        $type = $atts['type'];
        $val = $this->get_option_value( $key );
        $hint = $this->get_option_hint( $key );

        $allowed_html = array(
            'br' => array(),
            'ol' => array(),
            'li' => array(),
            'strong' => array(),
            'a' => array(
                'href' => array(),
                'title' => array()
            ),
        );

        if ( $type === Option::INT ) {
            ?>
            <div class="recaptchaOptionright">
                <input type="number" name="<?php esc_attr_e( $key ); ?>" class="regular-text" id="<?php esc_attr_e( $key ); ?>" value="<?php esc_attr_e( $val ); ?>" />
                <a class="hilfe_link" onClick="document.querySelector('#dialog_<?php esc_attr_e( $key ); ?>').style.display = 'inline';">help</a>
                <div class="hilfe_dialog" id="dialog_<?php esc_attr_e( $key ); ?>">
                    <a role="button" onClick="document.querySelector('#dialog_<?php esc_attr_e( $key ); ?>').style.display = 'none';" class="schliessen_button">x</a><br>
                    <?php echo( wp_kses( $hint, $allowed_html ) ); ?>
                </div>
            </div>
            <?php
        } else if ( $type === Option::STRING ) {
            ?>
            <div class="recaptchaOptionright">
                <input type="text" name="<?php esc_attr_e( $key ) ?>" class="regular-text" id="<?php esc_attr_e( $key ) ?>" value="<?php esc_attr_e( $val ) ?>" />
                <a class="hilfe_link" onClick="document.querySelector('#dialog_<?php esc_attr_e( $key ); ?>').style.display = 'inline';">help</a>
                <div class="hilfe_dialog" id="dialog_<?php esc_attr_e( $key ); ?>">
                    <a role="button" onClick="document.querySelector('#dialog_<?php esc_attr_e( $key ); ?>').style.display = 'none';" class="schliessen_button">x</a><br>
                    <?php echo( wp_kses( $hint, $allowed_html ) ); ?>
                </div>
            </div>
            <?php
        } else if ( $type === Option::TEXT ) {
            ?>
            <div class="recaptchaOptionright">
                <textarea name="<?php esc_attr_e( $key ); ?>" class="regular-text" id="<?php esc_attr_e( $key ); ?>" ><?php esc_html_e( $val ); ?></textarea>
                <a class="hilfe_link" onClick="document.querySelector('#dialog_<?php esc_attr_e( $key ); ?>').style.display = 'inline';">help</a>
                <div class="hilfe_dialog" id="dialog_<?php esc_attr_e( $key ); ?>">
                    <a role="button" onClick="document.querySelector('#dialog_<?php esc_attr_e( $key ); ?>').style.display = 'none';" class="schliessen_button">x</a><br>
                    <?php echo( wp_kses( $hint, $allowed_html ) ); ?>
                </div>
            </div>
            <?php
        } else if ( $type === Option::BOOL ){
            $checked = "";
            if ( $val ) {
                $val = "checked ";
            }
            ?>
            <div class="recaptchaOptionright">
                <input type="checkbox" name="<?php esc_attr_e( $key ); ?>" id="<?php esc_attr_e( $key ); ?>" <?php esc_attr_e( $val ); ?>/>
                <a class="hilfe_link" onClick="document.querySelector('#dialog_<?php esc_attr_e( $key ); ?>').style.display = 'inline';">help</a>
                <div class="hilfe_dialog" id="dialog_<?php esc_attr_e( $key ); ?>">
                    <a role="button" onClick="document.querySelector('#dialog_<?php esc_attr_e( $key ); ?>').style.display = 'none';" class="schliessen_button">x</a><br>
                    <?php echo( wp_kses( $hint, $allowed_html ) ); ?>
                </div>
            </div>
            <?php
        }
    }

    /** Updating the values for the options
     * 
     */
    public function update_settings()
    {
        $postAction = strval( filter_input( INPUT_POST, self::RCM_ACTION, FILTER_SANITIZE_SPECIAL_CHARS ) );
        // If update and current user is allowed to manage options
        if ( $postAction === self::UPDATE && current_user_can( 'manage_options' ) ) {
            $hash = null;

            foreach ( $this->options as $key => $option ) {
                $postValue = filter_input( INPUT_POST, $key, $this->get_option_filter( $option->getType() ) );
                if ( $postValue ) {
                update_option( $key, $postValue );
                    
                if ( substr( $key, -strlen( '_key' ) ) === '_key' ) {
                    $hash .= $postValue;
                }
                } else {
                    delete_option( $key );
                }
            }
            // Add success message
            add_settings_error(
                Option::PREFIX . 'options',
                'my-plugin-success',
                __('Success! Your settings have been saved.', 'gdpr-compliant-recaptcha-for-all-forms'),
                'updated'
            );
        }
    }

    /** Filter special chars if not int
     * 
     */
    private function get_option_filter( $type )
    {
        $filter="";
        if ( $type === Option::INT ){
            $filter = FILTER_SANITIZE_NUMBER_INT;
        }else if ( $type === Option::BOOL ){
            $filter = FILTER_VALIDATE_BOOLEAN;
        }else{
            $filter = FILTER_SANITIZE_FULL_SPECIAL_CHARS;
        }
        return $filter;
    }

    /**
     * Drawing the options page for the plugin
     */
    public function options_page()
    {
        ?>
        <div class="recaptchaWrap">
            <h1><?php esc_html_e($this->plugin_name.' - '.__( 'Settings', 'gdpr-compliant-recaptcha-for-all-forms' ) ) ?>
            </h1>
            <table>
                <tr>
                    <td>
                        <form method="post" action="<?php esc_attr_e( Option::PAGE_QUERY ); ?>">
                            <?php
                            settings_fields( Option::PREFIX . 'header_section' );
                            do_settings_sections( Option::PREFIX . 'options' );
                            ?>
                            <input type="hidden" name="<?php esc_html_e(self::RCM_ACTION); ?>" value="<?php esc_attr_e(self::UPDATE); ?>">
                            <?php
                            submit_button();
                            ?>
                        </form>
                    </td>
                    <td class="hilfe_dialog">
                        test
                    </td>
                </tr>
            </table>
        </div>
        <?php
    }

}
?>