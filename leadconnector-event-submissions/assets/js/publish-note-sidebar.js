(function () {
    'use strict';

    var registerPlugin = wp.plugins.registerPlugin;
    var PluginDocumentSettingPanel = (wp.editor && wp.editor.PluginDocumentSettingPanel) || (wp.editPost && wp.editPost.PluginDocumentSettingPanel);
    var createElement = wp.element.createElement;
    var RawHTML = wp.element.RawHTML;

    if (!PluginDocumentSettingPanel || !lcPublishNote || !lcPublishNote.message) {
        return;
    }

    var PublishNotePanel = function () {
        return createElement(
            PluginDocumentSettingPanel,
            {
                name: 'lc-publish-note',
                title: (wp.i18n && wp.i18n.__) ? wp.i18n.__('Publishing this Event', 'leadconnector-event-submissions') : 'Publishing this Event',
                className: 'lc-publish-note-panel'
            },
            createElement(
                'div',
                { className: 'lc-publish-note-content' },
                createElement(RawHTML, {}, lcPublishNote.message)
            )
        );
    };

    registerPlugin('lc-event-submission-publish-note', {
        render: PublishNotePanel
    });
})();
