/**
 * Admin Reports Scripts
 *
 * @since 1.0.0
 */

( function ( $ ) {
	'use strict';

	/**
	 * Initialize reports functionality.
	 */
	function init() {
		bindExportButton();
		bindPeriodFilter();
	}

	/**
	 * Bind export button click handler.
	 */
	function bindExportButton() {
		$( '.sd-export-btn' ).on( 'click', function ( e ) {
			e.preventDefault();

			const $btn = $( this );
			const tab = $btn.data( 'tab' ) || 'donations';
			const period = $( '#sd-period-filter' ).val() || 'month';
			const campaignId =
				parseInt( $( '#sd-campaign-filter' ).val(), 10 ) || 0;

			const params = {
				action: 'skdon_export_report',
				report: tab,
				period,
				_wpnonce: skdonReports.nonce,
			};
			// Only include campaign_id when the filter is set so the
			// exported filename stays clean (no &campaign_id=0).
			if ( campaignId > 0 ) {
				params.campaign_id = campaignId;
			}

			window.location.href =
				skdonReports.ajaxUrl + '?' + $.param( params );
		} );
	}

	/**
	 * Bind period filter auto-submit.
	 */
	function bindPeriodFilter() {
		$( '#sd-period-filter' ).on( 'change', function () {
			$( this ).closest( 'form' ).submit();
		} );
	}

	// Initialize when document is ready.
	$( document ).ready( init );
} )( jQuery );
