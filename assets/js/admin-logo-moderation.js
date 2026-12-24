/**
 * Logo Moderation Admin JavaScript
 *
 * @since 1.0.0
 */

( function ( $ ) {
	'use strict';

	const LogoModeration = {
		/**
		 * The Reject button that opened the dialog, to return focus to (#174).
		 *
		 * @type {jQuery|null}
		 */
		$opener: null,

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

			// Close modal on background click. The dialog's content fills it,
			// so a click on the dialog itself is a click on its backdrop.
			$( document ).on( 'click', '.sd-modal', function ( e ) {
				if ( $( e.target ).hasClass( 'sd-modal' ) ) {
					LogoModeration.closeModal();
				}
			} );

			// The browser closes the dialog on Escape. However it closes,
			// focus goes back to the Reject button that opened it.
			$( '#sd-reject-modal' ).on(
				'close',
				this.restoreFocus.bind( this )
			);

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
			// The button's own label, translated and with or without its icon.
			const label = $btn.html();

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
							LogoModeration.removeCard( $card );
						}, 500 );
					} else {
						alert( response.data.message || skdonLogoMod.error );
						$btn.removeClass( 'disabled' ).html( label );
					}
				},
				error() {
					alert( skdonLogoMod.error );
					$btn.removeClass( 'disabled' ).html( label );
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

			const dialog = document.getElementById( 'sd-reject-modal' );
			if ( dialog.open ) {
				return;
			}

			this.$opener = $( e.currentTarget );
			const membershipId = this.$opener.data( 'id' );

			// Reset modal.
			$( '#sd-reject-reason' ).val( '' );
			$( '#sd-reject-notes' ).val( '' );
			$( '#sd-reject-membership-id' ).val( membershipId );

			// A modal dialog: the browser keeps focus inside it, tells
			// screen readers it opened, and closes it on Escape (#174).
			dialog.showModal();
			$( '#sd-reject-reason' ).trigger( 'focus' );
		},

		/**
		 * Close the rejection modal.
		 */
		closeModal() {
			const dialog = document.getElementById( 'sd-reject-modal' );
			if ( dialog.open ) {
				dialog.close();
			}
		},

		/**
		 * Return focus to the Reject button that opened the dialog, if it's
		 * still on the page. Safari doesn't focus a button on a click, so the
		 * browser's own return can't be relied on.
		 */
		restoreFocus() {
			const $opener = this.$opener;
			this.$opener = null;

			if (
				$opener &&
				$opener.length &&
				document.contains( $opener[ 0 ] )
			) {
				$opener.trigger( 'focus' );
			}
		},

		/**
		 * Handle rejection confirmation.
		 */
		handleReject() {
			const $confirmBtn = $( '.sd-modal-confirm' );

			// Already sending: a second click would reject twice.
			if ( $confirmBtn.hasClass( 'disabled' ) ) {
				return;
			}

			const reason = $( '#sd-reject-reason' ).val();

			if ( ! reason ) {
				alert( skdonLogoMod.selectReason );
				$( '#sd-reject-reason' ).focus();
				return;
			}

			const membershipId = $( '#sd-reject-membership-id' ).val();
			const notes = $( '#sd-reject-notes' ).val();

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
						// Focus goes back to the card's Reject button, and
						// moves on once the card is gone.
						LogoModeration.closeModal();

						// Find and update the card.
						const $card = $(
							'.sd-logo-card[data-membership-id="' +
								membershipId +
								'"]'
						);

						setTimeout( function () {
							LogoModeration.removeCard( $card );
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
		 * Fade a decided card out and remove it. If focus was in the card, it
		 * moves to the next card's first button, else the previous card's,
		 * else the empty state, instead of the top of the page (#174).
		 *
		 * @param {jQuery} $card The card.
		 */
		removeCard( $card ) {
			$card.addClass( 'sd-card-removing' );

			$card.fadeOut( 300, function () {
				// Hiding the card drops focus from it to the page itself.
				const doc = $card[ 0 ].ownerDocument;
				const active = doc.activeElement;
				const hadFocus =
					! active ||
					active === doc.body ||
					$card[ 0 ].contains( active );

				const others = '.sd-logo-card:not(.sd-card-removing)';
				let $next = $card.nextAll( others ).first();
				if ( ! $next.length ) {
					$next = $card.prevAll( others ).first();
				}

				$card.remove();
				const $empty = LogoModeration.checkEmptyState();

				if ( hadFocus ) {
					(
						$empty ||
						$next.find( '.sd-logo-actions .button' ).first()
					).trigger( 'focus' );
				}
			} );
		},

		/**
		 * Check if grid is empty and show empty state.
		 *
		 * @return {jQuery|null} The empty state, if the last card is gone.
		 */
		checkEmptyState() {
			if ( $( '.sd-logo-card' ).length !== 0 ) {
				return null;
			}

			// The same message the page prints for an empty list.
			const pending =
				'pending' === $( 'input[name="status_filter"]' ).val();
			const $empty = $(
				'<div class="sd-empty-state" tabindex="-1"><span class="dashicons" aria-hidden="true"></span><p></p></div>'
			);
			$empty
				.find( '.dashicons' )
				.addClass(
					pending ? 'dashicons-yes-alt' : 'dashicons-format-image'
				);
			$empty
				.find( 'p' )
				.text(
					pending
						? skdonLogoMod.nonePending
						: skdonLogoMod.noneForStatus
				);
			$( '.sd-logo-grid' ).replaceWith( $empty );

			// Hide bulk actions.
			$( '.tablenav.top' ).hide();

			return $empty;
		},
	};

	// Initialize on document ready.
	$( document ).ready( function () {
		LogoModeration.init();
	} );
} )( jQuery );
