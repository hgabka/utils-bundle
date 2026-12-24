require('./jstree/dist/jstree.js');
sidebarTree = {}
sidebarTree.sidebartree = (function($, window, undefined) {

    var init,
        canBeMoved, confirmMove, plainText,
        // the moves asked about in one dragging, and the ones that were agreed to
        askedMoves = [], agreedMoves = {},
        buildTree, searchTree,
        $sidebar = $('#app__sidebar'),
        $sidebarNavContainer = $('#app__sidebar__navigation'),
        $searchField = $('#app__sidebar__search'),
        movingConfirmation = $sidebarNavContainer.data('moving-confirmation') || "You sure?";

    init = function() {
        $sidebar = $('#app__sidebar');
        $sidebarNavContainer = $('#app__sidebar__navigation');
        $searchField = $('#app__sidebar__search');
        movingConfirmation = $sidebarNavContainer.data('moving-confirmation') || "You sure?";

        if($sidebarNavContainer !== 'undefined' && $sidebarNavContainer !== null) {
            buildTree();
            searchTree();
        }
    };

    canBeMoved = function (node, parent) {
        if (undefined !== $sidebarNavContainer.data('reorder') && false === $sidebarNavContainer.data('reorder')) {
            return false;
        }
        if (!node.data.page || !node.data.page.class || !parent.data.page || !parent.data.page.children) {
            return false;
        }


        for (var i = parent.data.page.children.length, e; e = parent.data.page.children[--i]; ) {
            if (e.class === node.data.page.class) {
                return true;
            }
        }

        return false;

    };

    // the title of a node is HTML: its text only, without running anything of it
    plainText = function (html) {
        return new DOMParser().parseFromString(String(html), 'text/html').body.textContent.trim();
    };

    /**
     * jstree wants the answer at once, the dialog of the bundle answers later: the move is refused now and made again
     * after the OK. Several dragged nodes are one question.
     */
    confirmMove = function (tree, node, parent, position) {
        if (agreedMoves[node.id]) {
            delete agreedMoves[node.id];

            return true;
        }

        var text = movingConfirmation
            .replace('%title%', plainText(node.text))
            .replace('%target%', plainText(parent.text));

        // without the dialog in the layout the one of the browser
        if (!window.myConfirm || !document.getElementById('alertifyDialog')) {
            return window.confirm(text);
        }

        askedMoves.push({ tree: tree, node: node.id, parent: parent.id, position: position, text: text });
        if (1 === askedMoves.length) {
            setTimeout(function () {
                var moves = askedMoves;
                askedMoves = [];
                var question = moves.map(function (move) { return $('<div>').text(move.text).html(); }).join('<br>');
                window.myConfirm(question, function () {
                    moves.forEach(function (move) {
                        agreedMoves[move.node] = true;
                        move.tree.move_node(move.node, move.parent, move.position);
                    });
                });
            }, 0);
        }

        return false;
    };

    buildTree = function() {

        // Show when ready
        $sidebarNavContainer.on('ready.jstree', function() {

            // DOCS: http://www.jstree.com/api/#/?q=.jstree%20Event&f=ready.jstree
            $sidebar.addClass('app__sidebar--tree-ready');
        });


        // Go to url
        $sidebarNavContainer.on('changed.jstree', function(e, data) {
            // DOCS: http://www.jstree.com/api/#/?q=.jstree%20Event&f=changed.jstree
            var href = data.event.currentTarget.href;

            if (data.event.ctrlKey || data.event.metaKey) {
                window.open(href);
            } else {
                document.location.href = href;
            }
        });


        // Drag and drop callback
        $sidebarNavContainer.on('move_node.jstree', function(e, data) {
            // DOCS: http://www.jstree.com/api/#/?q=.jstree%20Event&f=move_node.jstree

            // Vars
            var $container = $(this),
                parentNode = data.parent,
                reorderUrl = $container.data('reorder-url'),
                params = {
                    nodes : []
                };

            // Recalc id's
            $('#' + parentNode).find('> ul > li').each(function() {
                var newId = $(this).attr('id').replace(/node-/,'');

                params.nodes.push(newId);
            });

            if (data.old_parent !== data.parent) {
                params.parent = {};
                params.parent[data.node.id.replace(/node-/, '')] = data.parent.replace(/node-/, '');
                if (0 === params.nodes.length) {
                    params.nodes.push(data.node.id.replace(/node-/, ''));
                }
            }

            //; Save
            $.post(
                reorderUrl,
                params,
                function(){
                    console.log('move_node saved');
                }
            );
        });


        // Create
        $sidebarNavContainer.jstree({
            'core': {
                'check_callback': function (operation, node, node_parent, node_position, more) {
                    // operation can be 'create_node', 'rename_node', 'delete_node', 'move_node' or 'copy_node'
                    // in case of 'rename_node' node_position is filled with the new node name

                    if(operation === 'move_node') {

                        // No dnd outsite root
                        if(!node_parent || node_parent.id === '#') {
                            return false;
                        }
                        
                        if (node.data.unmovable) {
							return false;
						}
                        
                        // Only on same level please
                        if(node.parent === node_parent.id) {
                            return true;
                        }

                        if (!canBeMoved(node, node_parent)) {
                            return false;
                        }

                        // while dragging only the possibility is asked, the question comes at the drop
                        return more && more.core ? confirmMove(this, node, node_parent, node_position) : true;

                    } else {

                        return true;
                    }
                }
            },
            'plugins': [
                'types',
                'search',
                'dnd'
            ],
            'types': {
                '#': {
                    'icon': 'fa fa-home'
                },
                'default': {
                    'icon' : 'fa fa-file-o'
                },
                'offline': {
                    'icon': 'fa fa-chain-broken'
                },
                'folder': {
                    'icon': 'fa fa-folder-o'
                },
                'image': {
                    'icon': 'fa fa-picture-o'
                },
                'files': {
                    'icon': 'fa fa-files-o'
                },
                'slideshow': {
                    'icon': 'fa fa-desktop'
                },
                'video': {
                    'icon': 'fa fa-film'
                },
                'media': {
                    'icon': 'fa fa-folder-o'
                }
            },
            'search' : {
                'show_only_matches': true
            }
        });

    };

    searchTree = function() {

        if($searchField !== 'undefined' && $searchField !== null) {
            $searchField.on('keyup', function() {

                var searchValue = $searchField.val();

                $sidebarNavContainer.jstree(true).search(searchValue);
            });
        }
    };

    return {
        init: init
    };

})(jQuery, window);

module.exports = {
    sidebarTree: sidebarTree,
};
