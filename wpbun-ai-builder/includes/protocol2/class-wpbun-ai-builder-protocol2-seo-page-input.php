<?php
/**
 * What create_seo_page of protocol 2 is sent, checked: the kind of page and its address, its texts and lists, its
 * questions, its trust entries, its button. Nothing is written here and no fact is added: what is not sent is not
 * on the page.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The checked input of a page made to be found.
 */
final class WPBun_AI_Builder_Protocol2_Seo_Page_Input {

	/**
	 * An error of the instruction.
	 *
	 * @param string $message What is wrong.
	 */
	public static function bad( string $message ): WP_Error {
		return new WP_Error( 'wpbun_bad_seo_page', $message );
	}

	/**
	 * Plain text from what was sent, or ''.
	 *
	 * @param mixed $text What was sent.
	 * @param int   $max  The most characters kept.
	 */
	public static function words_of( $text, int $max ): string {
		if ( ! is_string( $text ) ) {
			return '';
		}
		$seo_text = WPBun_AI_Builder_Protocol2_Above::seo_text();
		$text     = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $text ) ) );

		return WPBun_AI_Builder_Text::length( $text ) > $max ? $seo_text::part( $text, 0, $max ) : $text;
	}

	/**
	 * A list of texts, or an error.
	 *
	 * @param mixed  $list What was sent.
	 * @param string $name The field, for the message.
	 * @param int    $max  The most entries.
	 * @param int    $each The most characters of one.
	 * @return string[]|WP_Error
	 */
	private static function texts( $list, string $name, int $max, int $each ) {
		if ( null === $list ) {
			return array();
		}
		if ( ! is_array( $list ) || array_values( $list ) !== $list || count( $list ) > $max ) {
			return self::bad( $name . ' is a list of at most ' . $max . ' texts.' );
		}
		$out = array();
		foreach ( $list as $one ) {
			$one = self::words_of( $one, $each );
			if ( '' !== $one ) {
				$out[] = $one;
			}
		}

		return $out;
	}

	/**
	 * Check everything the instruction carries but its `seo` fields.
	 *
	 * @param array $in The instruction.
	 * @return array|WP_Error `kind`, `slug`, `parent`, `hub` (the parent page or null), `path`, `title`, `status`,
	 *                        `paragraphs`, `included`, `places`, `questions`, `trust`, `place`, `button` (or null).
	 */
	public static function check( array $in ) {
		$page = self::address( $in );
		if ( is_wp_error( $page ) ) {
			return $page;
		}
		foreach ( array( 'paragraphs' => array( 12, 1200 ), 'included' => array( 12, 240 ), 'places' => array( 30, 60 ) ) as $name => $size ) {
			$page[ $name ] = self::texts( $in[ $name ] ?? null, $name, $size[0], $size[1] );
		}
		foreach ( array( 'paragraphs', 'included', 'places' ) as $name ) {
			if ( is_wp_error( $page[ $name ] ) ) {
				return $page[ $name ];
			}
		}
		$page['questions'] = self::questions( $in['questions'] ?? array() );
		if ( is_wp_error( $page['questions'] ) ) {
			return $page['questions'];
		}
		$page['trust'] = self::trust( $in['trust'] ?? array() );
		if ( is_wp_error( $page['trust'] ) ) {
			return $page['trust'];
		}
		$page['place'] = self::words_of( $in['place'] ?? '', 60 );
		$missing       = self::missing( $page );
		if ( null !== $missing ) {
			return $missing;
		}
		$page['button'] = self::button( $in['button'] ?? null );

		return is_wp_error( $page['button'] ) ? $page['button'] : $page;
	}

	/**
	 * The kind of page, where it goes and what it is called.
	 *
	 * @param array $in The instruction.
	 * @return array|WP_Error `kind`, `slug`, `parent`, `hub`, `path`, `title`, `status`.
	 */
	private static function address( array $in ) {
		$kind = $in['kind'] ?? '';
		if ( ! in_array( $kind, array( 'service', 'area', 'faq' ), true ) ) {
			return self::bad( 'kind is service, area or faq.' );
		}
		$slug   = is_string( $in['slug'] ?? null ) ? trim( $in['slug'], '/' ) : '';
		$parent = is_string( $in['parent'] ?? null ) ? trim( $in['parent'], '/' ) : '';
		$title  = self::words_of( $in['title'] ?? '', 80 );
		if ( 1 !== preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug ) || strlen( $slug ) > 60 || '' === $title ) {
			return self::bad( 'A page needs slug (its address: lower-case letters, digits and hyphens) and title.' );
		}
		if ( '' !== $parent && 1 !== preg_match( '#^[a-z0-9]+(?:-[a-z0-9]+)*(?:/[a-z0-9]+(?:-[a-z0-9]+)*)*$#', $parent ) ) {
			return self::bad( 'parent is the address of the page above it, for example "services".' );
		}
		$hub = '' === $parent ? null : get_page_by_path( $parent, OBJECT, 'page' );
		if ( '' !== $parent && ( ! $hub instanceof WP_Post || 'trash' === $hub->post_status ) ) {
			/* translators: %s: page address. */
			return new WP_Error( 'wpbun_missing_parent', sprintf( __( 'There is no page at %s. Make it first, or leave parent out.', 'wpbun-ai-builder' ), $parent ) );
		}
		$path   = '' === $parent ? $slug : $parent . '/' . $slug;
		$status = $in['status'] ?? 'draft';
		if ( ! in_array( $status, array( 'draft', 'publish' ), true ) ) {
			return self::bad( 'status is draft or publish.' );
		}

		return compact( 'kind', 'slug', 'parent', 'hub', 'path', 'title', 'status' );
	}

	/**
	 * The questions with their answers.
	 *
	 * @param mixed $sent What was sent.
	 * @return array|WP_Error List of { question, answer }.
	 */
	private static function questions( $sent ) {
		if ( ! is_array( $sent ) || array_values( $sent ) !== $sent || count( $sent ) > 12 ) {
			return self::bad( 'questions is a list of at most 12 of { question, answer }.' );
		}
		$questions = array();
		foreach ( $sent as $one ) {
			$question = is_array( $one ) ? self::words_of( $one['question'] ?? '', 200 ) : '';
			$answer   = is_array( $one ) ? self::words_of( $one['answer'] ?? '', 1200 ) : '';
			if ( '' === $question || '' === $answer ) {
				return self::bad( 'Each question needs the question and its answer.' );
			}
			$questions[] = array(
				'question' => $question,
				'answer'   => $answer,
			);
		}

		return $questions;
	}

	/**
	 * The guarantees, memberships and accreditations the owner named.
	 *
	 * @param mixed $sent What was sent.
	 * @return array|WP_Error List of { icon, label, name }.
	 */
	private static function trust( $sent ) {
		if ( ! is_array( $sent ) || array_values( $sent ) !== $sent || count( $sent ) > 6 ) {
			return self::bad( 'trust is a list of at most 6 of { label, name }: a guarantee, a membership or an accreditation the owner named.' );
		}
		$trust = array();
		foreach ( $sent as $one ) {
			$label = is_array( $one ) ? self::words_of( $one['label'] ?? '', 40 ) : '';
			$name  = is_array( $one ) ? self::words_of( $one['name'] ?? '', 80 ) : '';
			if ( '' === $label || '' === $name ) {
				return self::bad( 'Each trust entry needs label and name.' );
			}
			$trust[] = array(
				'icon'  => 'check',
				'label' => $label,
				'name'  => $name,
			);
		}

		return $trust;
	}

	/**
	 * What a page of its kind cannot be made without, or null when it has it.
	 *
	 * @param array $page What was checked so far.
	 * @return WP_Error|null
	 */
	private static function missing( array $page ): ?WP_Error {
		if ( 'service' === $page['kind'] && array() === $page['included'] ) {
			return self::bad( 'A service page needs included: what the job includes, in a few short lines.' );
		}
		if ( 'area' === $page['kind'] && ( '' === $page['place'] || array() === $page['paragraphs'] ) ) {
			return self::bad( 'An area page needs place (the town or district) and paragraphs: what is true of the work there. Do not invent facts.' );
		}
		if ( 'faq' === $page['kind'] && count( $page['questions'] ) < 2 ) {
			return self::bad( 'A page of questions needs at least two questions with their answers.' );
		}

		return null;
	}

	/**
	 * The button of the page: the one sent, or one to the contact page when the site has one.
	 *
	 * @param mixed $button What was sent.
	 * @return array|null|WP_Error { label, href }, or null for no button.
	 */
	private static function button( $button ) {
		$contact = get_page_by_path( 'contact', OBJECT, 'page' );
		if ( null !== $button ) {
			$label = is_array( $button ) ? self::words_of( $button['label'] ?? '', 40 ) : '';
			$href  = is_array( $button ) && is_string( $button['href'] ?? null ) ? trim( $button['href'] ) : '';
			if ( '' === $label || ( 1 !== preg_match( '#^/[^\s]*$#', $href ) && 1 !== preg_match( '#^(?:https?://|tel:|mailto:)\S+$#', $href ) ) ) {
				return self::bad( 'button is { label, href }: href an address on this site such as "/contact/", or tel:, mailto: or https://.' );
			}

			return array(
				'label' => $label,
				'href'  => $href,
			);
		}
		if ( $contact instanceof WP_Post && 'publish' === $contact->post_status ) {
			return array(
				'label' => __( 'Get in touch', 'wpbun-ai-builder' ),
				'href'  => '/contact/',
			);
		}

		return null;
	}
}
