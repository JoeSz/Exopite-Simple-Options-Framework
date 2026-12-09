/**
 * Exopite Simple Options Framework documentation - menu button and scroll spy (jQuery plugins).
 * Without JavaScript every page works; only the highlighting of the current section and the
 * collapsed menu on small screens are missing.
 */
(function ($) {
    'use strict';

    /** Menu button for small screens: opens / closes the menu named in aria-controls */
    $.fn.dokuMenuToggle = function () {
        return this.each(function () {
            var $button = $(this);
            var $menu = $('#' + $button.attr('aria-controls'));
            if (!$menu.length) return;
            $button.prop('hidden', false).on('click', function () {
                var open = $menu.toggleClass('is-open').hasClass('is-open');
                $button.attr('aria-expanded', open ? 'true' : 'false');
            });
            // A section link closes the menu again
            $menu.on('click', 'a[href^="#"]', function () {
                $menu.removeClass('is-open');
                $button.attr('aria-expanded', 'false');
            });
        });
    };

    /**
     * Scroll spy: marks the menu link of the section being read (class is-active,
     * aria-current="location"). The sections are the headings with an id that the menu
     * links to ("#id").
     */
    $.fn.dokuScrollSpy = function (options) {
        var settings = $.extend({ headings: 'main h2[id]', offset: 90 }, options);
        return this.each(function () {
            var $nav = $(this);
            var $links = $nav.find('a[href^="#"]');
            var $headings = $(settings.headings).filter(function () {
                return $links.filter('[href="#' + this.id + '"]').length > 0;
            });
            if (!$headings.length) return;
            var waiting = false;

            function update() {
                waiting = false;
                var line = window.scrollY + settings.offset;
                var current = null;
                $headings.each(function () {
                    if ($(this).offset().top <= line) current = this.id;
                });
                // At the bottom of the page the last section counts as read
                if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4) {
                    current = $headings.last().attr('id');
                }
                $links.removeClass('is-active').removeAttr('aria-current');
                if (current) {
                    $links.filter('[href="#' + current + '"]').addClass('is-active').attr('aria-current', 'location');
                }
            }

            $(window).on('scroll resize', function () {
                if (!waiting) {
                    waiting = true;
                    window.requestAnimationFrame(update);
                }
            });
            update();
        });
    };

    /** Keeps the current chapter of a long menu in view */
    $.fn.dokuRevealCurrent = function () {
        return this.each(function () {
            var current = $(this).find('a[aria-current="page"]').get(0);
            if (current && current.scrollIntoView) current.scrollIntoView({ block: 'nearest' });
        });
    };

    $(function () {
        $('html').addClass('js');
        $('.toc-toggle').dokuMenuToggle();
        $('#toc').dokuScrollSpy().dokuRevealCurrent();
    });
}(jQuery));
