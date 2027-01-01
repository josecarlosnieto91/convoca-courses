/**
 * Ajustes del certificado: «Elegir logo» abre la biblioteca de medios (courses#124).
 */
( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		var boton = document.getElementById( 'convoca-cert-logo-elegir' );
		var campo = document.getElementById( 'convoca-cert-logo' );

		if ( ! boton || ! campo ) {
			return;
		}

		boton.addEventListener( 'click', function ( evento ) {
			evento.preventDefault();

			if ( ! window.wp || ! window.wp.media ) {
				return;
			}

			var marco = window.wp.media( {
				multiple: false,
				library: { type: [ 'image/png', 'image/jpeg' ] },
			} );

			marco.on( 'select', function () {
				var seleccion = marco.state().get( 'selection' ).first();

				if ( seleccion ) {
					campo.value = seleccion.toJSON().id;
				}
			} );

			marco.open();
		} );
	} );
}() );
