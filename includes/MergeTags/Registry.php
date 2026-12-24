<?php
/**
 * Knows every merge tag.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\MergeTags;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A merge tag is a placeholder such as {{first_name}} that is replaced when an email is sent.
 * Tags come in groups; each group is one class in MergeTags/Groups.
 */
class Registry {

	/**
	 * The one instance.
	 *
	 * @var Registry|null
	 */
	private static $instance = null;

	/**
	 * Tags by name.
	 *
	 * @var array
	 */
	private $tags = array();

	/**
	 * Whether the bundled groups are loaded.
	 *
	 * @var bool
	 */
	private $loaded = false;

	/**
	 * Returns the registry.
	 *
	 * @return Registry
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Loads the bundled groups. Runs on init so labels can be translated.
	 */
	public static function boot() {
		$registry = self::instance();
		if ( $registry->loaded ) {
			return;
		}
		$registry->loaded = true;

		Groups\Site::register( $registry );
		Groups\User::register( $registry );
		Groups\Brand::register( $registry );

		/**
		 * Fires once the bundled merge tags are registered, so add-ons can add their own.
		 *
		 * @param Registry $registry The merge tag registry.
		 */
		do_action( 'smarto_email_register_merge_tags', $registry );
	}

	/**
	 * Adds a tag.
	 *
	 * @param string   $tag      Tag name without braces: lowercase letters, numbers and underscores.
	 * @param string   $label    Name shown in the editor.
	 * @param string   $group    Group name shown in the editor.
	 * @param callable $callback Receives the send data and returns the value as plain text.
	 * @param array    $args     Optional. "scope": list of email kinds the tag belongs to, empty for every email.
	 *                           "multiline": true when the value can hold line breaks and web addresses.
	 */
	public function register( $tag, $label, $group, callable $callback, array $args = array() ) {
		$tag = sanitize_key( $tag );
		if ( '' === $tag ) {
			return;
		}
		$this->tags[ $tag ] = array(
			'label'     => (string) $label,
			'group'     => (string) $group,
			'callback'  => $callback,
			'scope'     => isset( $args['scope'] ) ? array_map( 'sanitize_key', (array) $args['scope'] ) : array(),
			'multiline' => ! empty( $args['multiline'] ),
		);
	}

	/**
	 * Whether the value of a tag can hold line breaks.
	 *
	 * @param string $tag Tag name.
	 * @return bool
	 */
	public function is_multiline( $tag ) {
		return isset( $this->tags[ $tag ] ) && $this->tags[ $tag ]['multiline'];
	}

	/**
	 * Whether a tag exists.
	 *
	 * @param string $tag Tag name.
	 * @return bool
	 */
	public function has( $tag ) {
		self::boot();
		return isset( $this->tags[ $tag ] );
	}

	/**
	 * Value of a tag as plain text.
	 *
	 * @param string $tag  Tag name.
	 * @param array  $data Send data, for example the recipient.
	 * @return string
	 */
	public function value( $tag, array $data ) {
		self::boot();
		if ( ! isset( $this->tags[ $tag ] ) ) {
			return '';
		}
		$value = call_user_func( $this->tags[ $tag ]['callback'], $data );
		return is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * Tag list for the editor.
	 *
	 * @param string $scope Kind of email being edited, or '' for an ordinary email.
	 * @return array
	 */
	public function for_editor( $scope = '' ) {
		self::boot();
		$list = array();
		foreach ( $this->tags as $tag => $definition ) {
			if ( $definition['scope'] && ! in_array( $scope, $definition['scope'], true ) ) {
				continue;
			}
			$list[] = array(
				'tag'   => $tag,
				'label' => $definition['label'],
				'group' => $definition['group'],
			);
		}
		return $list;
	}
}
