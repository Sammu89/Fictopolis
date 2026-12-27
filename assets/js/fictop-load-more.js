(function($) {
    'use strict';

    var strings = window.fictopLoadMore && window.fictopLoadMore.strings ? window.fictopLoadMore.strings : {};
    var loadMoreLabel = strings.loadMore || 'Load more...';
    var loadingLabel = strings.loading || 'Loading...';
    var spinnerHtml = '<span class="fictop-load-more-button__spinner" aria-hidden="true"></span>';

    function getRegionKey($region) {
        return String($region.attr('data-fictop-load-more-key') || '');
    }

    function getPagination($region) {
        return $region.find('[data-fictop-load-more-pagination]').first();
    }

    function getList($region) {
        return $region.find('[data-fictop-load-more-list]').first();
    }

    function getNextUrl($region) {
        var $pagination = getPagination($region);
        if (!$pagination.length) {
            return '';
        }

        var $nextLink = $pagination.find('a.next, a.next.page-numbers, .page-numbers.next').first();
        return String($nextLink.attr('href') || '');
    }

    function getControls($region) {
        var $controls = $region.children('[data-fictop-load-more-controls]');
        if ($controls.length) {
            return $controls.first();
        }

        $controls = $('<div class="fictop-load-more-controls" data-fictop-load-more-controls></div>');
        var $pagination = getPagination($region);
        if ($pagination.length) {
            $controls.insertAfter($pagination);
        } else {
            $region.append($controls);
        }

        return $controls;
    }

    function syncButton($region) {
        var nextUrl = getNextUrl($region);
        var $pagination = getPagination($region);
        var $controls = getControls($region);
        var $button = $controls.find('.fictop-load-more-button');

        if ($pagination.length) {
            $pagination.hide();
        }

        if (!nextUrl) {
            $controls.remove();
            return;
        }

        if (!$button.length) {
            $button = $('<button type="button" class="fictop-button fictop-load-more-button"></button>');
            $controls.empty().append($button);
        }

        $button
            .attr('data-next-url', nextUrl)
            .prop('disabled', false)
            .removeClass('is-loading')
            .html(spinnerHtml + '<span class="fictop-load-more-button__label">' + loadMoreLabel + '</span>');
    }

    function parseRegionFromHtml(html, key) {
        var nodes = $.parseHTML(html, document, true) || [];
        var $document = $('<div></div>').append(nodes);

        return $document.find('[data-fictop-load-more-region]').filter(function() {
            return $(this).attr('data-fictop-load-more-key') === key;
        }).first();
    }

    function replacePagination($region, $sourceRegion) {
        var $currentPagination = getPagination($region);
        var $sourcePagination = getPagination($sourceRegion);

        if ($sourcePagination.length) {
            if ($currentPagination.length) {
                $currentPagination.replaceWith($sourcePagination);
            } else {
                $region.append($sourcePagination);
            }
        } else if ($currentPagination.length) {
            $currentPagination.remove();
        }
    }

    function notifyAppend($region, appendedCount) {
        document.dispatchEvent(new CustomEvent('fictop:load-more-appended', {
            detail: {
                region: $region.get(0),
                appendedCount: appendedCount
            }
        }));
    }

    function loadNextPage($button) {
        var $region = $button.closest('[data-fictop-load-more-region]');
        var nextUrl = String($button.attr('data-next-url') || '');

        if (!nextUrl || !$region.length || $region.data('fictopLoadMoreBusy')) {
            return;
        }

        $region.data('fictopLoadMoreBusy', true);
        $button
            .prop('disabled', true)
            .addClass('is-loading')
            .html(spinnerHtml + '<span class="fictop-load-more-button__label">' + loadingLabel + '</span>');

        $.get(nextUrl)
            .done(function(html) {
                var key = getRegionKey($region);
                var $nextRegion = parseRegionFromHtml(html, key);

                if (!$nextRegion.length) {
                    window.location.href = nextUrl;
                    return;
                }

                var $currentList = getList($region);
                var $nextList = getList($nextRegion);

                if (!$currentList.length || !$nextList.length) {
                    window.location.href = nextUrl;
                    return;
                }

                var $newItems = $nextList.children();
                if ($newItems.length) {
                    $newItems.addClass('fictop-load-more-item');
                    $currentList.append($newItems);
                    window.requestAnimationFrame(function() {
                        $newItems.addClass('is-visible');
                    });
                }

                replacePagination($region, $nextRegion);
                syncButton($region);
                notifyAppend($region, $newItems.length);
            })
            .fail(function() {
                window.location.href = nextUrl;
            })
            .always(function() {
                $region.data('fictopLoadMoreBusy', false);
                syncButton($region);
            });
    }

    function initRegion($region) {
        if (!$region.length || $region.data('fictopLoadMoreInitialized')) {
            return;
        }

        $region.data('fictopLoadMoreInitialized', true);
        syncButton($region);
    }

    $(document).ready(function() {
        $('[data-fictop-load-more-region]').each(function() {
            initRegion($(this));
        });
    });

    $(document).on('click', '.fictop-load-more-button', function(e) {
        e.preventDefault();
        loadNextPage($(this));
    });
})(jQuery);
