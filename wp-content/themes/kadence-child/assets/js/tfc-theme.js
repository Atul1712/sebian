// Carousel
jQuery(document).ready(function () {
    jQuery('.owl-carousel').owlCarousel({
        loop: true,
        margin: 15,
        autoplay: true,
        autoplayTimeout: 5000,
        autoplayHoverPause: true,
        responsive: {
            0: {
                items: 1
            },
            640: {
                items: 2
            },
            1000: {
                items: 3
            }
        }
        });

    // WooCommerce Category display shortcode JS
    jQuery(document).ready(function($) {
        $('.tfc-woo-products-container').each(function() { // Renaming this to tfc-woo-categories-container would be better, but keeping for minimal CSS changes
            var $container = $(this);
            var parentCategorySlug = $container.data('category-slug'); // Renamed from categorySlug
            var categoriesPerPage = $container.data('products-per-page'); // Renamed from productsPerPage

            function loadCategories(paged) { // Renamed from loadProducts
                $container.addClass('loading'); // Add a loading indicator
                $.ajax({
                    url: tfc_woo_ajax_object.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'tfc_load_woocommerce_categories', // Changed AJAX action
                        parent_category_slug: parentCategorySlug, // Changed parameter name
                        categories_per_page: categoriesPerPage, // Changed parameter name
                        paged: paged
                    },
                    success: function(response) {
                        if (response.success) {
                            $container.html(response.data.html);
                            // Scroll to the top of the categories container after loading new categories
                            $('html, body').animate({
                                scrollTop: $container.offset().top - 100 // Adjust offset as needed
                            }, 500);
                        } else {
                            $container.html('<p>' + (response.data || 'Error loading categories.') + '</p>');
                        }
                    },
                    error: function() {
                        $container.html('<p>Error loading categories.</p>');
                    },
                    complete: function() {
                        $container.removeClass('loading'); // Remove loading indicator
                    }
                });
            }

            // Initial load of categories
            loadCategories(1);

            // Handle pagination clicks
            $container.on('click', '.woocommerce-pagination a', function(e) {
                e.preventDefault();
                var paged = $(this).text(); // Get the page number from the link text
                // Adjust for prev/next links if they don't have a number
                if ($(this).hasClass('prev') && $container.find('.woocommerce-pagination .current').length) {
                    paged = parseInt($container.find('.woocommerce-pagination .current').text()) - 1;
                } else if ($(this).hasClass('next') && $container.find('.woocommerce-pagination .current').length) {
                    paged = parseInt($container.find('.woocommerce-pagination .current').text()) + 1;
                } else if (!isNaN(parseInt($(this).text()))) {
                    paged = parseInt($(this).text());
                } else {
                    // Fallback for other pagination link types, or if text is not a number
                    var href = $(this).attr('href');
                    var match = href.match(/paged=(\d+)/);
                    if (match && match[1]) {
                        paged = parseInt(match[1]);
                    } else {
                        paged = 1; // Default to page 1 if unable to parse
                    }
                }
                loadCategories(paged); // Changed to loadCategories
            });

            // No category filter buttons needed as per user feedback.
        });
    });
});

// Recipe display shortcode JS
jQuery(document).ready(function($) {
            function load_recipes(category_slug = '', paged = 1) {
                $.ajax({
                    url: tfc_ajax_object.ajax_url, // Use localized AJAX URL
                    type: 'POST',
                    data: {
                        action: 'tfc_load_recipes',
                        category: category_slug,
                        paged: paged
                    },
                    success: function(response) {
                        $('.tfc-recipe-posts-container').html(response);
                    }
                });
            }

    // Initial load: activate the first category and load its recipes (page 1)
    const $firstCategoryButton = $('.tfc-recipe-categories .tfc-category-button:first');
    if ($firstCategoryButton.length) {
        $firstCategoryButton.addClass('active');
        load_recipes($firstCategoryButton.data('category-slug'), 1);
    } else {
        // If no categories, still attempt to load recipes (will show "No recipes found")
        load_recipes('', 1);
    }

    // Category button click handler
    $('.tfc-recipe-categories').on('click', '.tfc-category-button', function() {
        $('.tfc-category-button').removeClass('active');
        $(this).addClass('active');
        const category_slug = $(this).data('category-slug');
        load_recipes(category_slug, 1); // Load first page for new category
    });

    // Pagination link click handler (delegated to parent container)
    $('.tfc-recipe-posts-container').on('click', '.tfc-pagination-link', function(e) {
        e.preventDefault();
        const category_slug = $('.tfc-recipe-categories .tfc-category-button.active').data('category-slug');
        const paged = $(this).data('paged');
        load_recipes(category_slug, paged);
    });
});

