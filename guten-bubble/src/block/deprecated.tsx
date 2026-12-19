import type { BlockDeprecation } from '@wordpress/blocks';
import type { ReactNode } from 'react';
import { attributes, attributesV1 } from './attributes';
import { renderBubble, resolveCharaIcon } from './render';
import type { GutenBubbleAttributes, GutenBubbleV1Attributes } from './types';

/** Attributes of the deprecation that reproduces the stored `src` of the icon image. */
type AnyIconSrcAttributes = GutenBubbleAttributes & { chara_icon_src?: string };

/**
 * Markup whose icon image `src` differs from the current URL of the character icon folder:
 * - saved by ver. 0.9.1 - 1.0.x or the legacy block (`/wp-content/uploads/guten-bubble/img/`),
 *   when another URL is set on the settings page;
 * - saved by ver. 1.1.0 or later with a URL that was set on the settings page before.
 *
 * The URLs set before are unknown, so this reproduces the stored `src` as is. Apart from the
 * `src`, the markup is the same as the current save(). migrate() drops the stored `src`, so the
 * block is saved with the current URL next time.
 */
const anyIconSrc: BlockDeprecation< GutenBubbleAttributes, AnyIconSrcAttributes > = {
	// Also covers markup saved by the legacy block (API version 1). The generated class name is
	// added to the root element without useBlockProps.save(), which gives the same markup as the
	// current save() with API version 3.
	apiVersion: 1,
	attributes: {
		...attributes,
		// Defined only here; the attributes of the current block do not change.
		chara_icon_src: {
			type: 'string',
			source: 'attribute',
			attribute: 'src',
			selector: 'img',
		},
	},
	migrate( attributes ) {
		const migrated = { ...attributes };
		delete migrated.chara_icon_src;
		return migrated;
	},
	save( { attributes: deprecatedAttributes } ) {
		return renderBubble( {
			content: deprecatedAttributes.content as ReactNode,
			charaIcon: resolveCharaIcon( deprecatedAttributes.chara_icon_preset, deprecatedAttributes.chara_icon_custom ),
			charaAlign: deprecatedAttributes.chara_align,
			charaName: deprecatedAttributes.chara_name as ReactNode,
			themeColor: deprecatedAttributes.theme_color,
			tailType: deprecatedAttributes.tail_type,
			fontSize: deprecatedAttributes.content_fontsize_v2 ?? undefined,
			effectShadow: deprecatedAttributes.effect_shadow,
			effectNega: deprecatedAttributes.effect_nega,
			effectCharaRadius: deprecatedAttributes.effect_chara_radius,
			effectBubbleRadius: deprecatedAttributes.effect_bubble_radius,
			animation: deprecatedAttributes.animation,
			iconSrc: deprecatedAttributes.chara_icon_src,
		} );
	},
};

/**
 * ver. 0.8.1 to ver. 0.9.0: `content_fontsize` (number, px) was upgraded to
 * `content_fontsize_v2` (CSS size string) in ver. 0.9.1.
 */
const v1: BlockDeprecation< GutenBubbleAttributes, GutenBubbleV1Attributes > = {
	// Saved by the legacy block (API version 1), whose root element gets the
	// generated class name without useBlockProps.save(). Without this, the entry
	// would inherit API version 3 from the block type.
	apiVersion: 1,
	attributes: attributesV1,
	migrate( attributes ) {
		const { content_fontsize: contentFontSize, ...rest } = attributes;
		return {
			...rest,
			content_fontsize_v2:
				contentFontSize !== undefined && contentFontSize > 0 ? contentFontSize + 'px' : undefined,
		};
	},
	// The markup of these versions always has DEFAULT_ICON_BASE_URL, which is the default of renderBubble().
	save( { attributes } ) {
		const contentFontSize = attributes.content_fontsize;
		return renderBubble( {
			content: attributes.content as ReactNode,
			charaIcon: resolveCharaIcon( attributes.chara_icon_preset, attributes.chara_icon_custom ),
			charaAlign: attributes.chara_align,
			charaName: attributes.chara_name as ReactNode,
			themeColor: attributes.theme_color,
			tailType: attributes.tail_type,
			fontSize: contentFontSize !== undefined && contentFontSize > 0 ? contentFontSize + 'px' : undefined,
			effectShadow: attributes.effect_shadow,
			effectNega: attributes.effect_nega,
			effectCharaRadius: attributes.effect_chara_radius,
			effectBubbleRadius: attributes.effect_bubble_radius,
			animation: attributes.animation,
		} );
	},
};

// Newest first, as recommended by the Block API.
const deprecated = [ anyIconSrc, v1 ] as unknown as BlockDeprecation< GutenBubbleAttributes >[];

export default deprecated;
