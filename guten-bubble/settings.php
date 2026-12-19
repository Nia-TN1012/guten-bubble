<?php

defined( 'ABSPATH' ) || exit;

/**
 * Plugin options stored with the Settings API.
 */
class GutenBubbleSettings {

    /** Option group used by settings_fields(). */
    const OPTION_GROUP = 'guten_bubble_settings';

    /** Option name in the wp_options table. */
    const OPTION_NAME = 'guten_bubble_options';

    /** Slug of the settings page, used by do_settings_sections(). */
    const PAGE_SLUG = 'guten-bubble-options';

    /** Default values of the options. */
    const DEFAULTS = [
        // Loads the scripts and styles in the legacy folder instead of the ones built by Vite.
        'use_legacy_block' => false,
        // Base folder of the character icon images: a path relative to ABSPATH or an absolute path.
        // The images are stored in its 'guten-bubble/img' folder. Empty means the uploads folder.
        'chara_icon_base_dir' => '',
        // 'chara_icon_base_url' (base URL of the folder) is not here on purpose: a missing key means the option
        // has not been saved since an update from ver. 1.0.x or earlier (see get_chara_icon_base_url()).
    ];

    /** @var string[] Codes of the notices already added, since the option may be sanitized twice in one request. */
    private $added_notices = [];

    public function __construct() {
        add_action( 'admin_init', [$this, 'register'] );
        add_action( 'add_option_'.self::OPTION_NAME, ['GutenBubbleCharaIcons', 'clear_cache'] );
        add_action( 'update_option_'.self::OPTION_NAME, ['GutenBubbleCharaIcons', 'clear_cache'] );
    }

    /** Returns true if the legacy block is enabled. */
    public static function use_legacy_block() {
        return (bool)self::get_options()['use_legacy_block'];
    }

    /** Returns the base folder of the character icon images as set (empty for the uploads folder). */
    public static function get_chara_icon_base_dir() {
        $dir = self::get_options()['chara_icon_base_dir'];
        return is_string( $dir ) ? $dir : '';
    }

    /**
     * Returns the base URL of the character icon folder as set (empty for the URL of the uploads folder).
     * If it has never been saved since an update from ver. 1.0.x or earlier, the base URL of those versions is returned,
     * so that the icons and the saved markup do not change.
     */
    public static function get_chara_icon_base_url() {
        $options = get_option( self::OPTION_NAME, [] );
        if( !is_array( $options ) || !array_key_exists( 'chara_icon_base_url', $options ) || !is_string( $options['chara_icon_base_url'] ) ) {
            return GutenBubbleCharaIcons::LEGACY_BASE_URL;
        }
        return $options['chara_icon_base_url'];
    }

    /**
     * Saves the values of a new installation or an update from ver. 1.0.x or earlier, if the URL has never been saved.
     * Invoked on the activation of the plugin; an update of the plugin does not activate it.
     */
    public static function initialize_options() {
        $options = get_option( self::OPTION_NAME, [] );
        $options = is_array( $options ) ? $options : [];
        if( array_key_exists( 'chara_icon_base_url', $options ) ) {
            return;
        }
        // The previous versions copied the default icons into this folder on activation.
        $updated = is_dir( GutenBubbleCharaIcons::get_default_dir() );
        $options = array_merge( self::DEFAULTS, $options, [
            'chara_icon_base_url' => $updated ? GutenBubbleCharaIcons::LEGACY_BASE_URL : '',
        ] );
        update_option( self::OPTION_NAME, $options );
    }

    /**
     * Returns true if the current user can change the base folder and base URL of the character icons.
     * On a multisite network, only super admins can: a site administrator could otherwise set a folder of another site
     * (e.g. 'wp-content/uploads/sites/2') and delete its files on the settings page.
     */
    public static function can_change_chara_icon_folder() {
        return !is_multisite() || is_super_admin();
    }

    /** Returns the options merged with the default values. */
    public static function get_options() {
        $options = get_option( self::OPTION_NAME, [] );
        return array_merge( self::DEFAULTS, is_array( $options ) ? $options : [] );
    }

