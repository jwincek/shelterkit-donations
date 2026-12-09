/**
 * Memorial Wall Block — Frontend Interactivity
 *
 * Imports the memorials store by its module ID, which the import map turns
 * into a URL with the file's version (#136). By relative path the store
 * loaded without one, so after an update a browser could pair this file
 * with an old copy of the store. The store is registered on `init`
 * (includes/blocks/script-modules.php), so the block editor, which renders
 * blocks too, has it in its import map as well.
 *
 * @package Starter_Shelter
 * @since   2.1.0
 */

import '@shelterkit-donations/memorials';