// Default Post display shortcode JS
jQuery(document).ready(function($) {
    function load_default_posts(category_slug = '', paged = 1) {
        $.ajax({
            url: tfc_ajax_object.ajax_url, // Use localized AJAX URL
            type: 'POST',
            data: {
                action: 'tfc_load_default_posts', // New AJAX action for default posts
                category: category_slug,
                paged: paged
            },
            success: function(response) {
                $('.tfc-default-post-container').html(response); // Target new container
            }
        });
    }

    // Initial load: activate the first category and load its posts (page 1)
    const $firstDefaultCategoryButton = $('.tfc-default-post-categories .tfc-category-button:first');
    if ($firstDefaultCategoryButton.length) {
        $firstDefaultCategoryButton.addClass('active');
        load_default_posts($firstDefaultCategoryButton.data('category-slug'), 1);
    } else {
        // If no categories, still attempt to load posts
        load_default_posts('', 1);
    }

    // Category button click handler for default posts
    $('.tfc-default-post-categories').on('click', '.tfc-category-button', function() {
        $('.tfc-default-post-categories .tfc-category-button').removeClass('active');
        $(this).addClass('active');
        const category_slug = $(this).data('category-slug');
        load_default_posts(category_slug, 1); // Load first page for new category
    });

    // Pagination link click handler for default posts (delegated to parent container)
    $('.tfc-default-post-container').on('click', '.tfc-pagination-link', function(e) {
        e.preventDefault();
        const category_slug = $('.tfc-default-post-categories .tfc-category-button.active').data('category-slug');
        const paged = $(this).data('paged');
        load_default_posts(category_slug, paged);
    });
});

jQuery(document).ready(function($){
        $('.tfc_addtocart a.button').each(function(){
            // Prepend one correct Font Awesome 6 cart icon
            $(this).prepend('<i class="fas fa-cart-shopping" style="margin-right:6px;"></i>');
        });

        // Filter toggle functionality
        var $filterSidebar = $('.tfc-filter-sidebar');
        var $toggleButton = $('.tfc-toggle-filters');
        var $collectionsHeading = $filterSidebar.find('h3'); // Select the h3 inside the sidebar
        var $filterForm = $('#tfc-filter-form');

        $toggleButton.on('click', function() {
            // Toggle both the heading and the form
            $collectionsHeading.slideToggle('fast');
            $filterForm.slideToggle('fast', function() {
                if ($filterForm.is(':visible')) {
                    $toggleButton.contents().filter(function() {
                        return this.nodeType === 3; // Node.TEXT_NODE
                    }).replaceWith('Hide Filters');
                    $toggleButton.removeClass('filters-hidden');
                } else {
                    $toggleButton.contents().filter(function() {
                        return this.nodeType === 3; // Node.TEXT_NODE
                    }).replaceWith('Show Filters');
                    $toggleButton.addClass('filters-hidden');
                }
            });
        });
    });

jQuery(document).ready(function($) {
            $('#tfc-filter-form input[type="checkbox"]').on('change', function() {
                var $this = $(this);
                // Uncheck all other checkboxes
                $('#tfc-filter-form input[type="checkbox"]').not($this).prop('checked', false);

                var selectedCategory = '';
                if ($this.is(':checked')) {
                    selectedCategory = $this.val();
                }

                var currentUrl = new URL(window.location.href);
                if (selectedCategory) {
                    currentUrl.searchParams.set('product_cat', selectedCategory);
                } else {
                    currentUrl.searchParams.delete('product_cat');
                }
                window.location.href = currentUrl.toString();
            });
        });

        jQuery(document).ready(function($) {
    $(".tfc-read-toggle").on("click", function(e) {
        e.preventDefault();
        var $list = $(this).siblings(".tfc-features-list");
        
        $list.toggleClass("tfc-hidden");
        if ($list.hasClass("tfc-hidden")) {
            $(this).text("Read More");
        } else {
            $(this).text("Read Less");
        }
    });
});


