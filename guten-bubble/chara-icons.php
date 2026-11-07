<?php

defined( 'ABSPATH' ) || exit;

/**
 * Character icon images imported into the icon image folder (set on the settings page), and their labels and order.
 *
 * The labels, order and visibility are stored as a list in the option, in display order:
 *     [ ['file' => 'nia.png', 'label' => 'Nia', 'preset' => true], ['file' => 'tmp.png', 'label' => '', 'preset' => false], ... ]
 * An empty label means that the file name is displayed instead.
 * 'preset' tells whether the image is shown in "Character icon (preset)" of the block. An entry without it
 * (saved by ver. 1.0.1 or earlier) is shown.
 */
class GutenBubbleCharaIcons {

    /** Option name in the wp_options table. */
    const OPTION_NAME = 'guten_bubble_chara_icons';

    /** Option group used by settings_fields(). */
    const OPTION_GROUP = 'guten_bubble_chara_icons';

    /** Extensions of files treated as icon images. */
    const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'jpe', 'gif', 'png', 'bmp', 'tif', 'tiff', 'ico'];

    public function __construct() {
        add_action( 'admin_init', [$this, 'register'] );
    }

    /**
     * Sub folder of the icon image folder in the base folder (and of its URL in the base URL).
     * Always appended, so that the character icons are not mixed with other files in the base folder
     * (the files in the icon image folder can be deleted on the settings page).
     */
    const SUB_DIR = 'guten-bubble/img';

    /**
     * Base URL of ver. 1.0.x and earlier (relative to the site root).
     * Used when the URL has never been saved since an update from those versions.
     */
    const LEGACY_BASE_URL = '/wp-content/uploads';

    /**
     * URL of the icon image folder of ver. 1.0.x and earlier (LEGACY_BASE_URL + SUB_DIR).
     * Must match DEFAULT_ICON_BASE_URL in src/block/render.tsx (without the trailing slash).
     */
    const LEGACY_URL = '/wp-content/uploads/guten-bubble/img';

    /** @var string[] File names being removed by remove_entries(). */
    private static $removed_files = [];

    /** @var string[] Cache of get_markup_base_url(), per site (switch_to_blog() on a multisite network). */
    private static $markup_base_url = [];

    /** Returns the base folder used when the setting is empty: the uploads folder (without a trailing slash). */
    public static function get_default_base_dir() {
        return untrailingslashit( wp_normalize_path( wp_upload_dir( null, false )['basedir'] ) );
    }

    /** Returns the base URL used when the setting is empty: the URL of the uploads folder (without a trailing slash). */
    public static function get_default_base_url() {
        return untrailingslashit( wp_upload_dir( null, false )['baseurl'] );
    }

    /** Returns the icon image folder in the uploads folder, which ver. 1.0.x and earlier used (without a trailing slash). */
    public static function get_default_dir() {
        return self::get_dir_for_base( '' );
    }

    /**
     * Returns the absolute path of the icon image folder for a base folder (without a trailing slash).
     *
     * @param string $base Base folder as set on the settings page; empty for the uploads folder.
     */
    public static function get_dir_for_base( $base ) {
        $base_dir = $base === '' ? self::get_default_base_dir() : self::resolve_dir( $base );
        return $base_dir.'/'.self::SUB_DIR;
    }

    /**
     * Returns the URL of the icon image folder for a base URL (without a trailing slash).
     *
     * @param string $base Base URL as set on the settings page; empty for the URL of the uploads folder.
     */
    public static function get_url_for_base( $base ) {
        $base_url = $base === '' ? self::get_default_base_url() : $base;
        return untrailingslashit( $base_url ).'/'.self::SUB_DIR;
    }

    /** Returns the absolute path of the icon image folder (without a trailing slash). */
    public static function get_dir() {
        return self::get_dir_for_base( GutenBubbleSettings::get_chara_icon_base_dir() );
    }

    /**
     * Returns the URL of the icon image folder (without a trailing slash).
     * It is either a full URL or a path relative to the site root, depending on the base URL set on the settings page.
     */
    public static function get_url() {
        return self::get_url_for_base( GutenBubbleSettings::get_chara_icon_base_url() );
    }

    /**
     * Returns the base URL of the icon images in the block markup (with a trailing slash).
     *
     * The scheme and host are removed if they are the same as the site's, so that moving the site
     * to another domain or to HTTPS does not change the saved markup (and the result of the block validation).
     */
    public static function get_markup_base_url() {
        $site_id = get_current_blog_id();
        if( !isset( self::$markup_base_url[$site_id] ) ) {
            self::$markup_base_url[$site_id] = trailingslashit( self::to_site_relative_url( self::get_url() ) );
        }
        return self::$markup_base_url[$site_id];
    }

    /** Clears the cache of the resolved URL. Invoked when the settings are updated. */
    public static function clear_cache() {
        self::$markup_base_url = [];
    }

    /**
     * Returns the path of a URL if it is on the same host (and port) as the site, otherwise the URL itself.
     * A URL relative to the site root is returned as is.
     */
    public static function to_site_relative_url( $url ) {
        $parts = wp_parse_url( $url );
        if( !is_array( $parts ) || !isset( $parts['host'] ) ) {
            return $url;
        }
        $home = wp_parse_url( home_url() );
        $same_host = is_array( $home ) && isset( $home['host'] )
            && strtolower( $parts['host'] ) === strtolower( $home['host'] )
            && ( isset( $parts['port'] ) ? $parts['port'] : null ) === ( isset( $home['port'] ) ? $home['port'] : null );
        if( !$same_host ) {
            return $url;
        }
        return isset( $parts['path'] ) && $parts['path'] !== '' ? $parts['path'] : '/';
    }

    /**
     * Resolves a folder set on the settings page to an absolute path (without a trailing slash).
     * A relative path is relative to the WordPress installation folder (ABSPATH), like the "upload_path" option.
     */
    public static function resolve_dir( $dir ) {
        $dir = wp_normalize_path( $dir );
        if( !self::is_absolute_path( $dir ) ) {
            $dir = wp_normalize_path( ABSPATH ).ltrim( $dir, '/' );
        }
        return untrailingslashit( $dir );
    }

    /**
     * Returns true if a normalized path is absolute.
     * path_is_absolute() does not accept a Windows drive letter followed by '/', which wp_normalize_path() gives (e.g. 'C:/xampp').
     */
    public static function is_absolute_path( $path ) {
        return preg_match( '#^[a-zA-Z]:/#', $path ) === 1 || path_is_absolute( $path );
    }

    /**
     * Returns true if the absolute path is in ABSPATH or WP_CONTENT_DIR (which can be outside ABSPATH),
     * including those folders themselves. The real path (symbolic links resolved) is checked as well;
     * for a path that does not exist yet, that of its nearest existing parent folder is used, so that the
     * check can be done before creating the folder.
     */
    public static function is_allowed_dir( $dir ) {
        $paths = self::get_check_paths( $dir );
        if( $paths === null ) {
            return false;
        }
        $bases = self::get_check_bases( [ABSPATH, WP_CONTENT_DIR] );
        foreach( $paths as $path ) {
            if( !self::is_in_any( $path, $bases ) ) {
                return false;
            }
        }
        return true;
    }

    /**
     * Returns true if the absolute path is in the folders of plugins or themes (or is one of them).
     * The files there belong to them: the bundled files could be deleted on the settings page, and the imported
     * images would be deleted by an update of a plugin or theme.
     */
    public static function is_forbidden_dir( $dir ) {
        $paths = self::get_check_paths( $dir );
        if( $paths === null ) {
            return true;
        }
        $folders = [WP_PLUGIN_DIR, WPMU_PLUGIN_DIR, get_theme_root()];
        if( !empty( $GLOBALS['wp_theme_directories'] ) && is_array( $GLOBALS['wp_theme_directories'] ) ) {
            $folders = array_merge( $folders, $GLOBALS['wp_theme_directories'] );
        }
        $bases = self::get_check_bases( $folders );
        foreach( $paths as $path ) {
            if( self::is_in_any( $path, $bases ) ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Returns the paths to check for a folder: the path itself and its real path (that of the nearest existing
     * parent folder + the rest, for a path that does not exist yet), or null if it cannot be resolved.
     *
     * @return string[]|null Normalized paths without a trailing slash.
     */
    private static function get_check_paths( $dir ) {
        $dir = untrailingslashit( wp_normalize_path( $dir ) );
        $existing = $dir;
        $rest = '';
        while( !file_exists( $existing ) ) {
            $parent = dirname( $existing );
            if( $parent === $existing || $parent === '.' ) {
                return null;
            }
            $rest = '/'.basename( $existing ).$rest;
            $existing = $parent;
        }
        $real = realpath( $existing );
        if( $real === false ) {
            return null;
        }
        return [$dir, untrailingslashit( wp_normalize_path( $real ) ).$rest];
    }

    /**
     * Returns the folders and their real paths, normalized with a trailing slash.
     *
     * @param string[] $folders
     * @return string[]
     */
    private static function get_check_bases( array $folders ) {
        $bases = [];
        foreach( $folders as $folder ) {
            if( !is_string( $folder ) || $folder === '' ) {
                continue;
            }
            $bases[] = trailingslashit( wp_normalize_path( $folder ) );
            $real = realpath( $folder );
            if( $real !== false ) {
                $bases[] = trailingslashit( wp_normalize_path( $real ) );
            }
        }
        return array_unique( $bases );
    }

    /** Returns true if the path is one of the base folders or in one of them. */
    private static function is_in_any( $path, array $bases ) {
        $path = trailingslashit( $path );
        foreach( $bases as $base ) {
            if( strpos( $path, $base ) === 0 ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Copies the bundled default icons into the 'default' folder of the icon image folder, if they are missing.
     *
     * @param string|null $dir Icon image folder. The current one if null.
     * @return bool False if the folder could not be created or a file could not be copied.
     */
    public static function copy_default_icons( $dir = null ) {
        $dir = ( $dir === null ? self::get_dir() : $dir ).'/default';
        if( !wp_mkdir_p( $dir ) ) {
            return false;
        }
        $plugin_dir = plugin_dir_path( __FILE__ ).'img';
        $result = true;
        foreach( GutenBubbleOptionsPage::$default_images as $default_img ) {
            if( !file_exists( $dir.'/'.$default_img ) && !copy( $plugin_dir.'/'.$default_img, $dir.'/'.$default_img ) ) {
                $result = false;
            }
        }
        return $result;
    }

    /** Returns true if the file name has an extension of an icon image. */
    public static function is_image_file_name( $file ) {
        return in_array( strtolower( pathinfo( $file, PATHINFO_EXTENSION ) ), self::IMAGE_EXTENSIONS, true );
    }

    /**
     * Returns the file names of the imported icon images, sorted by name.
     * Only files directly in the icon image folder are included (not the default icons in 'default/').
     *
     * @return string[]
     */
    public static function get_imported_files() {
        $dir = self::get_dir();
        $names = is_dir( $dir ) ? scandir( $dir ) : false;
        if( $names === false ) {
            return [];
        }
        $files = [];
        foreach( $names as $name ) {
            if( self::is_image_file_name( $name ) && is_file( $dir.'/'.$name ) ) {
                $files[] = $name;
            }
        }
        return $files;
    }

    /**
     * Returns the imported icon images with their labels, in display order.
     * Images without an entry in the option (e.g. uploaded via FTP) are appended in file name order.
     *
     * @return array[] List of ['file' => string, 'label' => string].
     */
    public static function get_entries() {
        $files = self::get_imported_files();
        $entries = self::normalize_entries( get_option( self::OPTION_NAME, [] ), $files );
        $listed = array_flip( array_column( $entries, 'file' ) );
        foreach( $files as $file ) {
            if( !isset( $listed[$file] ) ) {
                $entries[] = ['file' => $file, 'label' => '', 'preset' => true];
            }
        }
        return $entries;
    }

    /**
     * Returns the options of "Character icon (preset)" in the block editor.
     *
     * Icons hidden from the preset list are included with 'preset' => false, so that the editor can
     * display the label of a hidden icon that is still used by a block.
     *
     * @return array[] List of ['value' => file name, 'label' => label or file name, 'preset' => bool].
     */
    public static function get_editor_options() {
        $options = [];
        foreach( self::get_entries() as $entry ) {
            $options[] = [
                'value' => $entry['file'],
                'label' => $entry['label'] !== '' ? $entry['label'] : $entry['file'],
                'preset' => $entry['preset'],
            ];
        }
        return $options;
    }

    /**
     * Adds or updates the entry of an imported icon image. Invoked after the file is copied.
     * A file that was already there (overwritten) keeps its position, and keeps its label if the given label is empty.
     * A new file is appended to the end, and shown in the preset list only if $preset is true.
     * An existing entry keeps its position and 'preset'.
     *
     * @param string $file     File name.
     * @param string $label    Label.
     * @param bool   $existed  True if the file already existed before the import.
     * @param bool   $preset   Whether a new file is shown in "Character icon (preset)".
     */
    public static function upsert_entry( $file, $label, $existed, $preset = true ) {
        $label = sanitize_text_field( $label );
        $entries = self::get_entries();
        if( $existed ) {
            foreach( $entries as &$entry ) {
                if( $entry['file'] === $file && $label !== '' ) {
                    $entry['label'] = $label;
                }
            }
            unset( $entry );
        }
        else {
            // get_entries() places files without an entry in file name order; move the new one to the end.
            $entries = array_values( array_filter( $entries, function( $entry ) use ( $file ) {
                return $entry['file'] !== $file;
            } ) );
            $entries[] = ['file' => $file, 'label' => $label, 'preset' => (bool)$preset];
        }
        self::save_entries( $entries );
    }

    /** Removes the entry of an imported icon image. */
    public static function remove_entry( $file ) {
        self::remove_entries( [$file] );
    }

    /**
     * Removes the entries of imported icon images with a single update of the option.
     *
     * @param string[] $files File names.
     */
    public static function remove_entries( array $files ) {
        $entries = array_filter( self::get_entries(), function( $entry ) use ( $files ) {
            return !in_array( $entry['file'], $files, true );
        } );
        // The files are already deleted; do not keep their entries as the ones of missing files.
        self::$removed_files = $files;
        self::save_entries( array_values( $entries ) );
        self::$removed_files = [];
    }

    /**
     * Creates the option without autoloading if it does not exist,
     * because it is used only in the block editor and on the settings page.
     */
    public static function ensure_option() {
        add_option( self::OPTION_NAME, [], '', false );
    }

    private static function save_entries( $entries ) {
        self::ensure_option();
        // Also merged in sanitize(), which is registered only on 'admin_init'.
        update_option( self::OPTION_NAME, self::merge_missing_entries( $entries ), false );
    }

    /**
     * Returns the stored entries of the image files that do not exist in the icon image folder now
     * (e.g. not moved yet after the base folder is changed).
     *
     * @return array[]
     */
    public static function get_missing_entries() {
        $files = self::get_imported_files();
        $exists = array_flip( $files );
        return array_values( array_filter( self::normalize_entries( get_option( self::OPTION_NAME, [] ), $files, true ), function( $entry ) use ( $exists ) {
            return !isset( $exists[$entry['file']] );
        } ) );
    }

    /**
     * Keeps the stored entries of the files that do not exist in the icon image folder now, in their positions.
     *
     * After the base folder is changed, the images in the previous folder are not moved automatically. Without this,
     * saving the list (or importing or deleting an icon) before moving them would lose their labels, order and
     * preset display. The entries are kept (not displayed) until the files are put into the folder again.
     *
     * @param array[] $entries Normalized entries of the existing files, in the new order.
     * @return array[]
     */
    private static function merge_missing_entries( array $entries ) {
        $files = self::get_imported_files();
        $exists = array_flip( $files );
        $removed = array_flip( self::$removed_files );
        $stored = self::normalize_entries( get_option( self::OPTION_NAME, [] ), $files, true );
        $result = [];
        $index = 0;
        foreach( $stored as $entry ) {
            if( isset( $exists[$entry['file']] ) ) {
                // A slot of an existing file: filled with the existing files in the new order.
                if( $index < count( $entries ) ) {
                    $result[] = $entries[$index++];
                }
            }
            elseif( !isset( $removed[$entry['file']] ) ) {
                $result[] = $entry;
            }
        }
        for( ; $index < count( $entries ); $index++ ) {
            $result[] = $entries[$index];
        }
        return $result;
    }

    /**
     * Normalizes a list of entries: drops entries of files that do not exist (unless $keep_missing) and duplicates,
     * and sanitizes the labels.
     *
     * @param mixed    $entries      Stored or submitted list of entries.
     * @param string[] $files        File names of the imported icon images.
     * @param bool     $keep_missing Keeps the entries of image file names that do not exist in $files.
     * @return array[]
     */
    private static function normalize_entries( $entries, $files, $keep_missing = false ) {
        if( !is_array( $entries ) ) {
            return [];
        }
        $exists = array_flip( $files );
        $normalized = [];
        $seen = [];
        foreach( $entries as $entry ) {
            if( !is_array( $entry ) || !isset( $entry['file'] ) || !is_string( $entry['file'] ) ) {
                continue;
            }
            $file = $entry['file'];
            if( isset( $seen[$file] ) ) {
                continue;
            }
            if( !isset( $exists[$file] ) && ( !$keep_missing || $file !== basename( $file ) || !self::is_image_file_name( $file ) ) ) {
                continue;
            }
            $seen[$file] = true;
            $label = isset( $entry['label'] ) && is_string( $entry['label'] ) ? sanitize_text_field( $entry['label'] ) : '';
            $preset = !isset( $entry['preset'] ) || (bool)$entry['preset'];
            $normalized[] = ['file' => $file, 'label' => $label, 'preset' => $preset];
        }
        return $normalized;
    }

    /** Registers the setting. Invoked on 'admin_init'. */
    public function register() {
        register_setting( self::OPTION_GROUP, self::OPTION_NAME, [
            'type' => 'array',
            'default' => [],
            'sanitize_callback' => [$this, 'sanitize'],
        ] );
    }

    /**
     * Sanitizes the option. Invoked on every update of the option.
     *
     * @param mixed $input Either a list of entries (when saved by this class),
     *                     or ['file' => string[], 'label' => string[], 'preset' => string[]] (when submitted from the settings page;
     *                     'preset' is the list of the checked file names, since unchecked boxes are not submitted).
     * @return array[] List of entries.
     */
    public function sanitize( $input ) {
        if( is_array( $input ) && isset( $input['file'] ) && is_array( $input['file'] ) ) {
            $labels = isset( $input['label'] ) && is_array( $input['label'] ) ? array_values( $input['label'] ) : [];
            $checked = isset( $input['preset'] ) && is_array( $input['preset'] ) ? $input['preset'] : [];
            $entries = [];
            foreach( array_values( $input['file'] ) as $index => $file ) {
                $entries[] = [
                    'file' => $file,
                    'label' => isset( $labels[$index] ) ? $labels[$index] : '',
                    'preset' => in_array( $file, $checked, true ),
                ];
            }
            $input = $entries;
        }
        return self::merge_missing_entries( self::normalize_entries( $input, self::get_imported_files() ) );
    }
}
