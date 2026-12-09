<?php
/**
 * A block's settings can be changed in the editor (#118).
 *
 * - Each attribute a block's render.php reads has a control in its edit.js.
 *   Campaign Progress's bar color, the Membership Form's default level, the
 *   Memorial Form's maximum and Contribution Tabs' icons were read but had
 *   none, so a site owner could not change them.
 * - A select offers only values its attribute's enum allows. The block
 *   renderer checks attributes against block.json, so the editor preview of
 *   a value outside the enum fails: the Membership Form offered a
 *   "Comparison Table" layout that did that.
 *
 * @package Starter_Shelter
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class BlockAttributeControlsTest extends TestCase {

	private const ROOT = __DIR__ . '/../..';

	/** Attributes a block sets for itself, which no one should edit. */
	private const INTERNAL = [ 'formId', 'archiveId' ];

	/** The Styles → Accent control, which skdonWithAccent() adds (see BlockStyleControlsTest). */
	private const ACCENT = [ 'accentColor', 'customAccentColor' ];

	public function test_each_attribute_render_reads_has_an_editor_control(): void {
		$found = [];
		foreach ( $this->blocks_with_an_editor() as $name => $files ) {
			$exempt = str_contains( $files['edit'], 'window.skdonWithAccent( Edit )' ) ? array_merge( self::INTERNAL, self::ACCENT ) : self::INTERNAL;
			foreach ( explode( "\n", $files['render'] ) as $i => $line ) {
				preg_match_all( "/\\\$attributes\\[\\s*'(\\w+)'\\s*\\]/", $line, $m );
				foreach ( $m[1] as $attribute ) {
					if ( in_array( $attribute, $exempt, true ) || $this->edit_mentions( $files['edit'], $attribute ) ) {
						continue;
					}
					$found[ "{$name}: {$attribute}" ] = "{$name}: {$attribute} (render.php:" . ( $i + 1 ) . ')';
				}
			}
		}
		$this->assertSame( [], array_values( $found ), 'Give each setting render.php reads a control in edit.js.' );
	}

	public function test_a_select_offers_only_values_its_enum_allows(): void {
		$found = [];
		foreach ( $this->blocks_with_an_editor() as $name => $files ) {
			foreach ( $files['json']['attributes'] ?? [] as $attribute => $schema ) {
				if ( ! isset( $schema['enum'] ) ) {
					continue;
				}
				$pattern = '/value:\s*(?:attributes\.)?' . $attribute . "\\b(?:\\s*\\|\\|\\s*'([^']*)')?,\\s*options:\\s*\\[(.*?)\\]/s";
				if ( ! preg_match( $pattern, $files['edit'], $m ) ) {
					$found[] = "{$name}: {$attribute} has no select this test can read";
					continue;
				}
				preg_match_all( "/value:\\s*'([^']*)'/", $m[2], $options );
				$offered = $options[1];
				if ( '' !== $m[1] ) {
					$offered[] = $m[1];
				}
				foreach ( array_diff( array_unique( $offered ), $schema['enum'] ) as $value ) {
					$found[] = "{$name}: {$attribute} offers '{$value}'";
				}
			}
		}
		$this->assertSame( [], $found, 'Offer only values block.json allows: the editor preview of any other fails.' );
	}

	/** Whether edit.js refers to an attribute: attributes.x, attributes[ 'x' ], { x: … }, or 'x' handed to a helper. */
	private function edit_mentions( string $edit, string $attribute ): bool {
		return 1 === preg_match( '/\battributes\.' . $attribute . "\\b|\\b{$attribute}\\s*:|'{$attribute}'/", $edit );
	}

	/**
	 * Each block with an editor script: its block.json, render.php and edit.js.
	 * A block without one (the deprecated Memorial Archive) can't be inserted.
	 *
	 * @return array<string, array{json: array<string, mixed>, render: string, edit: string}>
	 */
	private function blocks_with_an_editor(): array {
		$blocks = [];
		foreach ( glob( self::ROOT . '/blocks/*/block.json' ) ?: [] as $file ) {
			$dir  = dirname( $file );
			$json = json_decode( (string) file_get_contents( $file ), true );
			if ( empty( $json['editorScript'] ) || ! is_file( "{$dir}/edit.js" ) ) {
				continue;
			}
			$blocks[ basename( $dir ) ] = [
				'json'   => $json,
				'render' => is_file( "{$dir}/render.php" ) ? (string) file_get_contents( "{$dir}/render.php" ) : '',
				'edit'   => (string) file_get_contents( "{$dir}/edit.js" ),
			];
		}
		return $blocks;
	}
}
