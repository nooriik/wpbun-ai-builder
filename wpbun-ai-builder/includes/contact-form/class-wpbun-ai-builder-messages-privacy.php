<?php
/**
 * Privacy: WordPress's "Export Personal Data" and "Erase Personal Data" tools find the messages of the contact form
 * by the visitor's email address. The two tools are named on every request, as WordPress asks for them from
 * wp-admin, from WP-CLI and from scheduled tasks alike.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The personal data exporter and eraser of the messages.
 */
final class WPBun_AI_Builder_Messages_Privacy {

	/**
	 * How many messages one step of an export or an erasure takes.
	 */
	const STEP = 50;

	/**
	 * WordPress's personal data exporter for the messages. Its callback is the door, as before.
	 *
	 * @param array $exporters The exporters.
	 */
	public static function exporters( $exporters ): array {
		$exporters                              = is_array( $exporters ) ? $exporters : array();
		$exporters['wpbun-ai-builder-messages'] = array(
			'exporter_friendly_name' => __( 'Contact form messages', 'wpbun-ai-builder' ),
			'callback'               => array( 'WPBun_AI_Builder_Contact_Messages', 'export' ),
		);

		return $exporters;
	}

	/**
	 * WordPress's personal data eraser for the messages. Its callback is the door, as before.
	 *
	 * @param array $erasers The erasers.
	 */
	public static function erasers( $erasers ): array {
		$erasers                              = is_array( $erasers ) ? $erasers : array();
		$erasers['wpbun-ai-builder-messages'] = array(
			'eraser_friendly_name' => __( 'Contact form messages', 'wpbun-ai-builder' ),
			'callback'             => array( 'WPBun_AI_Builder_Contact_Messages', 'erase' ),
		);

		return $erasers;
	}

	/**
	 * The messages sent with an email address, a page at a time.
	 *
	 * @param string $email The email address.
	 * @param int    $page  The page, from 1.
	 * @return int[]
	 */
	private static function by_email( string $email, int $page ): array {
		if ( '' === trim( $email ) ) {
			return array();
		}

		return get_posts(
			array(
				'post_type'        => WPBun_AI_Builder_Options::POSTS_MESSAGE,
				'post_status'      => 'any',
				'numberposts'      => self::STEP,
				'paged'            => max( 1, $page ),
				'fields'           => 'ids',
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'suppress_filters' => true,
				'meta_key'         => WPBun_AI_Builder_Contact_Messages::META['email'], // phpcs:ignore WordPress.DB.SlowDBQuery -- Only when the owner exports or erases one person's data.
				'meta_value'       => $email, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
	}

	/**
	 * One message as the export shows it: name => value rows.
	 *
	 * @param int $id The message.
	 */
	private static function fields( int $id ): array {
		$post   = get_post( $id );
		$fields = array(
			array(
				'name'  => __( 'Name', 'wpbun-ai-builder' ),
				'value' => (string) $post->post_title,
			),
			array(
				'name'  => __( 'Sent', 'wpbun-ai-builder' ),
				'value' => (string) $post->post_date,
			),
		);
		foreach ( array(
			'email' => __( 'Email', 'wpbun-ai-builder' ),
			'phone' => __( 'Phone', 'wpbun-ai-builder' ),
			'topic' => __( 'Needs help with', 'wpbun-ai-builder' ),
			'place' => __( 'Postcode or town', 'wpbun-ai-builder' ),
		) as $field => $label ) {
			$value = WPBun_AI_Builder_Messages_Store::detail( $id, $field );
			if ( '' !== $value ) {
				$fields[] = array(
					'name'  => $label,
					'value' => $value,
				);
			}
		}
		$fields[] = array(
			'name'  => __( 'Message', 'wpbun-ai-builder' ),
			'value' => (string) $post->post_content,
		);

		return $fields;
	}

	/**
	 * Export one person's messages.
	 *
	 * @param string $email The email address.
	 * @param int    $page  The page, from 1.
	 */
	public static function export( $email, $page = 1 ): array {
		$ids  = self::by_email( (string) $email, (int) $page );
		$data = array();
		foreach ( $ids as $id ) {
			$data[] = array(
				'group_id'    => 'wpbun-messages',
				'group_label' => __( 'Contact form messages', 'wpbun-ai-builder' ),
				'item_id'     => 'wpbun-message-' . (int) $id,
				'data'        => self::fields( (int) $id ),
			);
		}

		return array(
			'data' => $data,
			'done' => count( $ids ) < self::STEP,
		);
	}

	/**
	 * Erase one person's messages: deleted, not moved to the Trash.
	 *
	 * @param string $email The email address.
	 * @param int    $page  The page, from 1 (always the first: the ones before are gone).
	 */
	public static function erase( $email, $page = 1 ): array {
		$ids     = self::by_email( (string) $email, 1 );
		$removed = false;
		foreach ( $ids as $id ) {
			$removed = (bool) wp_delete_post( (int) $id, true ) || $removed;
		}

		return array(
			'items_removed'  => $removed,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => count( $ids ) < self::STEP,
		);
	}
}
