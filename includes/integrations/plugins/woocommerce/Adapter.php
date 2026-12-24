<?php
/**
 * Connects WooCommerce to the site emails.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Integrations\WooCommerce;

use WPSmarto\Email\Blocks\Registry as Blocks;
use WPSmarto\Email\MergeTags\Registry as Merge_Tags;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lists the WooCommerce emails next to the WordPress ones, gives them tags,
 * blocks and starting designs, and hands the sending over to Takeover.
 */
class Adapter {

	const GROUP_CUSTOMER = 'woocommerce_customer';
	const GROUP_ADMIN    = 'woocommerce_admin';

	/**
	 * Emails that are about an account, not an order.
	 *
	 * @var array
	 */
	private static $account_emails = array( 'customer_reset_password', 'customer_new_account' );

	/**
	 * Hooks.
	 */
	public static function boot() {
		add_action( 'smarto_email_site_emails_listing', array( Catalog::class, 'refresh' ) );
		add_filter( 'smarto_email_site_email_groups', array( __CLASS__, 'groups' ) );
		add_filter( 'smarto_email_site_email_types', array( __CLASS__, 'types' ) );
		add_filter( 'smarto_email_site_email_design', array( __CLASS__, 'design' ), 10, 2 );
		add_action( 'smarto_email_register_blocks', array( __CLASS__, 'blocks' ) );
		add_action( 'smarto_email_register_merge_tags', array( __CLASS__, 'tags_everywhere' ), 20 );
		add_filter( 'smarto_email_preview_data', array( __CLASS__, 'preview_data' ) );
		add_filter( 'smarto_email_app_data', array( __CLASS__, 'app_data' ) );
		add_action( 'rest_api_init', array( new Builder_Routes(), 'register' ) );
		Takeover::boot();
	}

	/**
	 * Adds the WooCommerce groups before the last one.
	 *
	 * @param array $groups Group key => label.
	 * @return array
	 */
	public static function groups( $groups ) {
		$groups = is_array( $groups ) ? $groups : array();
		$ours   = array(
			self::GROUP_CUSTOMER => __( 'WooCommerce: emails to customers', 'smarto-email' ),
			self::GROUP_ADMIN    => __( 'WooCommerce: emails to the store team', 'smarto-email' ),
		);
		if ( ! isset( $groups['other'] ) ) {
			return $groups + $ours;
		}
		$other = array( 'other' => $groups['other'] );
		unset( $groups['other'] );
		return $groups + $ours + $other;
	}

	/**
	 * Adds the WooCommerce emails.
	 *
	 * @param array $types Types by key.
	 * @return array
	 */
	public static function types( $types ) {
		$types   = is_array( $types ) ? $types : array();
		$catalog = Catalog::all();
		if ( ! $catalog ) {
			return $types;
		}

		$subjects = Starting_Designs::subjects();
		$sample   = Order_Tags::sample();
		$email    = Order_Tags::email_labels();
		$order    = Order_Tags::order_labels() + Order_Tags::event_labels() + $email;
		$account  = Order_Tags::account_labels() + $email;

		foreach ( $catalog as $key => $entry ) {
			if ( isset( $types[ $key ] ) || empty( $entry['id'] ) ) {
				continue;
			}
			$id   = (string) $entry['id'];
			$tags = $order;
			if ( in_array( $id, self::$account_emails, true ) ) {
				$tags = $account + ( 'customer_reset_password' === $id
					? array( 'reset_url' => __( 'Reset password link', 'smarto-email' ) )
					: array( 'set_password_url' => __( 'Set password link', 'smarto-email' ) ) );
			}

			$notice = '';
			if ( empty( $entry['enabled'] ) && empty( $entry['manual'] ) ) {
				$notice = __( 'Switched off in WooCommerce, so it is not sent at all. Switch it on under WooCommerce, Settings, Emails.', 'smarto-email' );
			}

			$types[ $key ] = array(
				'group'       => ! empty( $entry['customer'] ) ? self::GROUP_CUSTOMER : self::GROUP_ADMIN,
				'title'       => (string) $entry['title'],
				'description' => (string) $entry['description'],
				'recipient'   => ! empty( $entry['customer'] ) ? __( 'The customer', 'smarto-email' ) : __( 'The addresses set in WooCommerce', 'smarto-email' ),
				'subject'     => isset( $subjects[ $id ] ) ? $subjects[ $id ] : '{{email_subject}}',
				'tags'        => $tags,
				'multiline'   => Order_Tags::multiline(),
				'sample'      => $sample + array(
					'username'         => 'alex',
					'reset_url'        => $sample['account_url'],
					'set_password_url' => $sample['account_url'],
				),
				'origin'      => 'woocommerce',
				'notice'      => $notice,
			);
		}
		return $types;
	}

