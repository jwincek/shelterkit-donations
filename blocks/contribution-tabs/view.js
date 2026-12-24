/**
 * Contribution Tabs Block - Frontend Interactivity
 *
 * @since 2.1.0
 */

import { store, getContext } from '@wordpress/interactivity';

const NAMESPACE = 'shelter-donations/contribution-tabs';

const { state } = store( NAMESPACE, {
	state: {
		tabs: {},

		/**
		 * Whether this tab, or its panel, is the chosen one. The server works
		 * the same out in Contribution_Tabs_State::is_active_tab(), so the
		 * tabs arrive showing the chosen one (#172).
		 *
		 * @return {boolean} True for the chosen tab and its panel.
		 */
		get isActiveTab() {
			const ctx = getContext();
			const tab = state.tabs?.[ ctx.blockId ];
			return (
				typeof ctx.blockId === 'string' &&
				Number.isInteger( ctx.tabIndex ) &&
				!! tab &&
				tab.activeTab === ctx.tabIndex
			);
		},
	},

	actions: {
		selectTab() {
			const ctx = getContext();
			const tab = state.tabs[ ctx.blockId ];
			if ( tab ) {
				tab.activeTab = ctx.tabIndex;
			}
		},
	},

	callbacks: {
		// Kept for markup that still reads it.
		isActiveTab() {
			return state.isActiveTab;
		},
	},
} );
