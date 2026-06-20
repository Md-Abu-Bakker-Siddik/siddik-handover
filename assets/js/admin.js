/**
 * Siddik Handover — admin settings scripts.
 */
( function ( $ ) {
	'use strict';

	var i18n = wp.i18n;

	$( function () {
		var frame;

		$( '.sh-upload-logo' ).on( 'click', function ( e ) {
			e.preventDefault();

			if ( frame ) {
				frame.open();
				return;
			}

			frame = wp.media( {
				title: i18n.__( 'Select Login Logo', 'siddik-handover' ),
				button: { text: i18n.__( 'Use this logo', 'siddik-handover' ) },
				multiple: false,
				library: { type: 'image' },
			} );

			frame.on( 'select', function () {
				var attachment = frame.state().get( 'selection' ).first().toJSON();
				$( '.sh-logo-url' ).val( attachment.url );
			} );

			frame.open();
		} );

		$( '.sh-remove-logo' ).on( 'click', function ( e ) {
			e.preventDefault();
			$( '.sh-logo-url' ).val( '' );
			$( '.sh-logo-preview' ).remove();
		} );
	} );
}( jQuery ) );
