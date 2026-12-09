<?php
/**
 * The script modules the blocks' scripts share: each store, and the helpers
 * the stores share.
 *
 * Each is registered with an ID and a version, and imported by ID
 * (`import { __ } from '@shelterkit-donations/utils'`), so the import map
 * gives it a URL that changes with the file. Imported by relative path, a
 * store loaded without a version, and after an update a browser could pair a
 * new script with the old copy it kept of a store. When the new script
 * imported a function the old copy didn't export, the browser refused the
 * module, and the block's whole store with it (#136).
 *
 * A module must declare every module it imports, here or, for a block's
 * view.js, in its view.asset.php: the import map lists only declared modules
 * and their own dependencies. ScriptModulesTest checks that each declares
 * exactly what it imports.
 *
 * @package Starter_Shelter
 * @since 4.2.2
 */

declare( strict_types = 1 );

namespace Starter_Shelter\Blocks;

defined( 'ABSPATH' ) || exit;

/**
 * The shared modules, by ID: each one's file, from the plugin's root, and the
 * modules it imports.
 *
 * @since 4.2.2
 *
 * @return array<string, array{src: string, deps: list<string>}>
 */
function script_modules(): array {
	$interactivity = '@wordpress/interactivity';
	$utils         = '@shelterkit-donations/utils';
	$form_base     = '@shelterkit-donations/form-base';

	return [
		$utils                                  => [
			'src'  => 'assets/js/stores/utils.js',
			'deps' => [ $interactivity ],
		],
		$form_base                              => [
			'src'  => 'assets/js/stores/form-base.js',
			'deps' => [ $interactivity, $utils ],
		],
		'@shelterkit-donations/donation-form'   => [
			'src'  => 'assets/js/stores/donation-form.js',
			'deps' => [ $interactivity, $utils, $form_base ],
		],
		'@shelterkit-donations/memorial-form'   => [
			'src'  => 'assets/js/stores/memorial-form.js',
			'deps' => [ $interactivity, $utils, $form_base ],
		],
		'@shelterkit-donations/membership-form' => [
			'src'  => 'assets/js/stores/membership-form.js',
			'deps' => [ $interactivity, $utils, $form_base ],
		],
		'@shelterkit-donations/memorials'       => [
			'src'  => 'assets/js/stores/memorials.js',
			'deps' => [ $interactivity, $utils ],
		],
		'@shelterkit-donations/campaigns'       => [
			'src'  => 'assets/js/stores/campaigns.js',
			'deps' => [ $interactivity, $utils ],
		],
	];
}

/**
 * Register the shared modules.
 *
 * Called on `init`, before the blocks register, rather than on
 * `wp_enqueue_scripts`: the block editor also renders blocks, and so
 * enqueues their scripts, without the front end's hooks. A module registered
 * too late is missing from the import map, and an import of it fails.
 *
 * The version is the file's modification time, as each block's
 * view.asset.php gives its view.js, so a URL changes whenever its file does.
 *
 * @since 4.2.2
 */
function register_script_modules(): void {
	foreach ( script_modules() as $id => $module ) {
		wp_register_script_module(
			$id,
			STARTER_SHELTER_URL . $module['src'],
			$module['deps'],
			(string) filemtime( STARTER_SHELTER_PATH . $module['src'] )
		);
	}
}
