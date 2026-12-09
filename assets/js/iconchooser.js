var iconChooser = {};

iconChooser.iconChooser = (function(window, undefined) {

    var CSS_ID = 'iconfont';

    var init, chooseIcon, _configureWidget, _removeIcon, _parentJq;

    // The icon list is shown in an iframe: the widget lives in the parent window, and the modal there is driven by the
    // jQuery of that window (it owns the Bootstrap the admin css belongs to).
    _parentJq = function() {
        return window.parent.jQuery || window.parent.$;
    };

    _configureWidget = function(widget) {
        var $widget = $(widget),
            $closeButton = $widget.find('.js-icon-chooser__close');

        if ($('#' + CSS_ID).length <= 0) {
            $('head').append('<link id="' + CSS_ID + '" rel="stylesheet" type="text/css" href="' + $widget.data('css-link') + '" media="all">');
        }

        if ($widget.find('.js-icon-chooser__input').val() !== '') {
            $widget.addClass('media-chooser--choosen');
        }

        $closeButton.on('click', function() {
            _removeIcon(this);
        });
    };

    _removeIcon = function(button) {
        var $button = $(button),
            $widget = $button.closest('.icon-chooser'),
            $input = $widget.find('.js-icon-chooser__input'),
            $preview = $widget.find('.js-icon-chooser__preview'),
            _class = $input.val();

        $widget.removeClass('media-chooser--choosen');
        $preview.removeClass(_class);

        $input.val('');
    };

    /**
     * Puts the chosen icon into the widget (in the parent window when called from the icon list iframe) and closes the modal.
     */
    chooseIcon = function(e, icon, id) {
        e.preventDefault();

        var $p = _parentJq(),
            $widget = $p('#' + id + '_widget'),
            $input = $widget.find('.js-icon-chooser__input'),
            $preview = $widget.find('.js-icon-chooser__preview'),
            $modal = $p('#' + id + '_iconChooserModal');

        $preview.removeClass($input.val());
        $input.val(icon).trigger('change');
        $preview.addClass(icon);

        $widget.addClass('media-chooser--choosen');

        $modal.modal('hide');

        // The modal is opened with data-toggle, which every Bootstrap loaded in the admin handles (see urlChooser too):
        // the one closed above is not the only one, so the leftovers of the others have to be cleaned up.
        $modal.removeClass('show').css('display', 'none');
        $p('.modal-backdrop').remove();
        $p('body').removeClass('modal-open').css('padding-right', '');
    };

    init = function() {
        $('.js-icon-chooser').each(function() {
            _configureWidget(this);
        });

        // inside the iframe of the icon chooser modal
        $('.js-icon-chooser__icon').on('click', function(e) {
            var widgetId = $(window.frameElement).closest('.js-ajax-modal').data('widget-id');

            chooseIcon(e, $(this).data('icon-class'), widgetId);
        });
    };

    return {
        init: init,
        chooseIcon: chooseIcon
    };

})(window);

module.exports = {
    iconChooser: iconChooser,
};