jQuery(document).ready(function($){
    // Open first accordion on load
    var firstItem = $('.tfc-accordion-item').first();
    firstItem.addClass('active');
    firstItem.find('.tfc-accordion-body').show();

    // Click toggle
    $('.tfc-accordion-header').on('click', function(){
        var parent = $(this).closest('.tfc-accordion-item');

        // Close all others
        $('.tfc-accordion-item').not(parent).removeClass('active').find('.tfc-accordion-body').slideUp();

        // Toggle current
        parent.toggleClass('active');
        parent.find('.tfc-accordion-body').slideToggle();
    });
});


jQuery(document).ready(function($) {
  $('.tfc-ingredients-wrapper').each(function() {
    var $root = $(this);
    var baseServing = parseFloat($root.data('base-serving')) || 1;
    var currentServing = baseServing;

    var $btnInc = $root.find('.tfc-serving-increase');
    var $btnDec = $root.find('.tfc-serving-decrease');
    var $spanCount = $root.find('.tfc-serving-count');
    var $toggleBtns = $root.find('.tfc-toggle-btn');

    function formatNumber(n) {
      if (Math.abs(n - Math.round(n)) < 0.00001) return String(Math.round(n));
      if (Math.abs(n) < 10) return n.toFixed(1);
      return n.toFixed(2);
    }

    function updateQuantities() {
      $spanCount.text(currentServing);
      $root.find('.tfc-ingredient-item').each(function() {
        var $li = $(this);
        var baseMetric = parseFloat($li.data('base-metric'));
        var baseUS = parseFloat($li.data('base-us'));
        var metricUnit = $li.data('metric-unit') || '';
        var usUnit = $li.data('us-unit') || '';

        if (!isNaN(baseMetric)) {
          var newMetric = (baseMetric / baseServing) * currentServing;
          $li.find('.tfc-metric-qty').text(formatNumber(newMetric) + (metricUnit ? ' ' + metricUnit : ''));
        }
        if (!isNaN(baseUS)) {
          var newUS = (baseUS / baseServing) * currentServing;
          $li.find('.tfc-us-qty').text(formatNumber(newUS) + (usUnit ? ' ' + usUnit : ''));
        }
      });
    }

    // Increment / Decrement
    $btnInc.on('click', function() {
      currentServing++;
      updateQuantities();
    });

    $btnDec.on('click', function() {
      if (currentServing > 1) {
        currentServing--;
        updateQuantities();
      }
    });

    // Toggle units
    $toggleBtns.on('click', function() {
      $toggleBtns.removeClass('active');
      $(this).addClass('active');
      var unit = $(this).data('unit');
      if (unit === 'metric') {
        $root.find('.tfc-metric-qty').show();
        $root.find('.tfc-us-qty').hide();
      } else {
        $root.find('.tfc-metric-qty').hide();
        $root.find('.tfc-us-qty').show();
      }
    });

    updateQuantities();
  });
});


jQuery(document).ready(function () {
    jQuery(".tfc_footer_accordion_company").click(function () {
        jQuery(".tfc_footernavmenu").toggle();
        jQuery('.tfc_footer_accordion_company').toggleClass('sign');
    })
    jQuery(".tfc_footer_accordion_links").click(function () {
        jQuery(".tfc_footernavmenuquick").toggle();
        jQuery('.tfc_footer_accordion_links').toggleClass('sign');
    })
	 jQuery(".tfc_footer_accordion_customer").click(function () {
        jQuery(".tfc_footernavcustomermenu").toggle();
        jQuery('.tfc_footer_accordion_customer').toggleClass('sign');
    })
});

