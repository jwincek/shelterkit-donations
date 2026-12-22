/**
 * Data Integrity Tools — Admin JS.
 *
 * Handles scan → report → backfill flow, purge with confirmation,
 * and donor stat recalculation. All operations batch via AJAX.
 *
 * @since 2.0.0
 */

/* global jQuery, wp, skdonDataIntegrity */
( function ( $ ) {
	'use strict';

	const __ = wp.i18n.__;
	const _n = wp.i18n._n;
	const sprintf = wp.i18n.sprintf;

	const config = skdonDataIntegrity;
	const $progress = $( '#sd-progress-area' );
	const $bar = $( '#sd-progress-bar' );
	const $text = $( '#sd-progress-text' );
	const $results = $( '#sd-results-area' );

	// ── Tab Switching ───────────────────────────────────────────

	$( '#sd-data-tools-tabs .nav-tab' ).on( 'click', function ( e ) {
		e.preventDefault();
		const target = $( this ).attr( 'href' ).replace( '#', 'tab-' );

		$( '.nav-tab' ).removeClass( 'nav-tab-active' );
		$( this ).addClass( 'nav-tab-active' );

		$( '.sd-tool-section' ).removeClass( 'active' );
		$( '#' + target ).addClass( 'active' );
	} );

	// Open the tab a link points at (the dashboard links to #orders).
	if ( window.location.hash ) {
		$(
			'#sd-data-tools-tabs .nav-tab[href="' + window.location.hash + '"]'
		).trigger( 'click' );
	}

	// ── Helpers ─────────────────────────────────────────────────

	function showProgress( text, percent ) {
		$progress.show();
		$bar.css( 'width', percent + '%' );
		$text.text( text );
	}

	function hideProgress() {
		$progress.hide();
		$bar.css( 'width', '0%' );
		$text.text( '' );
	}

	function disableButtons( disabled ) {
		$( '.button', '.sd-tool-section' ).prop( 'disabled', disabled );
	}

	/**
	 * A notice for the results area, its message set as text.
	 *
	 * @param {string} type    'success' or 'error'.
	 * @param {string} message The message.
	 * @return {jQuery} The notice.
	 */
	function notice( type, message ) {
		return $( '<div class="notice"><p></p></div>' )
			.addClass( 'notice-' + type )
			.find( 'p' )
			.text( message )
			.end();
	}

	/**
	 * The message of a failed response: the server's, else a general one.
	 *
	 * @param {Object} response The AJAX response.
	 * @return {string} The message.
	 */
	function errorMessage( response ) {
		const data = response ? response.data : null;
		if ( 'string' === typeof data && data ) {
			return data;
		}
		return (
			( data && data.message ) ||
			__( 'Something went wrong.', 'shelterkit-donations' )
		);
	}

	function requestFailed() {
		$results
			.empty()
			.append(
				notice(
					'error',
					__( 'Request failed.', 'shelterkit-donations' )
				)
			);
	}

	function post( action, data ) {
		return $.ajax( {
			url: config.ajaxUrl,
			type: 'POST',
			data: $.extend( { action, nonce: config.nonce }, data ),
		} );
	}

	// ── Scan ────────────────────────────────────────────────────

	$( '#sd-scan-btn' ).on( 'click', function () {
		const $btn = $( this );
		const idleLabel = $btn.text();
		$btn.prop( 'disabled', true ).text(
			__( 'Scanning…', 'shelterkit-donations' )
		);
		$( '#sd-scan-results' ).empty();
		$( '#sd-backfill-actions' ).hide();
		hideProgress();

		post( 'skdon_integrity_scan' )
			.done( function ( response ) {
				$btn.prop( 'disabled', false ).text( idleLabel );

				if ( ! response.success ) {
					$( '#sd-scan-results' )
						.empty()
						.append( notice( 'error', errorMessage( response ) ) );
					return;
				}

				renderScanResults( response.data );
			} )
			.fail( function () {
				$btn.prop( 'disabled', false ).text( idleLabel );
				$( '#sd-scan-results' )
					.empty()
					.append(
						notice(
							'error',
							__( 'Request failed.', 'shelterkit-donations' )
						)
					);
			} );
	} );

	function renderScanResults( report ) {
		const $container = $( '#sd-scan-results' );
		let hasAnyIssues = false;

		$.each( report, function ( postType, data ) {
			const cssClass = data.has_issues ? 'sd-scan-issues' : 'sd-scan-ok';
			let html = '<div class="sd-entity-card ' + cssClass + '">';
			html +=
				'<h3>' +
				escHtml( data.label ) +
				' <span class="sd-count-badge' +
				( data.has_issues ? '' : ' ok' ) +
				'">' +
				escHtml(
					sprintf(
						// translators: %d: number of records.
						_n(
							'%d record',
							'%d records',
							data.total,
							'shelterkit-donations'
						),
						data.total
					)
				) +
				'</span></h3>';

			if ( ! data.has_issues ) {
				html +=
					'<p style="color:#00a32a;">✓ ' +
					escHtml(
						__(
							'All records look good — no missing fields found.',
							'shelterkit-donations'
						)
					) +
					'</p>';
			} else {
				hasAnyIssues = true;
				html += '<div class="sd-field-list">';

				$.each( data.issues, function ( field, count ) {
					if ( count > 0 ) {
						html +=
							'<p>• <strong>' +
							escHtml( field ) +
							'</strong>: ' +
							escHtml(
								sprintf(
									// translators: %d: number of records missing this field.
									_n(
										'%d record missing',
										'%d records missing',
										count,
										'shelterkit-donations'
									),
									count
								)
							);
						if ( data.sample_ids && data.sample_ids[ field ] ) {
							html +=
								' <small>' +
								escHtml(
									sprintf(
										// translators: %s: comma-separated list of record IDs.
										__(
											'(e.g. IDs: %s)',
											'shelterkit-donations'
										),
										data.sample_ids[ field ].join( ', ' )
									)
								) +
								'</small>';
						}
						html += '</p>';
					}
				} );

				$.each( data.specials || {}, function ( key, count ) {
					if ( count > 0 ) {
						const labels = {
							memorial_year_taxonomy: __(
								'Missing memorial year taxonomy',
								'shelterkit-donations'
							),
							import_hash: __(
								'Missing import dedup hash',
								'shelterkit-donations'
							),
							donor_display_name_email: __(
								'Donor display name is an email (on memorials)',
								'shelterkit-donations'
							),
							display_name_is_email: __(
								'Display name is an email (on donors)',
								'shelterkit-donations'
							),
							order_date_mismatch: __(
								'Memorial date does not match order date',
								'shelterkit-donations'
							),
						};
						const label = labels[ key ] || key;
						html +=
							'<p>• <strong>' +
							escHtml( label ) +
							'</strong>: ' +
							escHtml(
								sprintf(
									// translators: %d: number of records.
									_n(
										'%d record',
										'%d records',
										count,
										'shelterkit-donations'
									),
									count
								)
							) +
							'</p>';
					}
				} );

				html += '</div>';
			}

			html += '</div>';
			$container.append( html );
		} );

		if ( hasAnyIssues ) {
			$( '#sd-backfill-actions' ).show();
		}
	}

	// ── Backfill ────────────────────────────────────────────────

	$( '#sd-backfill-btn' ).on( 'click', function () {
		disableButtons( true );

		// Build queue of entity types to backfill.
		const queue = Object.keys( config.entityTypes );
		let totalFixed = 0;
		let totalProcessed = 0;
		// The activity log's entry for this whole Backfill (#36).
		const run = { id: '' };

		function processNext() {
			if ( queue.length === 0 ) {
				showProgress(
					sprintf(
						// translators: %1$d: number of records checked; %2$d: number of missing fields filled in.
						__(
							'Complete! Records checked: %1$d. Fields filled in: %2$d.',
							'shelterkit-donations'
						),
						totalProcessed,
						totalFixed
					),
					100
				);
				disableButtons( false );
				return;
			}

			const postType = queue[ 0 ];
			const label = config.entityTypes[ postType ];

			backfillBatch(
				postType,
				label,
				0,
				run,
				1 === queue.length,
				function ( batchProcessed, batchFixed ) {
					totalProcessed += batchProcessed;
					totalFixed += batchFixed;
					queue.shift();
					processNext();
				}
			);
		}

		processNext();
	} );

	function backfillBatch( postType, label, offset, run, isLast, onComplete ) {
		let batchProcessed = 0;
		let batchFixed = 0;

		function nextBatch( currentOffset ) {
			showProgress(
				sprintf(
					// translators: %1$s: record type, such as Donors; %2$d: number of records checked so far.
					__(
						'Backfilling %1$s… Checked: %2$d.',
						'shelterkit-donations'
					),
					label,
					currentOffset
				),
				0
			);

			post( 'skdon_integrity_backfill', {
				post_type: postType,
				offset: currentOffset,
				run_id: run.id,
				final: isLast ? 1 : 0,
			} )
				.done( function ( response ) {
					if ( ! response.success ) {
						showProgress(
							sprintf(
								// translators: %s: the error message.
								__( 'Error: %s', 'shelterkit-donations' ),
								errorMessage( response )
							),
							0
						);
						disableButtons( false );
						return;
					}

					const d = response.data;
					run.id = d.run_id || run.id;
					batchProcessed += d.processed;
					batchFixed += d.fixed;

					const pct =
						d.total > 0
							? Math.round( ( d.offset / d.total ) * 100 )
							: 100;
					showProgress(
						sprintf(
							// translators: %1$s: record type, such as Donors; %2$d: records checked so far; %3$d: total records; %4$d: missing fields filled in so far.
							__(
								'Backfilling %1$s… %2$d of %3$d. Fields filled in: %4$d.',
								'shelterkit-donations'
							),
							label,
							d.offset,
							d.total,
							batchFixed
						),
						pct
					);

					if ( d.done ) {
						onComplete( batchProcessed, batchFixed );
					} else {
						nextBatch( d.offset );
					}
				} )
				.fail( function () {
					showProgress(
						sprintf(
							// translators: %s: record type, such as Donors.
							__(
								'Request failed while backfilling %s.',
								'shelterkit-donations'
							),
							label
						),
						0
					);
					disableButtons( false );
				} );
		}

		nextBatch( offset );
	}

	// ── Purge ───────────────────────────────────────────────────

	$( document ).on( 'click', '.sd-purge-btn', function () {
		const postType = $( this ).data( 'post-type' );
		const label = $( this ).data( 'label' );
		const count = $( this ).data( 'count' );

		// First confirmation: standard confirm dialog.
		const warning = sprintf(
			// translators: %1$s: record type, such as Donors; %2$d: number of records.
			__(
				'This will permanently delete all %1$s (%2$d). This cannot be undone.',
				'shelterkit-donations'
			),
			label,
			count
		);
		if ( ! confirm( warning ) ) {
			return;
		}

		// Second confirmation: type the post type slug.
		const typed = prompt(
			__(
				'Type the post type slug to confirm:',
				'shelterkit-donations'
			) +
				'\n\n' +
				postType
		);
		if ( typed !== postType ) {
			alert(
				__(
					'The slug did not match. Nothing was deleted.',
					'shelterkit-donations'
				)
			);
			return;
		}

		disableButtons( true );
		purgeBatch( postType, label, typed );
	} );

	function purgeBatch( postType, label, confirmation ) {
		let totalDeleted = 0;
		let runId = '';

		function nextBatch() {
			post( 'skdon_integrity_purge', {
				post_type: postType,
				confirmation,
				run_id: runId,
			} )
				.done( function ( response ) {
					if ( ! response.success ) {
						showProgress(
							sprintf(
								// translators: %s: the error message.
								__( 'Error: %s', 'shelterkit-donations' ),
								errorMessage( response )
							),
							0
						);
						disableButtons( false );
						return;
					}

					const d = response.data;
					runId = d.run_id || runId;
					totalDeleted += d.deleted;

					if ( d.done ) {
						showProgress(
							sprintf(
								// translators: %1$s: record type, such as Donors; %2$d: number of records deleted.
								__(
									'Complete! %1$s deleted: %2$d.',
									'shelterkit-donations'
								),
								label,
								totalDeleted
							),
							100
						);
						disableButtons( false );

						// Update the count badge on the purge card.
						$( '.sd-purge-btn[data-post-type="' + postType + '"]' )
							.data( 'count', 0 )
							.prop( 'disabled', true )
							.closest( '.sd-entity-card' )
							.find( '.sd-count-badge' )
							.text( '0' )
							.addClass( 'ok' );
					} else {
						const pct =
							d.remaining > 0
								? Math.round(
										( totalDeleted /
											( totalDeleted + d.remaining ) ) *
											100
								  )
								: 100;
						showProgress(
							sprintf(
								// translators: %1$s: record type, such as Donors; %2$d: records deleted so far; %3$d: records left.
								__(
									'Deleting %1$s… Deleted: %2$d. Remaining: %3$d.',
									'shelterkit-donations'
								),
								label,
								totalDeleted,
								d.remaining
							),
							pct
						);
						nextBatch();
					}
				} )
				.fail( function () {
					showProgress(
						sprintf(
							// translators: %s: record type, such as Donors.
							__(
								'Request failed while deleting %s.',
								'shelterkit-donations'
							),
							label
						),
						0
					);
					disableButtons( false );
				} );
		}

		showProgress(
			// translators: %s: record type, such as Donors.
			sprintf( __( 'Deleting %s…', 'shelterkit-donations' ), label ),
			0
		);
		nextBatch();
	}

	// ── Reset Sync Flags ────────────────────────────────────────

	$( '#sd-reset-sync-flags' ).on( 'click', function () {
		if (
			! confirm(
				__(
					'Reset sync flags on all WooCommerce orders? This allows them to be re-processed by Legacy Order Sync.',
					'shelterkit-donations'
				)
			)
		) {
			return;
		}

		const $btn = $( this ).prop( 'disabled', true );

		$.ajax( {
			url: config.ajaxUrl,
			type: 'POST',
			data: {
				action: 'skdon_legacy_sync_reset',
				nonce: config.nonce,
			},
		} )
			.done( function ( response ) {
				$btn.prop( 'disabled', false );
				$results
					.empty()
					.append(
						response.success
							? notice( 'success', response.data.message )
							: notice( 'error', errorMessage( response ) )
					);
			} )
			.fail( function () {
				$btn.prop( 'disabled', false );
				requestFailed();
			} );
	} );

	// ── Repair records merged by Legacy Order Sync (#40) ────────

	$( '#sd-repair-merges' ).on( 'click', function () {
		const $btn = $( this ).prop( 'disabled', true );
		post( 'skdon_integrity_repair_merges' )
			.done( function ( response ) {
				const data = response && response.data ? response.data : {};
				const message = response.success
					? data.message
					: errorMessage( response );
				const failed = ( data.failed || [] ).join( '; ' );
				$results
					.empty()
					.append(
						notice(
							response.success && ! failed ? 'success' : 'error',
							message + ( failed ? ' ' + failed : '' )
						)
					);
				if ( response.success && ! failed ) {
					window.setTimeout( function () {
						window.location.reload();
					}, 1500 );
				} else {
					$btn.prop( 'disabled', false );
				}
			} )
			.fail( function () {
				$btn.prop( 'disabled', false );
				requestFailed();
			} );
	} );

	// ── Refunds (#34) ───────────────────────────────────────────

	function showResult( response, reload ) {
		const message = response.success
			? response.data.message
			: errorMessage( response );
		$results
			.empty()
			.append(
				notice( response.success ? 'success' : 'error', message )
			);
		if ( response.success && reload ) {
			window.setTimeout( function () {
				window.location.reload();
			}, 1500 );
		}
		return response.success;
	}

	$( '.sd-assign-refund' ).on( 'click', function () {
		const $btn = $( this ).prop( 'disabled', true );
		post( 'skdon_integrity_assign_refund', {
			order_id: $btn.data( 'order' ),
			refund_id: $btn.data( 'refund' ),
			record: $btn.closest( 'tr' ).find( '.sd-refund-record' ).val(),
		} )
			.done( function ( response ) {
				if ( ! showResult( response, true ) ) {
					$btn.prop( 'disabled', false );
				}
			} )
			.fail( function () {
				$btn.prop( 'disabled', false );
				requestFailed();
			} );
	} );

	$( '#sd-apply-refunds' ).on( 'click', function () {
		const $btn = $( this ).prop( 'disabled', true );
		post( 'skdon_integrity_apply_refunds' )
			.done( function ( response ) {
				showResult( response, false );
				$btn.prop( 'disabled', false );
			} )
			.fail( function () {
				$btn.prop( 'disabled', false );
				requestFailed();
			} );
	} );

	$( '#sd-void-orphans' ).on( 'click', function () {
		const $btn = $( this ).prop( 'disabled', true );
		post( 'skdon_integrity_void_orphans' )
			.done( function ( response ) {
				if ( ! showResult( response, true ) ) {
					$btn.prop( 'disabled', false );
				}
			} )
			.fail( function () {
				$btn.prop( 'disabled', false );
				requestFailed();
			} );
	} );

	$( '#sd-correct-levels' ).on( 'click', function () {
		const $btn = $( this ).prop( 'disabled', true );
		post( 'skdon_integrity_correct_levels' )
			.done( function ( response ) {
				if ( ! showResult( response, true ) ) {
					$btn.prop( 'disabled', false );
				}
			} )
			.fail( function () {
				$btn.prop( 'disabled', false );
				requestFailed();
			} );
	} );

	// ── Recalculate Donors ──────────────────────────────────────

	$( '#sd-recalc-btn' ).on( 'click', function () {
		disableButtons( true );
		let totalUpdated = 0;
		let totalProcessed = 0;
		let runId = '';

		function nextBatch( offset ) {
			post( 'skdon_integrity_recalc_donors', {
				offset,
				run_id: runId,
			} )
				.done( function ( response ) {
					if ( ! response.success ) {
						showProgress(
							sprintf(
								// translators: %s: the error message.
								__( 'Error: %s', 'shelterkit-donations' ),
								errorMessage( response )
							),
							0
						);
						disableButtons( false );
						return;
					}

					const d = response.data;
					runId = d.run_id || runId;
					totalProcessed += d.processed;
					totalUpdated += d.updated;

					const pct =
						d.total > 0
							? Math.round( ( d.offset / d.total ) * 100 )
							: 100;
					showProgress(
						sprintf(
							// translators: %1$d: donors recalculated so far; %2$d: total donors; %3$d: donors whose totals changed so far.
							__(
								'Recalculating donors… %1$d of %2$d. Changed: %3$d.',
								'shelterkit-donations'
							),
							d.offset,
							d.total,
							totalUpdated
						),
						pct
					);

					if ( d.done ) {
						showProgress(
							sprintf(
								// translators: %1$d: number of donors recalculated; %2$d: number of donors whose totals changed.
								__(
									'Complete! Donors recalculated: %1$d. Changed: %2$d.',
									'shelterkit-donations'
								),
								totalProcessed,
								totalUpdated
							),
							100
						);
						disableButtons( false );
					} else {
						nextBatch( d.offset );
					}
				} )
				.fail( function () {
					showProgress(
						__(
							'Request failed while recalculating donors.',
							'shelterkit-donations'
						),
						0
					);
					disableButtons( false );
				} );
		}

		showProgress(
			__( 'Recalculating donors…', 'shelterkit-donations' ),
			0
		);
		nextBatch( 0 );
	} );

	// ── Utils ───────────────────────────────────────────────────

	function escHtml( str ) {
		const div = document.createElement( 'div' );
		div.appendChild( document.createTextNode( str ) );
		return div.innerHTML;
	}
} )( jQuery );
