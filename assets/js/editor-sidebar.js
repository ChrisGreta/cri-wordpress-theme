( function( wp ) {
	if ( ! wp || ! wp.plugins || ! wp.element ) {
		return;
	}
	var el = wp.element.createElement;
	var registerPlugin = wp.plugins.registerPlugin;
	var Panel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || ( wp.editPost && wp.editPost.PluginDocumentSettingPanel );
	if ( ! Panel ) {
		return;
	}
	function CriOldSitePanel() {
		var data = window.criEditorSidebar || {};
		var url = data.oldUrl || data.siteUrl || '';
		if ( ! url ) {
			return null;
		}
		var label = data.oldUrl ? ( data.oldLabel || 'Voir sur le site actuel' ) : ( data.siteLabel || 'Ouvrir le site actuel' );
		return el(
			Panel,
			{ name: 'cri-old-site', title: 'Site actuel', className: 'cri-old-site-panel' },
			el( 'p', { style: { marginTop: 0 } }, 'Comparer avec la version Drupal :' ),
			el(
				'a',
				{ href: url, target: '_blank', rel: 'noopener noreferrer', style: { wordBreak: 'break-word' } },
				label,
				el( 'span', { className: 'screen-reader-text' }, ' (nouvelle fenêtre)' )
			)
		);
	}
	registerPlugin( 'cri-old-site-panel', { render: CriOldSitePanel } );
} )( window.wp );
