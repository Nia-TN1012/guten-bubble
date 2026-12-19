import type { ReactNode } from 'react';

/**
 * Base URL of character icon images used by ver. 1.0.x and earlier (relative to the site root).
 * Still used when the URL set on the settings page is not available, and by the deprecated save
 * of ver. 0.8.1 - 0.9.0 (whose markup always has this URL).
 */
export const DEFAULT_ICON_BASE_URL = '/wp-content/uploads/guten-bubble/img/';

/**
 * Returns the base URL of character icon images set on the settings page (with a trailing slash),
 * or DEFAULT_ICON_BASE_URL if it is not passed from PHP (see GutenBubble::enqueue_block_editor_assets()).
 */
export function getIconBaseUrl(): string {
	return window.gutenBubble?.iconBaseUrl || DEFAULT_ICON_BASE_URL;
}

export interface BubbleOptions {
	content: ReactNode;
	charaIcon: string;
	charaAlign: string;
	charaName: ReactNode;
	themeColor: string;
	tailType: string;
	/** CSS font size of the bubble text, or undefined to use the theme default. */
	fontSize: string | undefined;
	effectShadow: boolean;
	effectNega: boolean;
	effectCharaRadius: string;
	effectBubbleRadius: string;
	animation: string;
	/** Base URL of the icon image (with a trailing slash). Defaults to DEFAULT_ICON_BASE_URL. */
	iconBaseUrl?: string;
	/**
	 * The whole `src` of the icon image, overriding `iconBaseUrl` + `charaIcon`.
	 * Used by the deprecation that reproduces the `src` stored in the post.
	 */
	iconSrc?: string;
	/**
	 * Transforms the props of the root element.
	 * save() passes useBlockProps.save to add the generated block class name.
	 */
	getRootProps?: ( props: Record< string, unknown > ) => Record< string, unknown >;
}

/**
 * Renders the speech bubble markup.
 *
 * This is a plain function (not a component) on purpose: save() must return the
 * root <div> element itself, because WordPress applies the
 * `blocks.getSaveContent.extraProps` filters (e.g. the generated class name for
 * API version 1) to the props of the returned element.
 *
 * IMPORTANT: The output is compared with the saved post content by the block
 * validator. Class strings (including their leading spaces), element order and
 * attribute order must stay identical to renderGutenBubble() in
 * legacy/block_guten-bubble.js, otherwise existing blocks become invalid.
 * Since ver. 1.1.0 only the `src` of the icon image may differ (the URL set on
 * the settings page); with DEFAULT_ICON_BASE_URL the output is identical.
 * (Covered by __tests__/compatibility.test.ts.)
 */
export function renderBubble( {
	content,
	charaIcon,
	charaAlign,
	charaName,
	themeColor,
	tailType,
	fontSize,
	effectShadow,
	effectNega,
	effectCharaRadius,
	effectBubbleRadius,
	animation,
	iconBaseUrl = DEFAULT_ICON_BASE_URL,
	iconSrc,
	getRootProps = ( props ) => props,
}: BubbleOptions ) {
	let charaIconClass = '';
	let tailClass = 'bubble-' + charaAlign + ' tail-' + tailType + '-' + charaAlign;
	let contentClass = 'content';
	if ( themeColor !== 'default' ) {
		tailClass += ' theme-color-' + themeColor;
		contentClass += ' theme-color-' + themeColor;
	}
	if ( effectShadow ) {
		charaIconClass += ' shadow';
		tailClass += ' shadow';
		contentClass += ' shadow';
	}
	if ( effectNega ) {
		charaIconClass += ' nega';
	}
	if ( effectCharaRadius !== 'square' ) {
		charaIconClass += ' ' + effectCharaRadius;
	}
	if ( effectBubbleRadius !== 'square' ) {
		contentClass += ' ' + effectBubbleRadius;
	}
	if ( animation !== 'none' ) {
		charaIconClass += ' ' + animation;
		tailClass += ' ' + animation;
		contentClass += ' ' + animation;
	}

	const rootProps = getRootProps( {
		className: 'cn-gutenbubble',
		'data-theme-color': themeColor,
		'data-chara-align': charaAlign,
		'data-tail': tailType,
		'data-animation': animation,
	} );

	return (
		<div { ...rootProps }>
			<div className={ 'chara-' + charaAlign }>
				<div className="chara-icon">
					<img
						className={ charaIconClass }
						src={ iconSrc ?? iconBaseUrl + charaIcon }
						alt={ charaIcon }
					/>
				</div>
				<div className="chara-name">{ charaName }</div>
			</div>
			<div className={ tailClass }>
				<div
					className={ contentClass }
					style={ fontSize !== undefined ? { fontSize } : undefined }
				>
					{ content }
				</div>
			</div>
		</div>
	);
}

/** Resolves the icon file path from the preset and custom attributes. */
export function resolveCharaIcon( preset: string, custom: string ): string {
	return preset !== 'custom' ? preset : custom;
}
