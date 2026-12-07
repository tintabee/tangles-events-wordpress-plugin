/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n';
import { PanelBody, TextControl, ToggleControl } from '@wordpress/components';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';

const API_URL = 'https://api.tanglesevents.com/api/directory/entry/';

/**
 * Look up the community for a 9 character public key and record its name, or
 * the reason it could not be used, in the block attributes.
 *
 * @param {string}   publicKey     The community's public directory key.
 * @param {Function} setAttributes Block attribute setter.
 */
function validateKey( publicKey, setAttributes ) {
	// Printed by tanglesevents_block_init() before this script.
	const siteUrl = window.tanglesEventsEditor?.siteUrl ?? '';
	const url = `${ API_URL }${ encodeURIComponent(
		publicKey
	) }/?site=${ encodeURIComponent( siteUrl ) }`;
	fetch( url, { method: 'GET' } )
		.then( ( response ) => {
			if ( response.ok ) {
				return response.json().then( ( result ) => {
					setAttributes( { title: result.name, status: '' } );
				} );
			}
			if ( response.status === 404 ) {
				setAttributes( {
					title: '',
					status: __( 'Invalid community key', 'tangles-events' ),
				} );
			} else if ( response.status === 403 ) {
				setAttributes( {
					title: '',
					status: __(
						'This key is already linked to a different site',
						'tangles-events'
					),
				} );
			} else {
				setAttributes( {
					status: __( 'Error fetching community', 'tangles-events' ),
				} );
			}
		} )
		.catch( () => {
			setAttributes( {
				status: __( 'Error fetching community', 'tangles-events' ),
			} );
		} );
}

/**
 * The block's editor view: a key field, plus the community name and any status message.
 *
 * @param {Object}   props               Properties passed to the function.
 * @param {Object}   props.attributes    Available block attributes.
 * @param {Function} props.setAttributes Function that updates individual attributes.
 * @return {Element} Element to render.
 */
export default function Edit( { attributes, setAttributes } ) {
	const blockProps = useBlockProps();
	return (
		<div { ...blockProps }>
			<InspectorControls>
				<PanelBody title={ __( 'Descriptions', 'tangles-events' ) }>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Show in the calendar', 'tangles-events' ) }
						help={ __(
							'Show a short description under each event in the calendar.',
							'tangles-events'
						) }
						checked={ attributes.show_description ?? true }
						onChange={ ( val ) =>
							setAttributes( { show_description: val } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Show on the event page', 'tangles-events' ) }
						help={ __(
							'Show the full description when a visitor opens an event.',
							'tangles-events'
						) }
						checked={ attributes.show_event_description ?? true }
						onChange={ ( val ) =>
							setAttributes( { show_event_description: val } )
						}
					/>
				</PanelBody>
				<PanelBody title={ __( 'Sign-up', 'tangles-events' ) }>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Show the sign-up button', 'tangles-events' ) }
						help={ __(
							'Show a button on the event page that takes visitors to Tangles Events to sign up, when the event allows it.',
							'tangles-events'
						) }
						checked={ attributes.show_signup ?? true }
						onChange={ ( val ) =>
							setAttributes( { show_signup: val } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<h3>{ attributes.title }</h3>
			<TextControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __( 'Public Key', 'tangles-events' ) }
				help={ __(
					'Enter the public directory key for a Tangles Events community',
					'tangles-events'
				) }
				value={ attributes.public_key ?? '' }
				onChange={ ( val ) => {
					setAttributes( { public_key: val } );
					if ( val.length === 9 ) {
						validateKey( val, setAttributes );
					}
				} }
			/>
			<small>{ attributes.status }</small>
		</div>
	);
}