    /** Registers the setting, section and fields. Invoked on 'admin_init'. */
    public function register() {
        register_setting( self::OPTION_GROUP, self::OPTION_NAME, [
            'type' => 'object',
            'default' => self::DEFAULTS,
            'sanitize_callback' => [$this, 'sanitize'],
        ] );

        add_settings_section(
            'guten_bubble_block',
            esc_html__( "Block settings", "guten-bubble-admin" ),
            '__return_false',
            self::PAGE_SLUG
        );

        add_settings_field(
            'use_legacy_block',
            esc_html__( "Use legacy block", "guten-bubble-admin" ),
            [$this, 'render_use_legacy_block_field'],
            self::PAGE_SLUG,
            'guten_bubble_block',
            ['label_for' => 'guten-bubble-use-legacy-block']
        );

        add_settings_section(
            'guten_bubble_chara_icon_folder',
            esc_html__( "Character icon folder", "guten-bubble-admin" ),
            [$this, 'render_chara_icon_folder_section'],
            self::PAGE_SLUG
        );

        add_settings_field(
            'chara_icon_base_dir',
            esc_html__( "Base folder", "guten-bubble-admin" ),
            [$this, 'render_chara_icon_base_dir_field'],
            self::PAGE_SLUG,
            'guten_bubble_chara_icon_folder',
            ['label_for' => 'guten-bubble-chara-icon-base-dir']
        );

        add_settings_field(
            'chara_icon_base_url',
            esc_html__( "Base URL", "guten-bubble-admin" ),
            [$this, 'render_chara_icon_base_url_field'],
            self::PAGE_SLUG,
            'guten_bubble_chara_icon_folder',
            ['label_for' => 'guten-bubble-chara-icon-base-url']
        );
    }

    /**
     * Sanitizes the submitted options.
     *
     * @param mixed $input Submitted value.
     * @return array Sanitized options.
     */
    public function sanitize( $input ) {
        $input = is_array( $input ) ? $input : [];
        $old = get_option( self::OPTION_NAME, [] );
        $old = is_array( $old ) ? $old : [];
        $output = [
            'use_legacy_block' => !empty( $input['use_legacy_block'] ),
        ];

        // The base folder and base URL are kept as they are if the user cannot change them.
        if( !self::can_change_chara_icon_folder() ) {
            unset( $input['chara_icon_base_dir'], $input['chara_icon_base_url'] );
        }

        // Base folder
        $old_base_dir = self::get_chara_icon_base_dir();
        $base_dir_valid = true;
        $base_dir = array_key_exists( 'chara_icon_base_dir', $input ) ? $this->sanitize_base_dir( $input['chara_icon_base_dir'], $old_base_dir, $base_dir_valid ) : $old_base_dir;
        $output['chara_icon_base_dir'] = $base_dir;
        $old_abs_dir = GutenBubbleCharaIcons::get_dir_for_base( $old_base_dir );
        $abs_dir = GutenBubbleCharaIcons::get_dir_for_base( $base_dir );
        if( $abs_dir !== $old_abs_dir ) {
            if( !GutenBubbleCharaIcons::copy_default_icons( $abs_dir ) ) {
                $this->add_notice( 'chara_icon_dir_default', sprintf(
                    __( "Failed to copy the default character icons into '%s'.", "guten-bubble-admin" ),
                    $abs_dir.'/default'
                ), 'warning' );
            }
            $this->add_notice( 'chara_icon_dir_changed', __( "The folder of character icons is changed. The images in the previous folder are not moved automatically; move them if necessary.", "guten-bubble-admin" ), 'info' );
        }

        // Base URL
        // If the base folder is invalid (and kept), the base URL is kept as well: the front end displays the icons with the
        // URL, so changing only the URL would break all the icons.
        if( !$base_dir_valid ) {
            unset( $input['chara_icon_base_url'] );
        }
        if( array_key_exists( 'chara_icon_base_url', $input ) ) {
            $old_base_url = self::get_chara_icon_base_url();
            $base_url = $this->sanitize_base_url( $input['chara_icon_base_url'], array_key_exists( 'chara_icon_base_url', $old ) ? $old_base_url : null );
            if( $base_url !== null ) {
                $output['chara_icon_base_url'] = $base_url;
                $old_markup_url = GutenBubbleCharaIcons::to_site_relative_url( GutenBubbleCharaIcons::get_url_for_base( $old_base_url ) );
                $markup_url = GutenBubbleCharaIcons::to_site_relative_url( GutenBubbleCharaIcons::get_url_for_base( $base_url ) );
                if( $markup_url !== $old_markup_url ) {
                    $this->add_notice( 'chara_icon_url_changed', __( "The URL of the character icon folder is changed. The character icons in the existing posts are displayed with the new URL by this plugin. When a block of a post is edited and the post is saved in the editor, its blocks are saved with the new URL.", "guten-bubble-admin" ), 'info' );
                }
            }
        }
        elseif( array_key_exists( 'chara_icon_base_url', $old ) ) {
            $output['chara_icon_base_url'] = $old['chara_icon_base_url'];
        }

        return $output;
    }

