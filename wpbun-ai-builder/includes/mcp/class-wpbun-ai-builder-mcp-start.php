<?php
/**
 * How start_site makes its change. Choosing a design is an instruction of the plugin's first protocol, which the
 * second one does not carry, so this runs the first protocol itself and stores the result as one version of the
 * history, the way the second protocol does for its own turns: what it changed with the state before and after,
 * and the entries of the plugin's undo list that take it back.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Runs start_site.
 */
final class WPBun_AI_Builder_Mcp_Start {

	/**
	 * Run the instructions as one change.
	 *
	 * @param array[]                 $list     Instructions of protocol 1.
	 * @param bool                    $dry      True to check only.
	 * @param WPBun_AI_Builder_Design $design   The design.
	 * @param string[]                $warnings Things the owner should know.
	 * @return array|WP_Error
	 */
	public static function run( array $list, bool $dry, WPBun_AI_Builder_Design $design, array $warnings ) {
		$id      = 'mcp-' . bin2hex( random_bytes( 8 ) );
		$capture = $dry ? array() : WPBun_AI_Builder_Edit_History::capture();
		$answer  = WPBun_AI_Builder_Handler::handle(
			array(
				'protocol'     => 1,
				'id'           => $id,
				'dry_run'      => $dry,
				'instructions' => $list,
			)
		);
		$undo    = array();
		$failed  = null;
		foreach ( (array) ( $answer['results'] ?? array() ) as $at => $result ) {
			$warnings = array_merge( $warnings, self::fitted( (array) ( $list[ $at ] ?? array() ), (array) $result ) );
			if ( ! empty( $result['undo'] ) ) {
				$undo[] = (string) $result['undo'];
			}
			if ( null === $failed && empty( $result['ok'] ) ) {
				$failed = (array) ( $result['error'] ?? array( 'message' => 'The change was refused.' ) );
			}
		}
		// The reason an instruction gave comes first; a request refused as a whole has its own.
		if ( null === $failed && empty( $answer['ok'] ) ) {
			$failed = (array) ( $answer['errors'][0] ?? array( 'message' => 'The change was refused.' ) );
		}
		WPBun_AI_Builder_Mcp_Run::touched( 'site: ' . $design->slug() );
		if ( null !== $failed ) {
			self::take_back( $undo, $id );

			return new WP_Error( 'wpbun_' . preg_replace( '/^wpbun_/', '', (string) ( $failed['code'] ?? 'refused' ) ), (string) ( $failed['message'] ?? '' ) . ' Nothing was changed.' );
		}
		$changes = self::changes( $list, $design );
		$version = '';
		if ( ! $dry ) {
			$version = WPBun_AI_Builder_Edit_History::record(
				array(
					'things'  => WPBun_AI_Builder_Edit_History::captured( $capture ),
					'handler' => $undo,
					'changes' => $changes,
				)
			);
			WPBun_AI_Builder_Mcp_Run::sign( $version );
			WPBun_AI_Builder_Mcp_Run::touched( 'site: ' . $design->slug(), $version );
		}

		return array(
			'ok'       => true,
			'dry_run'  => $dry,
			'changed'  => $changes,
			'version'  => '' === $version ? null : $version,
			'warnings' => $warnings,
			'history'  => WPBun_AI_Builder_Mcp_Run::reach(),
			'design'   => array(
				'slug' => $design->slug(),
				'name' => $design->name(),
			),
			'next'     => 'Read get_design_guide (overview, pages, writing, then the sections you will use), then make the pages with create_page.',
		);
	}

	/**
	 * What to tell when a brand colour was not used as given. A design keeps each of its colours at the lightness it
	 * was drawn with, so the words on it stay readable: a lighter or darker colour comes out as its hue only.
	 *
	 * @param array $instruction The instruction.
	 * @param array $result      Its result: `colours` is token => from, to.
	 * @return string[]
	 */
	private static function fitted( array $instruction, array $result ): array {
		$out = array();
		if ( 'set_brand' !== ( $instruction['do'] ?? '' ) ) {
			return $out;
		}
		foreach ( array( 'primary' => 'brand', 'accent' => 'accent' ) as $field => $token ) {
			$asked = WPBun_AI_Builder_Colour::hex( $instruction['colours'][ $field ] ?? null );
			$used  = WPBun_AI_Builder_Colour::hex( $result['colours'][ $token ]['to'] ?? null );
			if ( null !== $asked && null !== $used && $asked !== $used ) {
				$out[] = 'The ' . ( 'primary' === $field ? 'main' : 'second' ) . ' colour is shown as ' . $used . ', not ' . $asked . ': the design took the hue of your colour and kept its own lightness, so text on it stays readable. To use ' . $asked . ' exactly, call set_look with ' . ( 'primary' === $field ? 'primary' : 'secondary' ) . ' ' . $asked . '; it is refused if text could not be read on it.';
			}
		}

		return $out;
	}

	/**
	 * Take back what already ran, newest first.
	 *
	 * @param string[] $entries Entries of the plugin's undo list.
	 * @param string   $id      The request's id.
	 */
	private static function take_back( array $entries, string $id ): void {
		foreach ( array_reverse( $entries ) as $entry ) {
			WPBun_AI_Builder_Handler::handle(
				array(
					'protocol'     => 1,
					'id'           => 'rollback-' . $id,
					'instructions' => array(
						array(
							'do'    => 'undo',
							'entry' => $entry,
						),
					),
				)
			);
		}
	}

	/**
	 * What the instructions changed, one sentence each.
	 *
	 * @param array[]                 $list   The instructions.
	 * @param WPBun_AI_Builder_Design $design The design.
	 * @return string[]
	 */
	private static function changes( array $list, WPBun_AI_Builder_Design $design ): array {
		$names = array(
			'apply_design' => 'Design set: ' . $design->name() . ', with its header and footer',
			'set_brand'    => 'Colours, fonts or logo changed',
			'set_site'     => 'Site name or business details changed',
			'set_look'     => 'Look changed: colours, corners, buttons, headings or spacing of every page',
		);
		$out   = array();
		foreach ( $list as $in ) {
			$out[] = $names[ $in['do'] ];
		}

		return $out;
	}
}
