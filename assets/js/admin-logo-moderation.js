/**
 * Logo Moderation Admin JavaScript
 *
 * @since 1.0.0
 */

( function ( $ ) {
	'use strict';

	const LogoModeration = {
		/**
		 * Initialize the module.
		 */
		init() {
			this.bindEvents();
		},

		/**
		 * Bind event handlers.
		 */
		bindEvents() {
			// Approve button click.
			$( document ).on(
				'click',
				'.sd-approve-btn',
				this.handleApprove.bind( this )
			);

			// Reject button click - open modal.
			$( document ).on(
				'click',
				'.sd-reject-btn',
				this.openRejectModal.bind( this )
			);

			// Modal cancel.
			$( document ).on(
				'click',
				'.sd-modal-cancel',
				this.closeModal.bind( this )
			);

			// Modal confirm rejection.
			$( document ).on(
				'click',
				'.sd-modal-confirm',
				this.handleReject.bind( this )
			);

			// Close modal on background click.
			$( document ).on( 'click', '.sd-modal', function ( e ) {
				if ( $( e.target ).hasClass( 'sd-modal' ) ) {
					LogoModeration.closeModal();
				}
			} );

			// Close modal on escape key.
			$( document ).on( 'keydown', function ( e ) {
				if (
					e.key === 'Escape' &&
					$( '#sd-reject-modal' ).is( ':visible' )
				) {
					LogoModeration.closeModal();
				}
			} );

			// Select all checkbox.
			$( '#cb-select-all-1, #cb-select-all-2' ).on(
				'change',
				function () {
					$( 'input[name="membership_ids[]"]' ).prop(
						'checked',
						$( this ).prop( 'checked' )
					);
				}
			);
		},

		/**
		 * Handle approve button click.
		 *
		 * @param {Event} e Click event.
		 */
		handleApprove( e ) {
			e.preventDefault();

			const $btn = $( e.currentTarget );

			if ( $btn.hasClass( 'disabled' ) ) {
				return;
			}

			const $card = $btn.closest( '.sd-logo-card' );
			const membershipId = $btn.data( 'id' );

			// Show loading state.
			$btn.addClass( 'disabled' ).text( skdonLogoMod.approving );

			$.ajax( {
				url: skdonLogoMod.ajaxUrl,
				type: 'POST',
				data: {
					action: 'skdon_approve_logo',
					nonce: skdonLogoMod.nonce,
					membership_id: membershipId,
				},
				success( response ) {
					if ( response.success ) {
						// Show success and fade out card.
						$card.addClass( 'sd-card-approved' );
						$btn.text( skdonLogoMod.approved );

						setTimeout( function () {
							$card.fadeOut( 300, function () {
								$card.remove();
								LogoModeration.checkEmptyState();
							} );
						}, 500 );
					} else {
						alert( response.data.message || skdonLogoMod.error );
						$btn.removeClass( 'disabled' ).html(
							'<span class="dashicons dashicons-yes"></span> Approve'
						);
					}
				},
				error() {
					alert( skdonLogoMod.error );
					$btn.removeClass( 'disabled' ).html(
						'<span class="dashicons dashicons-yes"></span> Approve'
					);
				},
			} );
		},

		/**
		 * Open the rejection modal.
		 *
		 * @param {Event} e Click event.
		 */
		openRejectModal( e ) {
			e.preventDefault();

			const membershipId = $( e.currentTarget ).data( 'id' );

			// Reset modal.
			$( '#sd-reject-reason' ).val( '' );
			$( '#sd-reject-notes' ).val( '' );
			$( '#sd-reject-membership-id' ).val( membershipId );

			// Show modal.
			$( '#sd-reject-modal' ).fadeIn( 200 );
			$( '#sd-reject-reason' ).focus();
		},

		/**
		 * Close the rejection modal.
		 */
		closeModal() {
			$( '#sd-reject-modal' ).fadeOut( 200 );
		},

		/**
		 * Handle rejection confirmation.
		 */
		handleReject() {
			const reason = $( '#sd-reject-reason' ).val();

			if ( ! reason ) {
				alert( skdonLogoMod.selectReason );
				$( '#sd-reject-reason' ).focus();
				return;
			}

			const membershipId = $( '#sd-reject-membership-id' ).val();
			const notes = $( '#sd-reject-notes' ).val();

			const $confirmBtn = $( '.sd-modal-confirm' );
			$confirmBtn.addClass( 'disabled' ).text( skdonLogoMod.rejecting );

			$.ajax( {
				url: skdonLogoMod.ajaxUrl,
				type: 'POST',
				data: {
					action: 'skdon_reject_logo',
					nonce: skdonLogoMod.nonce,
					membership_id: membershipId,
					reason,
					notes,
				},
				success( response ) {
					if ( response.success ) {
						LogoModeration.closeModal();

						// Find and update the card.
						const $card = $(
							'.sd-logo-card[data-membership-id="' +
								membershipId +
								'"]'
						);

						setTimeout( function () {
							$card.fadeOut( 300, function () {
								$card.remove();
								LogoModeration.checkEmptyState();
							} );
						}, 300 );
					} else {
						alert( response.data.message || skdonLogoMod.error );
					}

					$confirmBtn
						.removeClass( 'disabled' )
						.text( skdonLogoMod.rejectLogo );
				},
				error() {
					alert( skdonLogoMod.error );
					$confirmBtn
						.removeClass( 'disabled' )
						.text( skdonLogoMod.rejectLogo );
				},
			} );
		},

		/**
		 * Check if grid is empty and show empty state.
		 */
		checkEmptyState() {
			if ( $( '.sd-logo-card' ).length === 0 ) {
				$( '.sd-logo-grid' ).replaceWith(
					'<div class="sd-empty-state">' +
						'<span class="dashicons dashicons-yes-alt"></span>' +
						'<p>No logos pending review. Great job!</p>' +
						'</div>'
				);

				// Hide bulk actions.
				$( '.tablenav.top' ).hide();
			}
		},
	};

	// Initialize on document ready.
	$( document ).ready( function () {
		LogoModeration.init();
	} );
} )( jQuery );
