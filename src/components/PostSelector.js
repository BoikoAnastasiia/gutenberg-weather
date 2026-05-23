import { useState } from '@wordpress/element';
import { ComboboxControl } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { __ } from '@wordpress/i18n';

export default function PostSelector( { label, value, onChange } ) {
    const [ inputValue, setInputValue ] = useState( '' );

    const posts = useSelect(
        ( select ) => {
            return select( 'core' ).getEntityRecords( 'postType', 'post', {
                per_page: 20,
                search: inputValue,
                _fields: 'id,title',
                status: 'publish',
            } );
        },
        [ inputValue ]
    );

    const options = ( posts || [] ).map( ( post ) => ( {
        value: post.id,
        label: post.title?.rendered || `Post #${ post.id }`,
    } ) );

    return (
        <ComboboxControl
            label={ label }
            value={ value || null }
            onChange={ onChange }
            options={ options }
            onFilterValueChange={ setInputValue }
            help={ __( 'Search and select a published post.', 'wp-weather-block' ) }
        />
    );
}
