#!/usr/bin/env node
/**
 * Capture a rendered HTML/React page into TFV design IR v1.
 *
 * Requires Playwright + Chromium in the development environment:
 *   node bin/capture-design.mjs https://preview.example.com ./design.json
 *
 * This is a SOURCE ADAPTER, not a converter that can preserve every CSS/JS
 * behavior. It records unmapped dependencies for the PHP compiler to reject.
 * Nothing is sent to or written on a WordPress site.
 */
import { writeFileSync } from 'node:fs';
import { chromium } from 'playwright';

const [ , , inputUrl, output = './tfv-design-ir.json', selector = 'main' ] = process.argv;
if ( !inputUrl || !/^(https?:\/\/|file:\/\/)/i.test( inputUrl ) ) {
    console.error( 'Usage: node bin/capture-design.mjs <https://preview|file://fixture> [out.json] [root-selector]' );
    process.exit( 2 );
}
const browser = await chromium.launch( { headless: true } );
try {
    const page = await browser.newPage( { viewport: { width: 1440, height: 900 }, deviceScaleFactor: 1 } );
    await page.goto( inputUrl, { waitUntil: 'networkidle', timeout: 45000 } );
    const ir = await page.evaluate( ( rootSelector ) => {
        const root = document.querySelector( rootSelector ) || document.querySelector( 'main' ) || document.body;
        const MAX_NODES = 1200;
        let seen = 0;
        const dependencies = {
            css: [],
            javascript: Array.from( document.scripts ).slice( 0, 32 ).map( e => e.src || 'inline script' ),
            animations: [],
            interactions: [],
        };
        // Root/ancestor style affects every captured child but is not emitted
        // as a node. Never lose inherited/layout CSS without a blocker.
        for ( let node = root; node; node = node.parentElement ) {
            if ( node.hasAttribute( 'style' ) || node.hasAttribute( 'class' ) ) {
                dependencies.css.push( 'Root/ancestor ' + node.tagName.toLowerCase() + ' has styling not mapped to editable WordPress settings' );
            }
        }
        const animated = root.querySelectorAll( '[style*="animation"], [class*="animate"], [class*="motion"]' );
        if ( animated.length ) dependencies.animations = [ 'Detected animation-related source selectors' ];
        const handlers = root.querySelectorAll( '[onclick],[onchange],[onmouseover],[onkeydown],[onpointerdown]' );
        if ( handlers.length ) dependencies.interactions = [ 'Detected inline DOM event handlers' ];

        // CSSOM bridge v1: only simple, same-origin .class selectors on
        // headings/paragraphs with fully supported typography declarations.
        // A complex selector, media query, external unreadable stylesheet or
        // any unknown property stays a fidelity blocker.
        const mappedClasses = new Map();
        const responsiveClasses = new Map();
        const allowedProperties = new Set( [ 'text-align', 'font-size', 'line-height' ] );
        const textTags = new Set( [ 'P', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6' ] );

        function inspectRule( rule, label, mobile = false ) {
            if ( rule.type !== CSSRule.STYLE_RULE ) {
                dependencies.css.push( label + ': nested non-style rule (' + rule.type + ')' );
                return;
            }
            const match = rule.selectorText.trim().match( /^\.([A-Za-z_][\w-]*)$/ );
            if ( !match ) {
                dependencies.css.push( label + ': unsupported selector ' + rule.selectorText.slice( 0, 90 ) );
                return;
            }
            const cls = match[1];
            const matched = Array.from( document.querySelectorAll( '.' + CSS.escape( cls ) ) );
            if ( !matched.length || matched.some( el => !root.contains( el ) || !textTags.has( el.tagName ) ) ) {
                dependencies.css.push( label + ': selector influences content outside mapped text ' + rule.selectorText );
                return;
            }
            const mapping = mobile ? responsiveClasses : mappedClasses;
            if ( mapping.has( cls ) ) {
                dependencies.css.push( label + ': duplicate CSS selector requires cascade analysis ' + rule.selectorText );
                mapping.delete( cls );
                return;
            }
            let valid = rule.style.length > 0;
            for ( const prop of Array.from( rule.style ) ) {
                if ( rule.style.getPropertyPriority( prop ) ||
                    ( mobile ? prop !== 'text-align' : !allowedProperties.has( prop ) ) ) valid = false;
            }
            if ( mobile && ( rule.style.length !== 1 ||
                ![ 'left', 'center', 'right' ].includes( rule.style.getPropertyValue( 'text-align' ).trim().toLowerCase() ) ) ) valid = false;
            if ( !valid ) {
                dependencies.css.push( label + ': CSS declarations not editable in Gutenberg ' + rule.selectorText );
                return;
            }
            mapping.set( cls, mobile ? rule.style.getPropertyValue( 'text-align' ).trim().toLowerCase() : rule.style.cssText );
        }

        if ( document.adoptedStyleSheets?.length ) {
            dependencies.css.push( 'Constructed/adopted stylesheets need an explicit mapping' );
        }
        if ( document.styleSheets.length > 64 ) {
            dependencies.css.push( 'More than 64 stylesheets: remaining CSS cannot be safely audited' );
        }
        for ( const sheet of Array.from( document.styleSheets ).slice( 0, 64 ) ) {
            const label = sheet.href || 'inline stylesheet';
            let rules;
            try { rules = Array.from( sheet.cssRules ); }
            catch { dependencies.css.push( label + ': CSSOM access blocked' ); continue; }
            for ( const rule of rules ) {
                if ( rule.type === CSSRule.STYLE_RULE ) {
                    inspectRule( rule, label );
                } else if ( rule.type === CSSRule.MEDIA_RULE &&
                    rule.conditionText.replace( /\s+/g, '' ).toLowerCase() === '(max-width:600px)' ) {
                    for ( const nested of Array.from( rule.cssRules ) ) inspectRule( nested, label, true );
                } else {
                    dependencies.css.push( label + ': unmapped responsive or non-style CSS rule (' + rule.type + ')' );
                }
            }
        }

                function source( el ) {
            const cls = ( el.getAttribute( 'class' ) || '' ).trim();
            const ownStyle = ( el.getAttribute( 'style' ) || '' ).trim();
            const inlineStyled = el.querySelectorAll( '[style],[class]' ).length;
            const extra = {};
            const classes = Array.from( el.classList );
            const nativeClasses = textTags.has( el.tagName ) && classes.length > 0 && classes.every( name => mappedClasses.has( name ) || responsiveClasses.has( name ) );
            if ( cls && !nativeClasses ) extra.source_class = cls.slice( 0, 250 );
            const mappedStyle = nativeClasses ? classes.map( name => mappedClasses.get( name ) || '' ).filter( Boolean ).join( ';' ) : '';
            const mobileStyles = nativeClasses ? classes.map( name => responsiveClasses.get( name ) ).filter( Boolean ) : [];
            if ( mobileStyles.length === 1 ) extra.responsive = { mobile: { textAlign: mobileStyles[0] } };
            if ( mobileStyles.length > 1 ) extra.source_class = cls.slice( 0, 250 );
            const allStyle = [ mappedStyle, ownStyle ].filter( Boolean ).join( ';' );
            if ( textTags.has( el.tagName ) && inlineStyled ) {
                // Inlined spans/classes within a heading or paragraph cannot
                // be represented by one parent typography control.
                extra.source_style = ( allStyle ? allStyle + ';' : '' ) + 'unmapped-descendant-style:1';
            } else if ( allStyle ) {
                extra.source_style = allStyle.slice( 0, 250 );
            }
            if ( Array.from( el.attributes ).some( a => /^on/i.test( a.name ) ) ) extra.behavior = 'DOM event handler';
            return extra;
        }
        function children( el, depth ) {
            if ( depth > 24 ) return [ { type: 'unsupported', reason: 'depth limit' } ];
            const out = [];
            for ( const child of Array.from( el.childNodes ) ) {
                if ( seen >= MAX_NODES ) { out.push( { type: 'unsupported', reason: 'node limit' } ); break; }
                if ( child.nodeType === Node.TEXT_NODE ) {
                    if ( child.textContent.trim() ) {
                        seen++;
                        out.push( { type: 'unsupported', reason: 'Standalone text node requires reviewed paragraph/layout mapping', text: child.textContent.trim() } );
                    }
                } else if ( child.nodeType === Node.ELEMENT_NODE ) {
                    const result = convert( child, depth + 1 );
                    if ( result ) out.push( result );
                }
            }
            return out;
        }
        function convert( el, depth = 0 ) {
            seen++;
            if ( seen >= MAX_NODES || depth > 24 ) return { type: 'unsupported', reason: 'capture limit' };
            if ( el.hasAttribute( 'data-tfv-ignore' ) ) return null;
            const tag = el.tagName.toLowerCase();
            const style = source( el );
            if ( [ 'style', 'script', 'template', 'noscript' ].includes( tag ) ) return null;
            if ( el.hasAttribute( 'data-tfv-element' ) ) {
                let attributes = {};
                try { attributes = JSON.parse( el.getAttribute( 'data-tfv-attrs' ) || '{}' ); }
                catch { return { type: 'unsupported', reason: 'invalid data-tfv-attrs' }; }
                return { type: 'design-element', id: el.getAttribute( 'data-tfv-element' ), attributes, ...style };
            }
            if ( el.hasAttribute( 'data-tfv-block' ) ) {
                let attributes = {};
                try { attributes = JSON.parse( el.getAttribute( 'data-tfv-attrs' ) || '{}' ); }
                catch { return { type: 'unsupported', reason: 'invalid data-tfv-attrs' }; }
                return { type: 'tfv-block', name: el.getAttribute( 'data-tfv-block' ), attributes, ...style };
            }
            if ( /^h[1-6]$/.test( tag ) ) return { type: 'heading', level: Number( tag.slice( 1 ) ), html: el.innerHTML, ...style };
            if ( tag === 'p' ) return { type: 'paragraph', html: el.innerHTML, ...style };
            if ( tag === 'img' ) return { type: 'image', url: el.currentSrc || el.src, alt: el.alt || '', media_id: Number( el.dataset.tfvMediaId || 0 ), ...style };
            if ( tag === 'ul' && Array.from( el.children ).every( e => e.tagName === 'LI' ) ) {
                const listItems = Array.from( el.children );
                const styledItems = listItems.some( e => e.hasAttribute( 'class' ) || e.hasAttribute( 'style' ) || e.querySelector( '[class],[style]' ) );
                return {
                    type: 'list',
                    items: listItems.map( e => e.innerHTML ),
                    ...style,
                    ...( styledItems ? { source_style: 'List items or descendants use custom styling' } : {} ),
                };
            }
            if ( tag === 'a' && el.hasAttribute( 'href' ) && el.hasAttribute( 'data-tfv-button' ) ) {
                return { type: 'buttons', items: [ { text: el.textContent.trim(), url: el.href } ], ...style };
            }
            if ( tag === 'button' && el.hasAttribute( 'data-href' ) && el.hasAttribute( 'data-tfv-button' ) ) {
                return { type: 'buttons', items: [ { text: el.textContent.trim(), url: el.getAttribute( 'data-href' ) } ], ...style };
            }
            if ( tag === 'section' || tag === 'article' ) return { type: 'section', children: children( el, depth ), ...style };
            if ( [ 'div', 'main' ].includes( tag ) ) {
                const display = getComputedStyle( el ).display;
                const direct = Array.from( el.children );
                const cols = direct.filter( e => ![ 'script', 'style' ].includes( e.tagName.toLowerCase() ) );
                if ( ( display === 'grid' || display === 'flex' ) && cols.length >= 2 && cols.length <= 4 ) {
                    return {
                        type: 'columns', children: cols.map( e => ( { type: 'column', children: children( e, depth ), ...source( e ) } ) ), ...style,
                    };
                }
                return { type: 'group', children: children( el, depth ), ...style };
            }
            return { type: 'unsupported', source_tag: tag, ...style };
        }
        return {
            schema: 'tfv.design-ir.v1',
            source: { url: document.location.href, title: document.title, root_selector: rootSelector },
            dependencies,
            nodes: children( root, 0 ),
        };
    }, selector );
    writeFileSync( output, JSON.stringify( ir, null, 2 ) + '\n' );
    const count = ir.nodes.length;
    const depCount = Object.values( ir.dependencies ).reduce( ( n, v ) => n + v.length, 0 );
    console.log( `Captured ${count} root nodes; ${depCount} unmapped dependencies recorded in ${output}.` );
    console.log( 'Review the IR and call tfv-studio/compile-design with mode=dry_run. Do not treat the capture as fidelity-approved.' );
} finally {
    await browser.close();
}
