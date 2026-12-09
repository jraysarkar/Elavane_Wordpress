/*
 * Product page: guide the customer through the options on the page instead of
 * WooCommerce's browser pop-up ("Please select some product options…").
 *
 * Tapping Add to cart or Buy now before choosing points at the first missing
 * option ("Please select a colour"), scrolls to it and, once chosen, moves on
 * to the next one ("Please select a size"). A combination that is sold out
 * gets its own line under the last option.
 */
( function () {
	'use strict';

	function rows( form ) {
		return Array.prototype.slice.call( form.querySelectorAll( '.variations tr' ) ).filter( function ( row ) {
			return row.querySelector( 'select' );
		} );
	}

	function labelOf( row ) {
		var label = row.querySelector( 'th label, .label label' );
		return ( label ? label.textContent : '' ).trim().toLowerCase() || 'an option';
	}

	function clear( form ) {
		form.querySelectorAll( '.elvane-option-hint' ).forEach( function ( hint ) {
			hint.remove();
		} );
		form.querySelectorAll( '.elvane-option-needed' ).forEach( function ( row ) {
			row.classList.remove( 'elvane-option-needed' );
		} );
	}

	function show( row, text, scroll ) {
		var cell = row.querySelector( 'td' ) || row;
		var hint = document.createElement( 'p' );
		hint.className = 'elvane-option-hint';
		hint.setAttribute( 'role', 'alert' );
		hint.textContent = text;
		var swatches = cell.querySelector( '.variable-items-wrapper' );
		if ( swatches ) {
			swatches.insertAdjacentElement( 'afterend', hint ); // Above the "Clear" link.
		} else {
			cell.appendChild( hint );
		}
		row.classList.add( 'elvane-option-needed' );
		if ( scroll ) {
			row.scrollIntoView( { behavior: 'smooth', block: 'center' } );
		}
	}

	// Returns true when a hint was shown (the purchase must wait). The
	// sold-out line is only for a tap: right after a choice WooCommerce is
	// still updating the button.
	function guide( form, scroll, missingOnly ) {
		clear( form );
		var list = rows( form );
		if ( ! list.length ) {
			return false;
		}
		for ( var i = 0; i < list.length; i++ ) {
			if ( ! list[ i ].querySelector( 'select' ).value ) {
				var name = labelOf( list[ i ] );
				show( list[ i ], 'Please select a ' + ( 'colour' === name || 'color' === name ? 'colour' : name ), scroll );
				return true;
			}
		}
		var button = form.querySelector( '.single_add_to_cart_button' );
		if ( ! missingOnly && button && button.classList.contains( 'disabled' ) ) {
			show( list[ list.length - 1 ], 'This combination is sold out. Please choose another ' + labelOf( list[ list.length - 1 ] ) + '.', scroll );
			return true;
		}
		return false;
	}

	// Capture phase: runs before WooCommerce's own click handler and its pop-up.
	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest && event.target.closest( '.single_add_to_cart_button' );
		var form = button && button.closest( 'form.variations_form' );
		if ( ! form || ! button.classList.contains( 'disabled' ) ) {
			return;
		}
		event.preventDefault();
		event.stopImmediatePropagation();
		form.setAttribute( 'data-elvane-guiding', '1' );
		guide( form, true );
	}, true );

	// After each choice, move the hint on to the next missing option.
	if ( window.jQuery ) {
		window.jQuery( document.body ).on( 'woocommerce_variation_has_changed', 'form.variations_form', function () {
			if ( this.hasAttribute( 'data-elvane-guiding' ) && ! guide( this, false, true ) ) {
				this.removeAttribute( 'data-elvane-guiding' );
			}
		} );
	}
} )();
