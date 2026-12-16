// Activity
jQuery(document).on("click", ".activity", function () {
    jQuery(".activity").removeClass("active");
    jQuery(this).addClass("active");
});

jQuery(document).ready(function () {
    jQuery(".preRegisterButton").hover(function () {
        jQuery(".preRegisterCenteredImage").addClass("centeredImageHover");
        jQuery(".preRegisterCenteredImage").removeClass("centeredImageHover2");
    });
    jQuery(".preRegisterButton").on("mouseleave", function () {
        jQuery(".preRegisterCenteredImage").removeClass("centeredImageHover");
        jQuery(".preRegisterCenteredImage").addClass("centeredImageHover2");
    });
});

jQuery(window).on("load", function () {
    var gallery = jQuery(".gallery-masonry");
    var category = ".item";
    function filterIsotope(filter) {
        var filter = filter || "*";
        gallery.isotope({
            filter: filter,
        });
    }

    var lightbox = jQuery(".gallery-masonry");
    function lightboxFilter(filter) {
        var filter = filter || "*";
        lightbox.magnificPopup({
            delegate: filter + ">a",
            type: "image",
            gallery: {
                enabled: true,
            },
        });
    }

    filterIsotope();
    lightboxFilter();

});
// jQuery("[data-category]").on("click", function () {
//     var category = $(this).data("category");
//     filterIsotope(category);
//     lightboxFilter(category);
// });
// Lets style.css hide the focus ring that text fields would otherwise show on a mouse click.
document.addEventListener('pointerdown', function () {
  document.documentElement.setAttribute('data-pointer-focus', '');
}, true);
document.addEventListener('keydown', function (e) {
  if (e.key === 'Tab') {
    document.documentElement.removeAttribute('data-pointer-focus');
  }
}, true);

// Safari on iPhone applies :active, the pressed look in assets/css/meniu.css, only if the page listens for touches.
document.addEventListener('touchstart', function () {}, { passive: true });