	/**
	 * The starting design of a WooCommerce email.
	 *
	 * @param array|null $content Blocks, or null.
	 * @param string     $key     Type key.
	 * @return array|null
	 */
	public static function design( $content, $key ) {
		$catalog = Catalog::all();
		if ( ! isset( $catalog[ $key ]['id'] ) ) {
			return $content;
		}
		return Starting_Designs::content( (string) $catalog[ $key ]['id'] );
	}

	/**
	 * Registers the order blocks.
	 *
	 * @param Blocks $registry Block registry.
	 */
	public static function blocks( $registry ) {
		$registry->load_folder( __DIR__ . '/blocks', __NAMESPACE__ . '\\Blocks' );
	}

	/**
	 * Offers the order tags in every email when an add-on sends emails about orders on its own.
	 *
	 * @param Merge_Tags $registry Merge tag registry.
	 */
	public static function tags_everywhere( $registry ) {
		/**
		 * Filters whether the order tags are offered in every email, not only in the WooCommerce emails.
		 *
		 * @param bool $everywhere Default false.
		 */
		if ( ! apply_filters( 'smarto_email_wc_tags_everywhere', false ) ) {
			return;
		}
		$multiline = Order_Tags::multiline();
		foreach ( Order_Tags::order_labels() as $tag => $label ) {
			$registry->register(
				$tag,
				$label,
				__( 'WooCommerce order', 'smarto-email' ),
				static function ( $data ) use ( $tag ) {
					return isset( $data['vars'][ $tag ] ) && is_scalar( $data['vars'][ $tag ] ) ? (string) $data['vars'][ $tag ] : '';
				},
				array( 'multiline' => in_array( $tag, $multiline, true ) )
			);
		}
	}

	/**
	 * Tells the blocks to show the sample order in previews and test sends.
	 *
	 * @param array $data Send data.
	 * @return array
	 */
	public static function preview_data( $data ) {
		$data = is_array( $data ) ? $data : array();
		if ( ! isset( $data['wc_order'] ) ) {
			$data['wc_sample'] = true;
		}
		return $data;
	}

	/**
	 * Hands the sample order to the builder, so the canvas shows what the preview shows.
	 *
	 * @param array $data App data.
	 * @return array
	 */
	public static function app_data( $data ) {
		$data = is_array( $data ) ? $data : array();
		if ( ! isset( $data['integrations'] ) || ! is_array( $data['integrations'] ) ) {
			$data['integrations'] = array();
		}
		$data['integrations']['woocommerce'] = array(
			'sample'     => Order_View::sample(),
			'categories' => self::categories(),
		);
		return $data;
	}

	/**
	 * Product categories for the products block, by name. A category below another one shows both names.
	 *
	 * @return array
	 */
	private static function categories() {
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'orderby'    => 'name',
				'number'     => 200,
			)
		);
		if ( ! is_array( $terms ) ) {
			return array();
		}

		$names = array();
		foreach ( $terms as $term ) {
			$names[ (int) $term->term_id ] = (string) $term->name;
		}
		$list = array();
		foreach ( $terms as $term ) {
			$parent = (int) $term->parent;
			$list[] = array(
				'value' => (int) $term->term_id,
				'label' => isset( $names[ $parent ] ) ? $names[ $parent ] . ' / ' . $term->name : (string) $term->name,
			);
		}
		return $list;
	}
}
