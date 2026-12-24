( function () {
	function show( form, text, ok ) {
		var message = form.querySelector( '.smarto-email-form-message' );
		if ( ! message ) {
			return;
		}
		message.textContent = text;
		message.classList.toggle( 'is-good', ok );
		message.classList.toggle( 'is-bad', ! ok );
	}

	document.addEventListener( 'submit', function ( event ) {
		var form = event.target;
		if ( ! form.classList || ! form.classList.contains( 'smarto-email-form' ) || ! form.dataset.endpoint || ! window.fetch ) {
			return;
		}
		if ( form.dataset.plain ) {
			return;
		}
		event.preventDefault();
		if ( form.classList.contains( 'is-busy' ) ) {
			return;
		}
		form.classList.add( 'is-busy' );

		window
			.fetch( form.dataset.endpoint, {
				method: 'POST',
				credentials: 'omit',
				headers: { Accept: 'application/json' },
				body: new URLSearchParams( new FormData( form ) ),
			} )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( result ) {
				if ( ! result || typeof result.message !== 'string' ) {
					throw new Error( 'unexpected answer' );
				}
				form.classList.remove( 'is-busy' );
				show( form, result.message, !! result.ok );
				if ( result.ok ) {
					form.reset();
				}
			} )
			.catch( function () {
				// The page itself takes the form when the request cannot be made.
				form.dataset.plain = '1';
				form.classList.remove( 'is-busy' );
				form.submit();
			} );
	} );
} )();