jQuery(function () {

    var bindSiteMenuToggle = function () {
      jQuery('body')
        .off('click.codruMenuToggle', '.js-menu-toggle')
        .on('click.codruMenuToggle', '.js-menu-toggle', function (e) {
          var $this = jQuery(this);
          e.preventDefault();

          if (jQuery('body').hasClass('offcanvas-menu')) {
            jQuery('body').removeClass('offcanvas-menu');
            $this.removeClass('active');
            jQuery('.site-menu-toggle').get(0).focus({ preventScroll: true });
          } else {
            jQuery('body').addClass('offcanvas-menu');
            $this.addClass('active');
            // The menu sits before the header in the DOM, so Tab from the burger would skip it.
            jQuery('.site-mobile-menu-close button').trigger('focus');
          }
        });

      jQuery(document)
        .off('keydown.codruMenuToggle focusin.codruMenuToggle')
        .on('keydown.codruMenuToggle', function (e) {
          if (e.key === 'Escape' && jQuery('body').hasClass('offcanvas-menu')) {
            jQuery('body').removeClass('offcanvas-menu');
            jQuery('.site-menu-toggle').get(0).focus({ preventScroll: true });
          }
        })
        // Tabbing past the last link closes the menu rather than focusing the page behind it.
        .on('focusin.codruMenuToggle', function (e) {
          var $target = jQuery(e.target);
          if (
            jQuery('body').hasClass('offcanvas-menu') &&
            !$target.closest('.site-mobile-menu').length &&
            !$target.is('.site-menu-toggle')
          ) {
            jQuery('body').removeClass('offcanvas-menu');
          }
        });
    };

    var siteSticky = function () {
      if (jQuery.fn.sticky) {
        jQuery(".js-sticky-header").sticky({ topSpacing: 0 });
      }
    };
    bindSiteMenuToggle();
    siteSticky();
  
    var siteMenuClone = function () {
      jQuery('.site-mobile-menu-body > .site-nav-wrap').remove();

      jQuery('.js-clone-nav').each(function () {
        var $this = jQuery(this);
        $this.clone().attr('class', 'site-nav-wrap').appendTo('.site-mobile-menu-body');
      });
  
  
      setTimeout(function () {
  
        var counter = 0;
        jQuery('.site-mobile-menu .has-children').each(function () {
          var $this = jQuery(this);

          $this.find('> .arrow-collapse').remove();
          $this.prepend('<span class="arrow-collapse collapsed">');
  
          $this.find('.arrow-collapse').attr({
            'data-toggle': 'collapse',
            'data-target': '#collapseItem' + counter,
          });
  
          $this.find('> ul').attr({
            'class': 'collapse',
            'id': 'collapseItem' + counter,
          });
  
          counter++;
  
        });
  
      }, 1000);
  
      jQuery('body').on('click', '.arrow-collapse', function (e) {
        var $this = jQuery(this);
        if ($this.closest('li').find('.collapse').hasClass('show')) {
          $this.removeClass('active');
        } else {
          $this.addClass('active');
        }
        e.preventDefault();
  
      });
  
      jQuery(window).resize(function () {
        var $this = jQuery(this),
          w = $this.width();
  
        if (w > 768) {
          if (jQuery('body').hasClass('offcanvas-menu')) {
            jQuery('body').removeClass('offcanvas-menu');
          }
        }
      })
  
      // click outisde offcanvas
      jQuery(document).mouseup(function (e) {
        var container = jQuery(".site-mobile-menu");
        if (!container.is(e.target) && container.has(e.target).length === 0) {
          if (jQuery('body').hasClass('offcanvas-menu')) {
            jQuery('body').removeClass('offcanvas-menu');
          }
        }
      });
    };
    siteMenuClone();
  
  });
  
  
  jQuery(function () {
    jQuery('.has-children > a').on("click", function (e) {
      e.preventDefault();
    });
  });
  
  var gallery;
  var lightbox;
  
  function filterIsotope(filter, gallery) {
    var filter = filter || '*';
    gallery.isotope({
      filter: filter,
    });
  }
  
  function lightboxFilter(filter, lightbox) {
    var filter = filter || '*';
    lightbox.magnificPopup({
      delegate: filter + '>a',
      type: 'image',
      gallery: {
        enabled: true,
      }
    });
  }
  
  
  jQuery(window).on("load", function () {
  
    gallery = jQuery('.artist-gallery');
    lightbox = jQuery('.image-gallery');
    image_gallery = jQuery('.image-gallery');
  
    filterIsotope(".all", gallery);
    filterIsotope(".gallery-image", image_gallery);
    lightboxFilter("*", lightbox);
  
  });
  
  jQuery(document).on("click", ".masonry-filter-list li", function(){
    
    jQuery(".masonry-filter-list li").removeClass("active");
    jQuery(this).addClass("active");
    var category = "." + jQuery(this).data("filter");
    filterIsotope(category, gallery);
  })
  
  
  
  jQuery(".heroContentDiv").ready(function(){
  
    masterTL = gsap.timeline()
        // .from('.heroContentCodruLogo', {duration: 1, opacity: 0, scale: 1, ease: "in"})
        // .from('.heroContentPadureaBistra', {duration: 1, opacity: 0, scale: 1, ease: "in"})
        // .from(".underLocDate", {duration: 1, opacity: 0, scale: 1, ease: "in"})
        .from('.heroDescription', {duration: 1, opacity: 0, ease: "in"})
  
  });
  
  jQuery(document).ready(function(){
    var masterTL = gsap.timeline();
  
    jQuery(".valueRepeater").each(function(i) {
      var repeaterTL = gsap.timeline().from(this, {duration: 1, opacity: 0, scale: 1, ease: "in"});
      masterTL.add(repeaterTL);
    });
  
    // var ctrl = new ScrollMagic.Controller();
  
    // // Create scenes in jQuery each() loop
    // $(".valueRepeater").each(function(i) {
    //   var inner = $(this).find(".value-step");
    //   var outer = $(this).find(".value-text");
    //   var tl = new TimelineMax();
      
    //   tl.from(outer, 0.25, { scaleX: 0 });
    //   tl.from(inner, 0.65, { yPercent: 100, ease: Back.easeOut });
      
    //   new ScrollMagic.Scene({
    //     triggerElement: this,
    //     triggerHook: 0.15
    //   })
    //     .setTween(tl)
    //     .addIndicators({
    //       colorTrigger: "white",
    //       colorStart: "white",
    //       colorEnd: "white",
    //       indent: 40
    //     })
    //     .addTo(ctrl);
    // });
    
  
  })
  
  
  
  // var offset = jQuery(':target').offset();
  // var scrollto = offset.top - 60; // minus fixed header height
  // jQuery('html, body').animate({scrollTop:scrollto}, 0);