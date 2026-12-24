<?php
/**
 * Knows every block.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Blocks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads each folder in includes/Blocks that has an email-block.json and a Block.php.
 * Adding a block is adding a folder; nothing else needs editing on the PHP side.
 */
class Registry {

	/**
	 * The one instance.
	 *
	 * @var Registry|null
	 */
	private static $instance = null;

	/**
	 * Blocks by name.
	 *
	 * @var Base_Block[]
	 */
	private $blocks = array();

	/**
	 * Returns the registry, loading the bundled blocks the first time.
	 *
	 * @return Registry
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->load_folder( __DIR__, __NAMESPACE__ );

			/**
			 * Fires once the bundled blocks are loaded, so add-ons can add their own.
			 *
			 * @param Registry $registry The block registry.
			 */
			do_action( 'smarto_email_register_blocks', self::$instance );
		}
		return self::$instance;
	}

	/**
	 * Loads every block folder inside a directory.
	 *
	 * @param string $directory      Folder that holds the block folders.
	 * @param string $base_namespace Namespace the block classes live under.
	 */
	public function load_folder( $directory, $base_namespace ) {
		$files = glob( trailingslashit( $directory ) . '*/email-block.json' );
		if ( ! $files ) {
			return;
		}
		foreach ( $files as $file ) {
			$folder = dirname( $file );
			$meta   = wp_json_file_decode( $file, array( 'associative' => true ) );
			if ( ! is_array( $meta ) || empty( $meta['name'] ) || ! is_readable( $folder . '/Block.php' ) ) {
				continue;
			}
			require_once $folder . '/Block.php';

			$class = $base_namespace . '\\' . str_replace( ' ', '_', ucwords( str_replace( '-', ' ', basename( $folder ) ) ) ) . '\\Block';
			if ( class_exists( $class ) && is_subclass_of( $class, Base_Block::class ) ) {
				$this->register( new $class( $meta ) );
			}
		}
	}

	/**
	 * Adds a block.
	 *
	 * @param Base_Block $block Block instance.
	 */
	public function register( Base_Block $block ) {
		$this->blocks[ $block->name() ] = $block;
	}

	/**
	 * Finds a block by name.
	 *
	 * @param string $name Block name.
	 * @return Base_Block|null
	 */
	public function get( $name ) {
		return isset( $this->blocks[ $name ] ) ? $this->blocks[ $name ] : null;
	}

	/**
	 * All blocks.
	 *
	 * @return Base_Block[]
	 */
	public function all() {
		return $this->blocks;
	}
}
