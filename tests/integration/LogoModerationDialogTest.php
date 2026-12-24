<?php
/**
 * The Logo Moderation screen's Reject Logo dialog and keyboard focus (#174).
 *
 * The dialog is a <dialog> the script opens with showModal(), so the browser
 * keeps focus inside it, announces it by its heading and closes it on Escape.
 * Its fields have labels. When a card is removed, the script puts focus on
 * the next card or the empty state, using the page's own empty-state
 * messages. The focus moves themselves need a browser; these tests hold the
 * markup and the script's wiring to them.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Integration;

use Starter_Shelter\Admin\Logo_Moderation;
use WP_UnitTestCase;

final class LogoModerationDialogTest extends WP_UnitTestCase {

	private const SCRIPT = __DIR__ . '/../../assets/js/admin-logo-moderation.js';

	public function set_up(): void {
		parent::set_up();
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );
	}

	public function tear_down(): void {
		unset( $_GET['status'] );
		parent::tear_down();
	}

	/**
	 * A business membership with a logo waiting for review.
	 */
	private function pending_logo(): int {
		$logo = self::factory()->attachment->create( [ 'post_mime_type' => 'image/png' ] );
		$id   = self::factory()->post->create( [ 'post_type' => 'skdon_membership', 'post_status' => 'publish' ] );
		update_post_meta( $id, '_skdon_membership_type', 'business' );
		update_post_meta( $id, '_skdon_logo_attachment_id', $logo );
		update_post_meta( $id, '_skdon_business_name', 'Corner Bakery' );
		update_post_meta( $id, '_skdon_tier', 'business-gold' );
		return $id;
	}

	private function page( string $status = 'pending' ): string {
		$_GET['status'] = $status;
		ob_start();
		Logo_Moderation::render_page();
		return (string) ob_get_clean();
	}

	/**
	 * The dialog's markup, from its opening tag to its closing one.
	 */
	private function dialog( string $page ): string {
		$this->assertSame( 1, preg_match( '#<dialog\b[^>]*\bid="sd-reject-modal".*?</dialog>#s', $page, $m ), 'The Reject Logo dialog is a <dialog>.' );
		return $m[0];
	}

	public function test_the_reject_dialog_is_named_by_its_heading(): void {
		$this->pending_logo();
		$dialog = $this->dialog( $this->page() );

		$this->assertSame( 1, preg_match( '#^<dialog\b[^>]*\baria-labelledby="([^"]+)"#', $dialog, $m ), 'It points at the heading that names it.' );
		$this->assertMatchesRegularExpression( '#<h2 id="' . preg_quote( $m[1], '#' ) . '">Reject Logo</h2>#', $dialog );
		$this->assertDoesNotMatchRegularExpression( '#^<dialog\b[^>]*\bstyle=#', $dialog, 'The browser shows and hides it: no inline display.' );
		$this->assertDoesNotMatchRegularExpression( '#^<dialog\b[^>]*\bopen\b#', $dialog, 'It starts closed.' );
	}

	public function test_each_field_in_the_dialog_has_a_label(): void {
		$this->pending_logo();
		$dialog = $this->dialog( $this->page() );

		preg_match_all( '#<(select|textarea)\b[^>]*\bid="([^"]+)"#', $dialog, $fields, PREG_SET_ORDER );
		$this->assertSame( [ 'sd-reject-reason', 'sd-reject-notes' ], array_column( $fields, 2 ) );
		foreach ( $fields as $field ) {
			$this->assertSame( 1, preg_match( '#<label for="' . $field[2] . '">([^<]+)</label>#', $dialog, $label ), "{$field[2]} has a label." );
			$this->assertNotSame( '', trim( $label[1] ) );
		}
		$this->assertStringNotContainsString( 'placeholder=', $dialog, 'A label, not a placeholder that disappears once someone types.' );
	}

	public function test_the_script_gets_the_pages_own_empty_state_messages(): void {
		Logo_Moderation::add_menu_page();
		$hook = ( new \ReflectionProperty( Logo_Moderation::class, 'page_hook' ) )->getValue();
		$this->assertNotSame( '', $hook );
		Logo_Moderation::enqueue_assets( $hook );

		$data = (string) wp_scripts()->get_data( 'skdon-logo-moderation', 'data' );
		$this->assertSame( 1, preg_match( '#var skdonLogoMod = (\{.*\});#s', $data, $m ) );
		$strings = json_decode( $m[1], true );

		foreach ( [ 'pending' => 'nonePending', 'approved' => 'noneForStatus', 'rejected' => 'noneForStatus' ] as $status => $key ) {
			$this->assertSame( 1, preg_match( '#<div class="sd-empty-state">.*?<p>([^<]+)</p>#s', $this->page( $status ), $printed ), $status );
			$this->assertSame( trim( $printed[1] ), $strings[ $key ] ?? null, "The script's message for an emptied {$status} list matches the page's." );
		}
	}

	public function test_the_script_opens_the_dialog_as_a_modal_and_returns_focus(): void {
		$script = (string) file_get_contents( self::SCRIPT ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- reading a file that ships with the plugin, in a test.

		$this->assertStringContainsString( 'dialog.showModal()', $script, 'Opened as a modal, so focus stays inside it.' );
		$this->assertStringContainsString( 'dialog.close()', $script );
		$this->assertMatchesRegularExpression( "#\\$\\( '\\#sd-reject-modal' \\)\\s*\\.on\\(\\s*'close',\\s*this\\.restoreFocus\\.bind\\( this \\)\\s*\\)#", $script, 'However it closes, focus goes back.' );
		$this->assertDoesNotMatchRegularExpression( "#\\$\\( '\\#sd-reject-modal' \\)\\s*\\.fade(In|Out)#", $script, 'Fading a <div> in and out left focus behind it.' );
		$this->assertDoesNotMatchRegularExpression( "#e\\.key === 'Escape'#", $script, 'The browser closes it on Escape.' );
	}

	public function test_the_script_moves_focus_on_from_a_removed_card(): void {
		$script = (string) file_get_contents( self::SCRIPT ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- reading a file that ships with the plugin, in a test.

		$this->assertSame( 2, substr_count( $script, 'LogoModeration.removeCard( $card );' ), 'Approve and Reject both remove a card the same way.' );
		$this->assertStringNotContainsString( '$card.remove();' . "\n\t\t\t\t\t\t\t\tLogoModeration.checkEmptyState();", $script );
		$this->assertStringContainsString( "\$next.find( '.sd-logo-actions .button' ).first()", $script, 'Focus goes to the next card\'s first button…' );
		$this->assertMatchesRegularExpression( '#<div class="sd-empty-state" tabindex="-1">#', $script, '…or to the empty state, which can take it.' );
		$this->assertStringNotContainsString( 'Great job', $script, 'The empty state\'s message comes from the page, translated.' );
	}

	public function test_focus_goes_back_and_on_only_where_it_belongs(): void {
		$script = (string) file_get_contents( self::SCRIPT ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- reading a file that ships with the plugin, in a test.

		$this->assertMatchesRegularExpression(
			"#document\\.contains\\( \\\$opener\\[ 0 \\] \\)\\s*\\)\\s*\\{\\s*\\\$opener\\.trigger\\( 'focus' \\);#",
			$this->method( $script, 'restoreFocus' ),
			'Back to the Reject button, if it is still on the page.'
		);

		$remove = $this->method( $script, 'removeCard' );
		$this->assertMatchesRegularExpression( '#if \\( ! \\$next\\.length \\) \\{\\s*\\$next = \\$card\\.prevAll\\( others \\)\\.first\\(\\);#', $remove, 'The previous card, when the last one in the list goes.' );
		$this->assertMatchesRegularExpression( '#const hadFocus =\\s*! active \\|\\|\\s*active === doc\\.body \\|\\|\\s*\\$card\\[ 0 \\]\\.contains\\( active \\);#', $remove, 'Focus counts as the card\'s if it was in the card, or dropped when the card was hidden.' );
		$this->assertMatchesRegularExpression( '#if \\( hadFocus \\) \\{#', $remove, 'Focus moved somewhere else in the meantime is left there.' );
	}

	/**
	 * One method of the script, from its name to the end of its body.
	 */
	private function method( string $script, string $name ): string {
		$start = strpos( $script, "\t\t{$name}(" );
		$this->assertNotFalse( $start, "The script has {$name}()." );
		return substr( $script, (int) $start, (int) strpos( $script, "\n\t\t},", (int) $start ) - (int) $start );
	}

	public function test_a_failed_approve_puts_back_the_buttons_own_label(): void {
		$script = (string) file_get_contents( self::SCRIPT ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- reading a file that ships with the plugin, in a test.

		$this->assertStringContainsString( 'const label = $btn.html();', $script );
		$this->assertSame( 2, substr_count( $script, "\$btn.removeClass( 'disabled' ).html( label );" ), 'Both failure paths.' );
		$this->assertStringNotContainsString( '> Approve\'', $script, 'Not an English label with an icon the Rejected list\'s button never had.' );
	}

	public function test_the_reject_button_ignores_a_second_click_while_sending(): void {
		$script = (string) file_get_contents( self::SCRIPT ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- reading a file that ships with the plugin, in a test.
		$start  = strpos( $script, 'handleReject() {' );
		$body   = substr( $script, (int) $start, (int) strpos( $script, '$.ajax(', (int) $start ) - (int) $start );

		$this->assertMatchesRegularExpression( "#if \\( \\\$confirmBtn\\.hasClass\\( 'disabled' \\) \\) \\{\\s*return;#", $body );
		$this->assertLessThan( strpos( $body, "addClass( 'disabled' )" ), strpos( $body, "hasClass( 'disabled' )" ), 'It checks before marking itself busy.' );
	}
}
