<?php 

namespace VENDOR\RECAPTCHA_GDPR_COMPLIANT;

defined( 'ABSPATH' ) or die( 'Are you ok?' );

/**
 * Class Option: Each instance of that class is intended to hold an option for the plugin
 * 
 */
class Option
{
    /** @var string */
    const PREFIX = 'gdpr_pow_';

    /** @var int */
    const INT = 1;

    /** @var int */
    const STRING = 2;

    /** @var int */
    const BOOL = 3;

    /** @var int */
    const TEXT = 4;

    /** @var string */
    const PAGE_QUERY = '?page=' . self::PREFIX . 'options';

    /** @var string */
    const PAGE_QUERY_MESSAGES = '?page=' . self::PREFIX . 'messages';

    /** @var string */
    const PAGE_QUERY_SPAM = '?page=' . self::PREFIX . 'spam';

    /** @var boolean */
    const POW_CF7 = self::PREFIX . 'pow_cf7';

    /** @var boolean */
    const POW_VERSION = self::PREFIX . 'pow_version';

    /** @var boolean */
    const POW_OPTIONS = self::PREFIX . 'pow_options';

    /** @var boolean */
    const POW_INSTALLED = self::PREFIX . 'pow_installed';

    /** @var string */
    const POW_KEY = self::PREFIX . 'pow_key';

    /** @var string */
    const POW_SALT = self::PREFIX . 'pow_salt';

    /** @var string */
    const POW_STAMP_LOG = self::PREFIX . 'pow_stamp_log';

    /** @var string */
    const POW_DIFFICULTY = self::PREFIX . 'pow_difficulty';

    /** @var string */
    const POW_TIME_WINDOW = self::PREFIX . 'pow_time_window';

    /** @var bool */
    const POW_BLOCK_LOGIN = self::PREFIX . 'pow_block_login';

    /** @var bool */
    const POW_BLOCK = self::PREFIX . 'pow_block';

    /** @var bool */
    const POW_SAVE_SPAM = self::PREFIX . 'pow_save_spam';

    /** @var bool */
    const POW_SAVE_CLEAN = self::PREFIX . 'pow_save_clean';

    /** @var bool */
    const POW_FLAG_SPAM = self::PREFIX . 'pow_flag_spam';

    /** @var bool */
    const POW_FLAG_SAVE = self::PREFIX . 'pow_flag_save';

    /** @var string */
    const POW_FLAG_SUFFIXES = self::PREFIX . 'pow_flag_suffixes';

    /** @var string */
    const POW_FLAG_TAGS = self::PREFIX . 'pow_flag_tags';

    /** @var bool */
    const POW_SIMULATE_SPAM = self::PREFIX . 'pow_simulate_spam';

    /** @var string */
    const POW_MESSAGE_HEADS = self::PREFIX . 'pow_message_heads';

    /** @var string */
    const POW_MENU_POSITION = self::PREFIX . 'pow_menu_position';

    /** @var string */
    const HASH = self::PREFIX . 'hash';

    /** @var string */
    private $name;

    /** @var int */
    private $type;

    /** @var int */
    private $default;

    /** @var int */
    private $hint;

    /** @var string|int */
    private $value = '';

    /**
     * @param string $name
     * @param int $type
     */
    public function __construct(string $name, int $type, string $default, string $hint)
    {
        $this->name = "<h2><b>".$name."</b></h2>";
        $this->type = $type;
        $this->default = $default;
        $this->value = $default;
        $this->hint = $hint;
    }

    /**
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @return int
     */
    public function getType(): int
    {
        return $this->type;
    }

    /**
     * @return string
     */
    public function getDefault(): string
    {
        return $this->default;
    }

    /**
     * @return string
     */
    public function getHint(): string
    {
        return $this->hint;
    }

    /**
     * @return int|string
     */
    public function getValue()
    {
        return $this->value;
    }

    /**
     * @param $value
     * @return void
     */
    public function setValue($value)
    {
        $this->value = $value;
    }
}