    /**
     * Validates the submitted base folder, and creates the icon image folder in it.
     * Returns the previous value with an error notice if it is invalid.
     *
     * @param mixed  $value Submitted value.
     * @param string $old   Previous value.
     * @param bool   $valid Set to false if the value is invalid.
     * @return string Base folder as entered (normalized), or empty for the uploads folder.
     */
    private function sanitize_base_dir( $value, $old, &$valid ) {
        $valid = true;
        $dir = is_string( $value ) ? trim( $value ) : '';
        if( $dir === '' ) {
            return '';
        }
        $dir = wp_normalize_path( $dir );
        $dir = $dir === '/' ? $dir : untrailingslashit( $dir );
        $error = null;
        if( preg_match( '/[\x00-\x1f]/', $dir ) || preg_match( '#(^|/)\.\.(/|$)#', $dir ) ) {
            $error = __( "The base folder of character icons must not contain '..'.", "guten-bubble-admin" );
        }
        else {
            $abs_dir = GutenBubbleCharaIcons::get_dir_for_base( $dir );
            if( !GutenBubbleCharaIcons::is_allowed_dir( GutenBubbleCharaIcons::resolve_dir( $dir ) ) || !GutenBubbleCharaIcons::is_allowed_dir( $abs_dir ) ) {
                $error = __( "The base folder of character icons must be in the WordPress installation folder (ABSPATH) or the wp-content folder (WP_CONTENT_DIR).", "guten-bubble-admin" );
            }
            elseif( GutenBubbleCharaIcons::is_forbidden_dir( GutenBubbleCharaIcons::resolve_dir( $dir ) ) || GutenBubbleCharaIcons::is_forbidden_dir( $abs_dir ) ) {
                $error = __( "The base folder of character icons must not be in the folders of plugins or themes.", "guten-bubble-admin" );
            }
            elseif( !wp_mkdir_p( $abs_dir ) || !wp_is_writable( $abs_dir ) ) {
                $error = sprintf( __( "The folder of character icons '%s' could not be created or is not writable.", "guten-bubble-admin" ), $abs_dir );
            }
            // The real path may differ from the entered path (symbolic links), so check it again after creating the folder.
            elseif( !GutenBubbleCharaIcons::is_allowed_dir( $abs_dir ) ) {
                $error = __( "The base folder of character icons must be in the WordPress installation folder (ABSPATH) or the wp-content folder (WP_CONTENT_DIR).", "guten-bubble-admin" );
            }
        }
        if( $error !== null ) {
            $this->add_notice( 'chara_icon_base_dir_invalid', $error.' '.__( "The previous values of the base folder and base URL are kept.", "guten-bubble-admin" ), 'error' );
            $valid = false;
            return $old;
        }
        return $dir;
    }

    /**
     * Validates the submitted base URL. Returns the previous value with an error notice if it is invalid.
     *
     * @param mixed       $value Submitted value.
     * @param string|null $old   Previous value, or null if it has never been saved.
     * @return string|null Base URL (a full URL or a path relative to the site root), empty for the URL of the uploads folder,
     *                     or null to keep the option without the key.
     */
    private function sanitize_base_url( $value, $old ) {
        $url = is_string( $value ) ? trim( $value ) : '';
        if( $url === '' ) {
            return '';
        }
        // The site root ('/') is a valid base URL (e.g. when the base folder is the WordPress installation folder).
        if( $url === '/' ) {
            return '/';
        }
        $trimmed = untrailingslashit( $url );
        $clean = '';
        if( $trimmed !== '' && preg_match( '#^/(?!/)#', $trimmed ) ) {
            $clean = esc_url_raw( $trimmed );
        }
        elseif( preg_match( '#^https?://[^/]#i', $trimmed ) ) {
            $clean = esc_url_raw( $trimmed, ['http', 'https'] );
        }
        if( $clean === '' ) {
            $this->add_notice( 'chara_icon_base_url_invalid', __( "The base URL of character icons must be a URL starting with 'http://' or 'https://', or a path starting with '/'.", "guten-bubble-admin" ).' '.__( "The previous value is kept.", "guten-bubble-admin" ), 'error' );
            return $old;
        }
        return $clean;
    }

    /** Adds a notice of the settings page once per request. */
    private function add_notice( $code, $message, $type ) {
        if( in_array( $code, $this->added_notices, true ) ) {
            return;
        }
        $this->added_notices[] = $code;
        add_settings_error( self::OPTION_NAME, $code, $message, $type );
    }

    /** Returns a path for display: relative to ABSPATH if it is in that folder, otherwise absolute. */
    private static function to_display_path( $path ) {
        $base = trailingslashit( wp_normalize_path( ABSPATH ) );
        $path = wp_normalize_path( $path );
        return strpos( $path, $base ) === 0 ? substr( $path, strlen( $base ) ) : $path;
    }

