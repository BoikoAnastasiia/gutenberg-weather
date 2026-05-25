import { __ } from '@wordpress/i18n';
import {
    InspectorControls,
    useBlockProps,
} from '@wordpress/block-editor';
import {
    PanelBody,
    TextControl,
    Placeholder,
    Spinner,
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import PostSelector from './components/PostSelector';
import WeatherToggles from './components/WeatherToggles';

export default function Edit( { attributes, setAttributes } ) {
    const {
        postId1, postId2,
        latitude, longitude,
    } = attributes;

    const blockProps = useBlockProps( { className: 'wp-weather-block' } );

    const [ post1, post2 ] = useSelect(
        ( select ) => {
            const store = select( 'core' );
            return [
                postId1 ? store.getEntityRecord( 'postType', 'post', postId1 ) : null,
                postId2 ? store.getEntityRecord( 'postType', 'post', postId2 ) : null,
            ];
        },
        [ postId1, postId2 ]
    );

    return (
        <>
            <InspectorControls>
                <PanelBody title={ __( 'Post Selection', 'wp-weather-block' ) } initialOpen={ true }>
                    <PostSelector
                        label={ __( 'First Post', 'wp-weather-block' ) }
                        value={ postId1 }
                        onChange={ ( val ) => setAttributes( { postId1: val } ) }
                    />
                    <PostSelector
                        label={ __( 'Second Post', 'wp-weather-block' ) }
                        value={ postId2 }
                        onChange={ ( val ) => setAttributes( { postId2: val } ) }
                    />
                </PanelBody>

                <PanelBody title={ __( 'Weather Location', 'wp-weather-block' ) } initialOpen={ true }>
                    <TextControl
                        label={ __( 'Latitude', 'wp-weather-block' ) }
                        value={ String( latitude ) }
                        type="number"
                        step="0.0001"
                        onChange={ ( val ) => setAttributes( { latitude: parseFloat( val ) } ) }
                    />
                    <TextControl
                        label={ __( 'Longitude', 'wp-weather-block' ) }
                        value={ String( longitude ) }
                        type="number"
                        step="0.0001"
                        onChange={ ( val ) => setAttributes( { longitude: parseFloat( val ) } ) }
                    />
                </PanelBody>

                <WeatherToggles attributes={ attributes } setAttributes={ setAttributes } />
            </InspectorControls>

            <div { ...blockProps }>
                { ( ! postId1 && ! postId2 ) ? (
                    <Placeholder
                        icon="admin-post"
                        label={ __( 'Weather & Posts Block', 'wp-weather-block' ) }
                        instructions={ __( 'Select two posts and set a location in the block settings panel.', 'wp-weather-block' ) }
                    />
                ) : (
                    <>
                        { postId1 && (
                            post1
                                ? <EditorPostCard post={ post1 } featured={ true } />
                                : <Spinner />
                        ) }
                        <div className="wp-weather-block__sidebar">
                            { postId2 && (
                                post2
                                    ? <EditorPostCard post={ post2 } featured={ false } />
                                    : <Spinner />
                            ) }
                            <div className="wp-weather-block__weather">
                                <div className="wp-weather-block__weather-card wp-weather-block__weather-card--editor-preview">
                                    <div className="wp-weather-block__weather-location">
                                        📍 { __( 'Weather preview — saved on frontend', 'wp-weather-block' ) }
                                    </div>
                                    <div className="wp-weather-block__weather-meta">
                                        { __( 'Lat:', 'wp-weather-block' ) } { latitude } / { __( 'Lon:', 'wp-weather-block' ) } { longitude }
                                    </div>
                                </div>
                            </div>
                        </div>
                    </>
                ) }
            </div>
        </>
    );
}

function EditorPostCard( { post, featured = false } ) {
    const title = post.title?.rendered || __( '(no title)', 'wp-weather-block' );
    const excerpt = post.excerpt?.rendered
        ? post.excerpt.rendered.replace( /<[^>]+>/g, '' ).trim().slice( 0, 120 )
        : '';
    const imgSrc = post?._embedded?.['wp:featuredmedia']?.[0]?.source_url || '';

    return (
        <article className={ `wp-weather-block__post-card${ featured ? ' wp-weather-block__post-card--featured' : '' }` }>
            { imgSrc && (
                <div className="wp-weather-block__post-card-image">
                    <img src={ imgSrc } alt={ title } loading="lazy" />
                </div>
            ) }
            <div className="wp-weather-block__post-card-body">
                <h3 className="wp-weather-block__post-card-title">{ title }</h3>
                { excerpt && <p className="wp-weather-block__post-card-excerpt">{ excerpt }</p> }
            </div>
        </article>
    );
}
