<?php
/**
 * Dependencies of view.js, read by core's register_block_script_module_id().
 *
 * Each module view.js imports, and nothing else. The import map lists only
 * declared modules and their own dependencies, and an import it doesn't
 * list fails, so the block never hydrates. A block theme usually puts the
 * Interactivity API in the map anyway (the Navigation block depends on it),
 * which hid a missing declaration until a classic theme (#18). The plugin's
 * stores are declared by the IDs view.js imports them by (#136), and
 * ScriptModulesTest checks that the two agree.
 *
 * @package Starter_Shelter
 */

defined( 'ABSPATH' ) || exit;

return array(
	'dependencies' => array( '@wordpress/interactivity', '@shelterkit-donations/utils' ),
	'version'      => (string) filemtime( __DIR__ . '/view.js' ),
);