    public function render_use_legacy_block_field() {
        ?>
        <input type="checkbox" id="guten-bubble-use-legacy-block"
            name="<?= esc_attr( self::OPTION_NAME ) ?>[use_legacy_block]" value="1"
            <?php checked( self::use_legacy_block() ) ?> />
        <label for="guten-bubble-use-legacy-block"><?php esc_html_e( "Use the legacy version (ver. 0.9.x) of the Guten-bubble block", "guten-bubble-admin" ) ?></label>
        <p class="description"><?php esc_html_e( "Enable this only if you have a problem with the current version.", "guten-bubble-admin" ) ?></p>
        <p class="description"><?= esc_html( sprintf(
            /* translators: %s: URL of the character icon folder of ver. 1.0.x and earlier. */
            __( "As long as the URL of the character icon folder is '%s', blocks created with either version can be edited with the other.", "guten-bubble-admin" ),
            GutenBubbleCharaIcons::LEGACY_URL
        ) ) ?></p>
        <?php
    }

    public function render_chara_icon_folder_section() {
        ?>
        <?php if( !self::can_change_chara_icon_folder() ): ?>
        <p><strong><?php esc_html_e( "On a multisite network, only network administrators (super admins) can change the base folder and base URL.", "guten-bubble-admin" ) ?></strong></p>
        <?php endif ?>
        <p><?= esc_html( sprintf(
            /* translators: %s: name of the sub folder ('guten-bubble/img'). */
            __( "The character icon images are stored in the '%s' folder in the base folder, and displayed with the URL of that folder in the base URL. If they are empty, the uploads folder of WordPress and its URL are used.", "guten-bubble-admin" ),
            GutenBubbleCharaIcons::SUB_DIR
        ) ) ?></p>
        <?php
    }

    public function render_chara_icon_base_dir_field() {
        ?>
        <input type="text" id="guten-bubble-chara-icon-base-dir" class="regular-text code"
            name="<?= esc_attr( self::OPTION_NAME ) ?>[chara_icon_base_dir]"
            value="<?= esc_attr( self::get_chara_icon_base_dir() ) ?>" <?php disabled( !self::can_change_chara_icon_folder() ) ?>
            placeholder="<?= esc_attr( self::to_display_path( GutenBubbleCharaIcons::get_default_base_dir() ) ) ?>" />
        <p class="description"><?php esc_html_e( "A path relative to the WordPress installation folder, or an absolute path. It must be in the WordPress installation folder (ABSPATH) or the wp-content folder (WP_CONTENT_DIR), and not in the folders of plugins or themes.", "guten-bubble-admin" ) ?></p>
        <p class="description"><?php esc_html_e( "Folder of character icons:", "guten-bubble-admin" ) ?> <code><?= esc_html( GutenBubbleCharaIcons::get_dir() ) ?></code></p>
        <p class="description"><?php esc_html_e( "When the folder is changed, the images in the previous folder are not moved automatically. The default character icons are copied into the new folder.", "guten-bubble-admin" ) ?></p>
        <?php
    }

    public function render_chara_icon_base_url_field() {
        $markup_url = GutenBubbleCharaIcons::get_markup_base_url();
        ?>
        <input type="text" id="guten-bubble-chara-icon-base-url" class="regular-text code"
            name="<?= esc_attr( self::OPTION_NAME ) ?>[chara_icon_base_url]"
            value="<?= esc_attr( self::get_chara_icon_base_url() ) ?>" <?php disabled( !self::can_change_chara_icon_folder() ) ?>
            placeholder="<?= esc_attr( GutenBubbleCharaIcons::get_default_base_url() ) ?>" />
        <p class="description"><?php esc_html_e( "A URL starting with 'http://' or 'https://', or a path starting with '/'. Set the URL of the base folder above.", "guten-bubble-admin" ) ?></p>
        <p class="description"><?php esc_html_e( "URL of the character icon folder:", "guten-bubble-admin" ) ?> <code><?= esc_html( GutenBubbleCharaIcons::get_url() ) ?></code></p>
        <p class="description"><?php esc_html_e( "URL saved in the blocks:", "guten-bubble-admin" ) ?> <code><?= esc_html( $markup_url ) ?></code></p>
        <p class="description"><?php esc_html_e( "The character icons in the existing posts are displayed with the URL set here, even if they were saved with another URL. If this plugin is deactivated, they are displayed with the saved URL.", "guten-bubble-admin" ) ?></p>
        <?php if( $markup_url !== trailingslashit( GutenBubbleCharaIcons::LEGACY_URL ) ): ?>
        <p class="description"><?= esc_html( sprintf(
            /* translators: %s: URL of the character icon folder of ver. 1.0.x and earlier. */
            __( "Blocks saved with a URL other than '%s' cannot be edited with the legacy block or ver. 1.0.x.", "guten-bubble-admin" ),
            GutenBubbleCharaIcons::LEGACY_URL
        ) ) ?></p>
        <?php endif ?>
        <?php
    }
}
