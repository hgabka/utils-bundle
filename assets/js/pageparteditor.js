var pagepartEditor = {};
var richeditor = require('./richeditor.js').richeditor;
var urlChooser = require('./urlChooser.js').urlChooser;
var nestedform = require('./nested-form.js').nestedform;
var appLoading = require('./apploading.js').appLoading;
var checkIfEdited = require('./checkifedited.js').checkIfEdited;
var ajaxModal = require('./ajaxmodal.js').ajaxModal;
var colorPicker = require('./colorpicker.js').colorPicker;
var charactersLeft = require('./charactersleft.js').charactersLeft;
var tooltip = require('./tooltip.js').tooltip;

require('./sortable.js');
import datePicker from './datepicker.js';
require('./velocity.js');

pagepartEditor.pagepartEditor = function (window) {

    var events = {
        add: [],
        edit: [],
        delete: []
    };

    var init, addPagePart, editPagePart, deletePagePart, movePagePartUp, movePagePartDown, subscribeToEvent,
        unSubscribeToEvent, executeEvent, reInit, reOrder, resizePagePartView, resizeAllRegionPp,
        addPagePartExtended, requestNewPagePart, initPagePartSearch, initSchedule, target;

    // The admin may load more than one jQuery/Bootstrap pair (Sonata's global one + the bundled one): the modal
    // must be driven through the jQuery whose Bootstrap matches the loaded CSS, i.e. the global one
    var modalJq = function (selector) {
        // globalThis, not window: webpack's ProvidePlugin rewrites "window.jQuery" to its own bundled jQuery
        var globalJq = globalThis['jQuery'];
        var jq = globalJq && globalJq.fn && globalJq.fn.modal ? globalJq : $;

        return jq(selector);
    };

    init = function () {
        var $body = $('body');

        // Add (select)
        $body.on('change', '.js-add-pp-select', function () {
            addPagePart($(this));
        });

        // Add (modal chooser): remember which "add" button opened the modal
        // The modal is opened explicitly (not with data-toggle): the admin loads more than one Bootstrap,
        // and every copy would open its own modal + backdrop for a data-api click
        $body.on('click', '.js-pp-modal-button', function (e) {
            e.preventDefault();
            target = $(e.target).closest('.js-pp-modal-button');
            modalJq(target.data('target')).modal('show');
        });

        $body.on('click', '.js-add-pp-button', function (e) {
            e.preventDefault();
            addPagePartExtended($(this));
        });

        initPagePartSearch($body);

        // Edit
        $body.on('click', '.js-edit-pp-btn', function () {
            editPagePart($(this));
        });

        // Del
        $body.on('click', '.js-delete-pp-btn', function () {
            deletePagePart($(this));
        });

        // Move up
        $body.on('click', '.js-move-up-pp-btn', function () {
            movePagePartUp($(this));
        });

        // Move down
        $body.on('click', '.js-move-down-pp-btn', function () {
            movePagePartDown($(this));
        });

        $body.on('click', '.js-resize-pp-view-btn', function () {
            resizePagePartView($(this));
        });

        $body.on('click', '.js-resize-all-pp', function (e) {
            resizeAllRegionPp($(this));

            e.preventDefault();
        });

        initSchedule($body);
    };

    // Schedule (visible from / until): the values live in two hidden fields of the pagepart and are saved with the page
    initSchedule = function ($body) {
        var $activeItem = null;

        var momentOf = function (value) {
            return value ? new Date(value) : null;
        };

        var readable = function (value) {
            return value ? value.replace('T', ' ') : '';
        };

        // The hidden fields hold 2026-12-24T08:00 (what the server reads); the picker shows it in the format and language
        // of the admin (e.g. "2026. december 24. 08:00"), so the text of the picker never goes to the server
        var STORED_FORMAT = 'YYYY-MM-DDTHH:mm';

        var pickerFormat = function ($input) {
            return String($input.closest('.js-datepicker').data('format') || 'YYYY-MM-DD HH:mm');
        };

        var pickerLocale = function ($input) {
            return String($input.closest('.js-datepicker').data('locale') || 'en');
        };

        var toPicker = function ($input, value) {
            if (!value) {
                return '';
            }

            return window.moment(value, STORED_FORMAT).locale(pickerLocale($input)).format(pickerFormat($input));
        };

        // '' is no value, null is an unreadable text
        var fromPicker = function ($input) {
            var text = $.trim($input.val() || '');
            if (text === '') {
                return '';
            }

            var parsed = window.moment(text, pickerFormat($input), pickerLocale($input), true);

            return parsed.isValid() ? parsed.format(STORED_FORMAT) : null;
        };

        var setPicker = function ($input, value) {
            var picker = $input.data('DateTimePicker');

            $input.val(toPicker($input, value));
            if (picker && typeof picker.setDate === 'function') {
                try {
                    picker.setDate(value ? window.moment(value, STORED_FORMAT).locale(pickerLocale($input)) : null);
                } catch (e) {
                    // the text is already in the field
                }
                $input.val(toPicker($input, value));
            }
        };

        var isInvalid = function (from, until) {
            // the values are like 2026-12-24T08:00: they compare as text
            if (from === null || until === null) {
                return true;
            }

            return from !== '' && until !== '' && until <= from;
        };

        var refreshButton = function ($item, $modal, pending) {
            var from = $item.find('.js-pp-visible-from').val() || '';
            var until = $item.find('.js-pp-visible-until').val() || '';
            var now = new Date();
            var state = 'none';
            var text;

            if (from || until) {
                if (from && now < momentOf(from)) {
                    state = 'scheduled';
                } else if (until && now >= momentOf(until)) {
                    state = 'expired';
                } else {
                    state = 'active';
                }
            }

            if (from && until) {
                text = String($modal.data('text-both'));
            } else if (from) {
                text = String($modal.data('text-from'));
            } else if (until) {
                text = String($modal.data('text-until'));
            } else {
                text = String($modal.data('text-none'));
            }
            text = text.replace('%from%', readable(from)).replace('%until%', readable(until));

            if (state !== 'none') {
                text += ' (' + $modal.data('state-' + state) + ')';
            }
            if (pending) {
                text += ' - ' + $modal.data('text-pending');
            }

            $item.find('.js-schedule-pp-btn')
                .removeClass('is-none is-scheduled is-active is-expired')
                .addClass('is-' + state)
                .toggleClass('is-pending', !!pending)
                .attr('title', text)
                .attr('data-original-title', text);
        };

        var validate = function ($modal) {
            var invalid = isInvalid(fromPicker($modal.find('.js-pp-schedule-from')), fromPicker($modal.find('.js-pp-schedule-until')));

            $modal.find('.js-pp-schedule-error').toggle(invalid);
            $modal.find('.js-pp-schedule-until').closest('.form-group').toggleClass('has-error', invalid);
            $modal.find('.js-pp-schedule-apply').prop('disabled', invalid);
        };

        $body.on('click', '.js-schedule-pp-btn', function (e) {
            var $button = $(this);
            var $modal = $($button.data('target'));

            e.preventDefault();
            $activeItem = $('#' + $button.data('target-id') + '-pp-container');
            setPicker($modal.find('.js-pp-schedule-from'), $activeItem.find('.js-pp-visible-from').val() || '');
            setPicker($modal.find('.js-pp-schedule-until'), $activeItem.find('.js-pp-visible-until').val() || '');
            validate($modal);
            modalJq($button.data('target')).modal('show');
        });

        $body.on('input change dp.change', '.js-pp-schedule-from, .js-pp-schedule-until', function () {
            validate($(this).closest('.js-pp-schedule-modal'));
        });

        $body.on('click', '.js-pp-schedule-clear', function () {
            var $modal = $(this).closest('.js-pp-schedule-modal');

            setPicker($modal.find('.js-pp-schedule-from'), '');
            setPicker($modal.find('.js-pp-schedule-until'), '');
            validate($modal);
        });

        $body.on('click', '.js-pp-schedule-apply', function () {
            var $modal = $(this).closest('.js-pp-schedule-modal');
            var from = fromPicker($modal.find('.js-pp-schedule-from'));
            var until = fromPicker($modal.find('.js-pp-schedule-until'));

            if (!$activeItem || isInvalid(from, until)) {
                return;
            }

            $activeItem.find('.js-pp-visible-from').val(from);
            $activeItem.find('.js-pp-visible-until').val(until);
            refreshButton($activeItem, $modal, true);
            checkIfEdited.checkIfEdited.edited();
            modalJq('#' + $modal.attr('id')).modal('hide');
        });
    };


    // Add
    addPagePart = function ($select) {
        if (!$select.val()) {
            return false;
        }

        requestNewPagePart($select, $select.data('url'), $select.val());

        // Reset select
        $select.val('');
    };

    // Add, chosen from the modal
    addPagePartExtended = function ($card) {
        if (!target || !target.length) {
            return false;
        }

        modalJq('#' + $card.data('pagepartmodalname')).modal('hide');

        requestNewPagePart(target, target.data('url'), $card.data('pagepartclass'));
    };

    // Search field of the modal chooser (case and accent insensitive substring match)
    initPagePartSearch = function ($body) {
        var normalize = function (text) {
            return String(text || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
        };
        var filter = function ($chooser, query) {
            var q = normalize(query);
            $chooser.find('.js-pp-search-item').each(function () {
                var $item = $(this);
                var haystack = normalize($item.data('pp-name') + ' ' + $item.find('.js-add-pp-button').data('pagepartclass'));
                $item.toggleClass('pp-search-item--hidden', q.length > 0 && haystack.indexOf(q) === -1);
            });
        };

        $body.on('input keyup', '.js-pp-search', function () {
            filter($(this).closest('.js-pp-chooser'), $(this).val());
        });

        $body.on('click', '.js-pp-search__reset', function () {
            var $chooser = $(this).closest('.js-pp-chooser');
            $chooser.find('.js-pp-search').val('').trigger('focus');
            filter($chooser, '');
        });

        // Bootstrap's events are triggered on the jQuery that owns the modal plugin
        modalJq(document).on('shown.bs.modal', '.js-pp-chooser', function () {
            $(this).find('.js-pp-search').trigger('focus');
        });

        modalJq(document).on('hidden.bs.modal', '.js-pp-chooser', function () {
            $(this).find('.js-pp-search').val('');
            filter($(this), '');
        });
    };

    // Request a new pagepart and insert it after $anchor (or at the top of the container for the "first" anchor)
    requestNewPagePart = function ($select, requestUrl, ppType) {
        var $targetContainer = $select.closest('.js-pp-container');

        // Get necessary data
        var pageClassName = $targetContainer.data('pageclassname'),
            pageId = $targetContainer.data('pageid'),
            context = $targetContainer.data('context');

        // Set Loading
        appLoading.appLoading.addLoading();

        // Ajax Request
        $.ajax({
            url: requestUrl,
            data: {
                'pageclassname': pageClassName,
                'pageid': pageId,
                'context': context,
                'type': ppType
            },
            async: true,
            success: function (data) {
                // Add PP
                var firstSelect = $select.hasClass('js-add-pp-select--first');
                var elem;
                if (firstSelect) {
                    elem = $('#parts-' + context).prepend(data);
                } else {
                    elem = $select.closest('.js-sortable-item').after(data);
                }

                // Create a temporary node of the new PP
                var $temp = $('<div>');
                $temp.append(data);

                // Check if some javascript needs to be reinitialised for this PP
                reInit($temp);

                // Remove Loading
                appLoading.appLoading.removeLoading();

                // Enable leave-page modal
                checkIfEdited.checkIfEdited.edited();


                // Reset ajax-modals
                ajaxModal.ajaxModal.resetAjaxModals();

                executeEvent('add');
                
                if (typeof Admin !== 'undefined') {
                    let $container = firstSelect ? $('#parts-' + context).find('.js-sortable-item').first() : $select.closest('.js-sortable-item').nextAll('.js-sortable-item').first();
                    if ($container.length > 0) {
                        // Only the services that exist in the installed Sonata version (shared_setup would also need x-editable)
                        ['setup_select2', 'setup_icheck', 'setup_checkbox_range_selection', 'setup_form_tabs_for_errors',
                            'setup_inline_form_errors', 'setup_collection_counter'].forEach(function (fn) {
                            if (typeof Admin[fn] === 'function') {
                                Admin[fn]($container);
                            }
                        });
                    }
                }
            }
        });
    };


    // Edit
    editPagePart = function ($btn) {
        var $targetId = $btn.data('target-id');

        // Enable "leave page" modal
        checkIfEdited.checkIfEdited.edited();

        // Show edit view and hide preview
        $('#' + $targetId + '-edit-view').removeClass('pp__view__block--hidden');
        $('#' + $targetId + '-preview-view').addClass('pp__view__block--hidden');

        // Add edit active class
        var $container = $('#pp-' + $targetId);
        $container.addClass('pp--edit-active');

        // Reinit custom selects
       // hgutils.advancedSelect.init();

        // Set Active Edit
        window.activeEdit = $targetId;

        executeEvent('edit', $container);
    };


    // Delete
    deletePagePart = function ($btn) {
        var $targetId = $btn.data('target-id'),
            $container = $('#' + $targetId + '-pp-container');

        // Enable "leave page" modal
        checkIfEdited.checkIfEdited.edited();

        // Slideup and empty container
        $container.velocity('slideUp', {
            duration: 300
        });

        $container.empty();

        // Check is-deleted checkbox
        $('#' + $targetId + '-is-deleted').prop('checked', true);

        // Hide delete modal
        $('#delete-pagepart-modal-' + $targetId).modal('hide');
        $('body').removeClass('modal-open');
        $('.modal-backdrop').remove();
        executeEvent('delete', $container);
    };


    // Move up
    movePagePartUp = function ($btn) {
        var $targetId = $btn.data('target-id');

        var $currentPp = $btn.parents('#' + $targetId + '-pp-container');
        var $previousPp = $currentPp.prevAll('.sortable-item:first');

        // ReInit the modules. This is needed for a known bug in CKEDITOR. When moving a element with a ckeditor in
        // The DOM, the ckeditor needs to be reinitialized.
        reInit($currentPp);
        if ($previousPp.length) {
            $($previousPp).before($currentPp);
            // Update display order.
            reOrder($currentPp.parent());
            // Enable "leave page" modal
            checkIfEdited.checkIfEdited.edited();
        }

        $currentPp.velocity('scroll', {
            duration: 500,
            offset: -200,
            easing: 'ease-in-out'
        });

        // Set Active Edit
        window.activeEdit = $targetId;
    };


    // Move down
    movePagePartDown = function ($btn) {
        var $targetId = $btn.data('target-id');

        var $currentPp = $btn.parents('#' + $targetId + '-pp-container');
        var $nextPp = $currentPp.nextAll('.sortable-item:first');
        // ReInit the modules. This is needed for a known bug in CKEDITOR. When moving a element with a ckeditor in
        // The DOM, the ckeditor needs to be reinitialized.
        reInit($currentPp);
        if ($nextPp.length) {
            $($nextPp).after($currentPp);
            // Update display order.
            reOrder($currentPp.parent());
            // Enable "leave page" modal
            checkIfEdited.checkIfEdited.edited();
        }

        $currentPp.velocity('scroll', {
            duration: 500,
            offset: -200,
            easing: 'ease-in-out'
        });

        // Set Active Edit
        window.activeEdit = $targetId;
    };

    //Resize
    resizePagePartView = function ($btn) {
        var $targetId = $btn.data('target-id');

        var $parentEl = $("#" + $targetId);
        var $target = $('#' + $targetId + '-preview-view');
        var $resizeTarget = $target.parent();

        $resizeTarget.toggleClass('action--maximize');
        $btn.toggleClass('pp__actions__action--resize-max');

        if ($resizeTarget.hasClass('action--maximize')) {
            $btn.find('i').removeClass('fa-minus').addClass('fa-plus');
            $resizeTarget.velocity({"height": "7rem"}, {duration: 400, easing: 'ease-in-out'});
        } else {
            $btn.find('i').removeClass('fa-plus').addClass('fa-minus');
            $resizeTarget.velocity({"height": "100%"}, {duration: 400, easing: 'ease-in-out'});
        }

    };

    resizeAllRegionPp = function ($btn) {
        var $target = $btn.data('target');

        var $parentEl = $("#" + $target);
        var $resizeTargets = $parentEl.find('.pp__view');

        if($btn.hasClass('region__actions__min')) {
            $parentEl.velocity({"height": "11.8rem"}, {duration: 400, easing: 'ease-in-out'});
            $parentEl.addClass('action--maximize');
        }else if($btn.hasClass('region__actions__max')) {
            $parentEl.velocity({"height": "100%"}, {duration: 400, easing: 'ease-in-out'});
            $parentEl.removeClass('action--maximize');
        }
    };

    // subsribe to an event.
    subscribeToEvent = function (eventName, callBack) {
        if (!events.hasOwnProperty(eventName)) {
            throw new Error("PagePartEditor: I cannot let you subscribe to the unknown event named: " + eventName);
        }
        events[eventName].push(callBack);
    };
    unSubscribeToEvent = function (eventName, callback) {
        if (!events.hasOwnProperty(eventName)) {
            throw new Error("PagePartEditor: I cannot let you unSubscribe to the unknown event named: " + eventName);
        }
        events = events.filter(function (cb) {
            return cb !== callback
        });
    };
    executeEvent = function (eventName, target) {
        events[eventName].forEach(function (cb) {
            cb({target: target})
        })
    };
    reInit = function($el) {
        var uniqueModules = [];

        $el.find('*[data-reinit-js]').each(function() {
            // Get modules from data attribute
            var modules = $(this).data('reinit-js');

            if (modules) {
                for (var i = 0; i < modules.length; i++) {
                    // Check if there really is a module with the given name and it if has a public reInit function
                    if ($.inArray(modules[i], uniqueModules) === -1) {
                        uniqueModules.push(modules[i]);
                        switch (modules[i]) {
                            case 'richEditor':
                                richeditor.richEditor.reInit();
                                break;
                            case 'nestedForm':
                                nestedform.nestedForm.reInit();
                                break;
                            case 'colorpicker':
                                colorPicker.colorpicker.reInit();
                                break;
                            case 'datepicker':
                                datePicker.datepicker.reInit();
                                break;
                            case 'charactersLeft':
                                charactersLeft.charactersLeft.reInit();
                                break;
                            case 'tooltip':
                                tooltip.tooltip.reInit();
                                break;
                        }
                    }
                }
            }
        });
    };
    reOrder = function($container) {
        var i = 0;
        $container.children('.sortable-item:visible').each(function() {
            var $sortEl = $(this).find('#' + $(this).data('sortkey'));
            $sortEl.val(i++);
        });
    };
    return {
        init: init,
        subscribeToEvent: subscribeToEvent,
        unSubscribeToEvent: unSubscribeToEvent
    };

}(window);

export default pagepartEditor;
