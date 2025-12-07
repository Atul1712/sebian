<?php
/**
 * Kadence functions and definitions
 *
 * This file must be parseable by PHP 5.2.
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package kadence
 */


function kadence_child_enqueue_scripts() {
    // Enqueue styles first
    wp_enqueue_style('kadence-child-style', get_stylesheet_directory_uri() . '/style.css', array(), microtime());
    wp_enqueue_style('owlcarousel-style', get_stylesheet_directory_uri() . '/css/owl.carousel.min.css', array(), '2.3.4');
    wp_enqueue_style('owlcarousel-custom', get_stylesheet_directory_uri() . '/css/owl.theme.default.min.css', array(), '2.3.4');
    // Scripts 
    wp_enqueue_script('jquery'); // Make sure jQuery is loaded first
    wp_enqueue_script('fontawesome-js', get_stylesheet_directory_uri() . '/assets/fontawesome/fontawesome.js', array('jquery'), '1.0', true);
    if ( ! wp_style_is( 'font-awesome', 'enqueued' ) ) {
        wp_enqueue_style( 'font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css' );
    }
    
    // Owl Carousel
    wp_enqueue_script('owlcarousel', get_stylesheet_directory_uri() . '/assets/js/owl.carousel.min.js', array('jquery'), '2.3.4', true);
    
    // theme JS
    wp_enqueue_script('kadence-js', get_stylesheet_directory_uri() . '/assets/js/tfc-theme.js', array('jquery', 'owlcarousel'), '1.0', true);
    
    // Localize script for AJAX URL
    wp_localize_script(
        'kadence-js',
        'tfc_ajax_object',
        array( 'ajax_url' => admin_url( 'admin-ajax.php' ) )
    );

}
add_action('wp_enqueue_scripts', 'kadence_child_enqueue_scripts', 20);

add_action('wp_head', 'tfc_add_product_bg_colors_final');
function tfc_add_product_bg_colors_final() {

    $args = array(
        'post_type'      => 'product',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'fields'         => 'ids',
    );

    $products = get_posts($args);
    if (empty($products)) return;

    echo '<style id="tfc-product-bg-style">';
    
    foreach ($products as $product_id) {
        $bg_color = get_field('product_image_background', $product_id);

        if ($bg_color) {

            /* 🌎 Default - Apply full background everywhere (Shop, Category, etc.) */
            echo '
                ul.products li.product.post-' . $product_id . ' .kb-row-layout-wrap,
                .post-' . $product_id . ' .woocommerce-loop-product__link,
                .post-' . $product_id . ' .product-inner,
                .wp-block-kadence-products .wc-block-grid__product.post-' . $product_id . ',
                .wp-block-kadence-products .wc-block-grid__product.post-' . $product_id . ' .wc-block-grid__product-inner {
                    background-color: ' . esc_attr($bg_color) . ' !important;
                }
            ';

            /* 🎯 In `.tfc_youmaylike` — only image background */
            echo '
                .tfc_youmaylike .product.post-' . $product_id . ',
                .tfc_youmaylike .product.post-' . $product_id . ' .kb-row-layout-wrap {
                    background-color: transparent !important;
                }

                .tfc_youmaylike .post-' . $product_id . ' img {
                    background-color: ' . esc_attr($bg_color) . ' !important;
                }
            ';

            /* 🛒 Single Product Page - `.tfc_mainproduct` */
            echo '
                .tfc_mainproduct .product_image .kadence-product-gallery-main {
                    background-color: ' . esc_attr($bg_color) . ' !important;
                }
            ';
        }
    }

    echo '</style>';
}

// Exclude current product from product queries
add_filter('woocommerce_shortcode_products_query', 'exclude_current_product_from_loop', 10, 2);
function exclude_current_product_from_loop($query_args, $attributes) {
    if (is_product()) {
        $current_id = get_the_ID();
        
        if (!isset($query_args['post__not_in'])) {
            $query_args['post__not_in'] = array();
        }
        
        $query_args['post__not_in'][] = $current_id;
    }
    
    return $query_args;
}


// Register custom sale badge shortcode
add_shortcode( 'tfc_sale_badge', 'tfc_sale_badge_shortcode' );
function tfc_sale_badge_shortcode( $atts ) {
    $atts = shortcode_atts( array(
        'id' => get_the_ID(), // default to current product
    ), $atts, 'tfc_sale_badge' );

    $product_id = intval( $atts['id'] );
    $product    = wc_get_product( $product_id );

    if ( ! $product ) {
        return '';
    }

    if ( $product->is_on_sale() ) {
        // WooCommerce core function outputs the badge markup
        ob_start();
        woocommerce_show_product_loop_sale_flash();
        return ob_get_clean();
    }

    return '';
}



// Sidebar Product Filter (uses main WooCommerce query)
function tfc_filter_sidebar_shortcode() {
    ob_start(); ?>

    <aside class="tfc-filter-sidebar">
        <button class="tfc-toggle-filters">Hide Filters<i class="fas fa-sliders-h" style="margin-right: 8px;"></i></button>
        <h3>Collections</h3>
        <form method="GET" id="tfc-filter-form">
            <?php
            $terms = get_terms([
                'taxonomy'   => 'product_cat',
                'hide_empty' => true,
            ]);

            if (!empty($terms)) {
                $uncategorized_term = null;
                $other_terms = [];

                foreach ($terms as $term) {
                    if ($term->slug === 'uncategorized') {
                        $uncategorized_term = $term;
                    } else {
                        $other_terms[] = $term;
                    }
                }

                // Sort other terms alphabetically
                usort($other_terms, function($a, $b) {
                    return strcmp($a->name, $b->name);
                });

                // Add uncategorized to the end if it exists
                if ($uncategorized_term) {
                    $other_terms[] = $uncategorized_term;
                }

                foreach ($other_terms as $term) {
                    $checked = (isset($_GET['product_cat']) && in_array($term->slug, explode(',', $_GET['product_cat']))) ? 'checked' : '';
                    echo '<label><input type="checkbox" name="product_cat[]" value="'.esc_attr($term->slug).'" '.$checked.'><span>'.$term->name.'</span></label><br>';
                }
            }
            ?>
        </form>
    </aside>

    <?php
    return ob_get_clean();
}
add_shortcode('tfc_filter_sidebar', 'tfc_filter_sidebar_shortcode');


// ==========================
// Register Recipes CPT
// ==========================
function tfc_register_recipes() {

    $labels = array(
        'name'                  => __( 'Recipes', 'textdomain' ),
        'singular_name'         => __( 'Recipe', 'textdomain' ),
        'menu_name'             => __( 'Recipes', 'textdomain' ),
        'name_admin_bar'        => __( 'Recipe', 'textdomain' ),
        'add_new'               => __( 'Add New Recipe', 'textdomain' ),
        'add_new_item'          => __( 'Add New Recipe', 'textdomain' ),
        'new_item'              => __( 'New Recipe', 'textdomain' ),
        'edit_item'             => __( 'Edit Recipe', 'textdomain' ),
        'view_item'             => __( 'View Recipe', 'textdomain' ),
        'all_items'             => __( 'All Recipes', 'textdomain' ),
        'search_items'          => __( 'Search Recipes', 'textdomain' ),
        'not_found'             => __( 'No recipes found.', 'textdomain' ),
        'not_found_in_trash'    => __( 'No recipes found in Trash.', 'textdomain' ),
    );

    $args = array(
        'labels'             => $labels,
        'public'             => true,
        'publicly_queryable' => true,
        'show_ui'            => true,
        'show_in_menu'       => true,
        'menu_icon'          => 'dashicons-carrot',
        'query_var'          => true,
        'rewrite'            => array( 'slug' => 'recipe-item' ), // 🔹 changed slug to avoid conflicts
        'capability_type'    => 'post',
        'has_archive'        => true,
        'hierarchical'       => false,
        'menu_position'      => 5,
        'supports'           => array( 'title', 'editor', 'thumbnail', 'excerpt', 'comments', 'custom-fields' ),
        'show_in_rest'       => true,
    );

    register_post_type( 'recipe_item', $args );
}
add_action( 'init', 'tfc_register_recipes' );


// ==========================
// Register Recipe Categories
// ==========================
function tfc_register_recipe_categories() {

    $labels = array(
        'name'              => __( 'Recipe Categories', 'textdomain' ),
        'singular_name'     => __( 'Recipe Category', 'textdomain' ),
        'search_items'      => __( 'Search Recipe Categories', 'textdomain' ),
        'all_items'         => __( 'All Recipe Categories', 'textdomain' ),
        'parent_item'       => __( 'Parent Recipe Category', 'textdomain' ),
        'parent_item_colon' => __( 'Parent Recipe Category:', 'textdomain' ),
        'edit_item'         => __( 'Edit Recipe Category', 'textdomain' ),
        'update_item'       => __( 'Update Recipe Category', 'textdomain' ),
        'add_new_item'      => __( 'Add New Recipe Category', 'textdomain' ),
        'new_item_name'     => __( 'New Recipe Category Name', 'textdomain' ),
        'menu_name'         => __( 'Recipe Categories', 'textdomain' ),
    );

    $args = array(
        'hierarchical'      => true,
        'labels'            => $labels,
        'show_ui'           => true,
        'show_admin_column' => true,
        'query_var'         => true,
        'rewrite'           => array( 'slug' => 'recipe-category' ),
        'show_in_rest'      => true,
    );

    register_taxonomy( 'recipe_category', array( 'recipe_item' ), $args );
}
add_action( 'init', 'tfc_register_recipe_categories' );


// ==========================
// Register Recipe Tags
// ==========================
function tfc_register_recipe_tags() {

    $labels = array(
        'name'                       => __( 'Recipe Tags', 'textdomain' ),
        'singular_name'              => __( 'Recipe Tag', 'textdomain' ),
        'search_items'               => __( 'Search Recipe Tags', 'textdomain' ),
        'popular_items'              => __( 'Popular Recipe Tags', 'textdomain' ),
        'all_items'                  => __( 'All Recipe Tags', 'textdomain' ),
        'edit_item'                  => __( 'Edit Recipe Tag', 'textdomain' ),
        'update_item'                => __( 'Update Recipe Tag', 'textdomain' ),
        'add_new_item'               => __( 'Add New Recipe Tag', 'textdomain' ),
        'new_item_name'              => __( 'New Recipe Tag Name', 'textdomain' ),
        'separate_items_with_commas' => __( 'Separate recipe tags with commas', 'textdomain' ),
        'add_or_remove_items'        => __( 'Add or remove recipe tags', 'textdomain' ),
        'choose_from_most_used'      => __( 'Choose from the most used recipe tags', 'textdomain' ),
        'menu_name'                  => __( 'Recipe Tags', 'textdomain' ),
    );

    $args = array(
        'hierarchical'          => false,
        'labels'                => $labels,
        'show_ui'               => true,
        'show_admin_column'     => true,
        'update_count_callback' => '_update_post_term_count',
        'query_var'             => true,
        'rewrite'               => array( 'slug' => 'recipe-tag' ),
        'show_in_rest'          => true,
    );

    register_taxonomy( 'recipe_tag', array( 'recipe_item' ), $args );
}
add_action( 'init', 'tfc_register_recipe_tags' );


// ==========================
// Flush rewrite rules on activation
// ==========================
function tfc_flush_rewrite_on_activate() {
    tfc_register_recipes();
    tfc_register_recipe_categories();
    tfc_register_recipe_tags();
    flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'tfc_flush_rewrite_on_activate' );

/**
 * Shortcode to display recipe categories and posts.
 * [tfc_recipe_display]
 */
function tfc_recipe_display_shortcode() {
    ob_start();

    // 1. Get all categories for the 'recipe' post type
    $categories = get_terms( array(
        'taxonomy'   => 'recipe_category', // Use the new custom taxonomy
        'hide_empty' => true,
    ) );

    if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) {
        echo '<div class="tfc-recipe-categories">';
        // Removed the "All" button as per user feedback
        foreach ( $categories as $category ) {
            echo '<button class="tfc-category-button" data-category-slug="' . esc_attr( $category->slug ) . '">' . esc_html( $category->name ) . '</button>';
        }
        echo '</div>';
    }

    echo '<div class="tfc-recipe-posts-container">';
    // Posts will be loaded here via AJAX or initially rendered
    echo '</div>';

    // JavaScript for AJAX filtering and pagination is now in tfc-theme.js
    return ob_get_clean();
}
add_shortcode( 'tfc_recipe_display', 'tfc_recipe_display_shortcode' );

/**
 * AJAX handler to load recipes based on category and pagination.
 */
function tfc_load_recipes_ajax_handler() {
    $category_slug = isset( $_POST['category'] ) ? sanitize_text_field( $_POST['category'] ) : '';
    $paged         = isset( $_POST['paged'] ) ? intval( $_POST['paged'] ) : 1;

    $args = array(
        'post_type'      => 'recipe_item',
        'posts_per_page' => 8, 
        'post_status'    => 'publish',
        'paged'          => $paged,
    );

    if ( ! empty( $category_slug ) ) {
        $args['tax_query'] = array(
            array(
                'taxonomy' => 'recipe_category', // Use the new custom taxonomy
                'field'    => 'slug',
                'terms'    => $category_slug,
            ),
        );
    }

    $recipes = new WP_Query( $args );

    if ( $recipes->have_posts() ) {
        while ( $recipes->have_posts() ) {
            $recipes->the_post();
            $recipe_ingredients_title = get_field('recipe_ingredients_title'); // ACF field
            $recipe_ingredients_content = get_field('recipe_ingredients_content'); // ACF field
            ?>
            <div class="tfc-recipe-card">
                <?php if ( has_post_thumbnail() ) : ?>
                    <div class="tfc-recipe-image">
                        <?php the_post_thumbnail( 'medium' ); ?>
                    </div>
                <?php endif; ?>
                <h3 class="tfc-recipe-title"><?php the_title(); ?></h3>
                <?php if ( $recipe_ingredients_content ) : ?>
                    <p class="tfc-recipe-ingredients"><strong>Ingredients:</strong> <?php echo esc_html( $recipe_ingredients_content ); ?></p>
                <?php endif; ?>
                <a href="<?php the_permalink(); ?>" class="tfc-recipe-button">See The Recipe</a>
            </div>
            <?php
        }
        wp_reset_postdata();

        // Pagination
        $total_pages = $recipes->max_num_pages;
        if ( $total_pages > 1 ) {
            echo '<div class="tfc-pagination">';
            for ( $i = 1; $i <= $total_pages; $i++ ) {
                $current_class = ( $i == $paged ) ? 'active' : '';
                echo '<a href="#" class="tfc-pagination-link ' . esc_attr( $current_class ) . '" data-paged="' . esc_attr( $i ) . '">' . esc_html( $i ) . '</a>';
            }
            echo '</div>';
        }

    } else {
        echo '<p>No recipes found.</p>';
    }

    wp_die(); // Always die at the end of AJAX callbacks
}
add_action( 'wp_ajax_tfc_load_recipes', 'tfc_load_recipes_ajax_handler' );
add_action( 'wp_ajax_nopriv_tfc_load_recipes', 'tfc_load_recipes_ajax_handler' );


/**
 * Shortcode to display default post categories and posts.
 * [tfc_default_posts_display]
 */
function tfc_default_posts_display_shortcode() {
    ob_start();

    // 1. Get all categories for the 'post' post type
    $categories = get_terms( array(
        'taxonomy'   => 'category', // Default post category taxonomy
        'hide_empty' => true,
        'exclude'    => get_cat_ID( 'Uncategorized' ), // Exclude 'Uncategorized' category
    ) );

    if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) {
        echo '<div class="tfc-default-post-categories tfc-recipe-categories">'; // Reusing recipe categories class for styling
        foreach ( $categories as $category ) {
            echo '<button class="tfc-category-button" data-category-slug="' . esc_attr( $category->slug ) . '">' . esc_html( $category->name ) . '</button>';
        }
        echo '</div>';
    }

    echo '<div class="tfc-default-post-container">'; // Removed tfc-recipe-posts-container class
    // Posts will be loaded here via AJAX or initially rendered
    echo '</div>';

    return ob_get_clean();
}
add_shortcode( 'tfc_default_posts_display', 'tfc_default_posts_display_shortcode' );

/**
 * AJAX handler to load default posts based on category and pagination.
 */
function tfc_load_default_posts_ajax_handler() {
    $category_slug = isset( $_POST['category'] ) ? sanitize_text_field( $_POST['category'] ) : '';
    $paged         = isset( $_POST['paged'] ) ? intval( $_POST['paged'] ) : 1;

    $args = array(
        'post_type'      => 'post', // Default post type
        'posts_per_page' => 8,
        'post_status'    => 'publish',
        'paged'          => $paged,
        'category__not_in' => array( 1 ), // Exclude 'Uncategorized' category (ID 1)
    );

    if ( ! empty( $category_slug ) ) {
        $args['tax_query'] = array(
            array(
                'taxonomy' => 'category', // Default post category taxonomy
                'field'    => 'slug',
                'terms'    => $category_slug,
            ),
        );
    } else {
        // If no specific category is requested, ensure 'uncategorized' is still excluded.
        // This is already handled by 'category__not_in' in the base $args,
        // but keeping this structure for clarity if more complex exclusions were needed.
    }

    $default_posts = new WP_Query( $args );

    if ( $default_posts->have_posts() ) {
        while ( $default_posts->have_posts() ) {
            $default_posts->the_post();
            ?>
            <div class="tfc-recipe-card"> <!-- Reusing recipe card class for styling -->
                <?php if ( has_post_thumbnail() ) : ?>
                    <div class="tfc-recipe-image">
                        <?php the_post_thumbnail( 'medium' ); ?>
                    </div>
                <?php endif; ?>
                <h3 class="tfc-recipe-title"><?php the_title(); ?></h3>
                <div class="tfc-post-meta">
                    <span class="tfc-post-author"><?php the_author(); ?></span>
                    <span class="tfc-post-date"><?php echo get_the_date(); ?></span>
                </div>
                <div class="tfc-recipe-excerpt">
                    <?php the_excerpt(); ?>
                </div>
                <a href="<?php the_permalink(); ?>" class="post-more-link">Read More <i class="fas fa-arrow-right"></i></a>
            </div>
            <?php
        }
        wp_reset_postdata();

        // Pagination
        $total_pages = $default_posts->max_num_pages;
        if ( $total_pages > 1 ) {
            echo '<div class="tfc-pagination">';
            for ( $i = 1; $i <= $total_pages; $i++ ) {
                $current_class = ( $i == $paged ) ? 'active' : '';
                echo '<a href="#" class="tfc-pagination-link ' . esc_attr( $current_class ) . '" data-paged="' . esc_attr( $i ) . '">' . esc_html( $i ) . '</a>';
            }
            echo '</div>';
        }

    } else {
        echo '<p>No posts found.</p>';
    }

    wp_die();
}
add_action( 'wp_ajax_tfc_load_default_posts', 'tfc_load_default_posts_ajax_handler' );
add_action( 'wp_ajax_nopriv_tfc_load_default_posts', 'tfc_load_default_posts_ajax_handler' );


// ==========================
// Shortcode for WooCommerce Categories
// ==========================
function tfc_woocommerce_category_display_shortcode( $atts ) {
    ob_start();

    $atts = shortcode_atts( array(
        'category_slug'    => '',
        'products_per_page' => 4,
        'image_url'        => '',
        'description'      => '',
    ), $atts, 'tfc_woocommerce_category_display' );

    $category_slug     = sanitize_text_field( $atts['category_slug'] );
    $products_per_page = intval( $atts['products_per_page'] );
    $image_url         = esc_url( $atts['image_url'] );
    $description       = wp_kses_post( $atts['description'] );

    $is_all_categories = empty( $category_slug );
    $term              = null;

    if ( ! $is_all_categories ) {
        // 🚫 Prevent uncategorized from showing via shortcode
        $uncategorized_id   = get_option( 'default_product_cat' );
        $uncategorized_term = get_term( $uncategorized_id, 'product_cat' );

        if ( $uncategorized_term && $category_slug === $uncategorized_term->slug ) {
            return '<p>This category is not available.</p>';
        }

        $term = get_term_by( 'slug', $category_slug, 'product_cat' );
        if ( ! $term ) {
            return '<p>WooCommerce category not found.</p>';
        }
    }

    // Category Header
    echo '<div class="tfc-woo-category-content">';
    if ( ! empty( $description ) ) {
        echo '<div class="tfc-woo-category-description">' . $description . '</div>';
    } elseif ( ! $is_all_categories && ! empty( $term->description ) ) {
        echo '<div class="tfc-woo-category-description">' . wpautop( wp_kses_post( $term->description ) ) . '</div>';
    }
    echo '</div>'; // .tfc-woo-category-content

    // Category Container (will display category cards via AJAX)
    echo '<div class="tfc-woo-products-container" data-category-slug="' . esc_attr( $category_slug ) . '" data-products-per-page="' . esc_attr( $products_per_page ) . '">';
    echo '</div>';

    // Localize script for AJAX handling
    wp_localize_script(
        'kadence-js',
        'tfc_woo_ajax_object',
        array( 'ajax_url' => admin_url( 'admin-ajax.php' ) )
    );

    return ob_get_clean();
}
add_shortcode( 'tfc_woocommerce_category_display', 'tfc_woocommerce_category_display_shortcode' );


// ==========================
// AJAX Handler to Load WooCommerce Categories
// ==========================
function tfc_load_woocommerce_categories_ajax_handler() {
    $parent_category_slug = isset( $_POST['parent_category_slug'] ) ? sanitize_text_field( $_POST['parent_category_slug'] ) : '';
    $paged                = isset( $_POST['paged'] ) ? intval( $_POST['paged'] ) : 1;
    $categories_per_page  = isset( $_POST['categories_per_page'] ) ? intval( $_POST['categories_per_page'] ) : 12;

    // 🚫 Get uncategorized category ID
    $uncategorized_id = get_option( 'default_product_cat' );

    $args = array(
        'taxonomy'   => 'product_cat',
        'hide_empty' => true,
        'number'     => $categories_per_page,
        'offset'     => ( $paged - 1 ) * $categories_per_page,
        'orderby'    => 'name',
        'order'      => 'ASC',
        'exclude'    => array( $uncategorized_id ), // Exclude uncategorized
    );

    if ( ! empty( $parent_category_slug ) ) {
        $parent_term = get_term_by( 'slug', $parent_category_slug, 'product_cat' );
        if ( $parent_term ) {
            $args['parent'] = $parent_term->term_id;
        }
    } else {
        // Top-level categories only
        $args['parent'] = 0;
    }

    $categories = get_terms( $args );

    $total_categories = wp_count_terms( 'product_cat', array(
        'hide_empty' => true,
        'parent'     => ( ! empty( $parent_category_slug ) && isset( $parent_term ) && $parent_term ) ? $parent_term->term_id : 0,
        'exclude'    => array( $uncategorized_id ), // Exclude uncategorized from pagination count too
    ) );

    $total_pages = ceil( $total_categories / $categories_per_page );

    ob_start();

    if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) {
        echo '<ul class="tfc-woo-category-cards">';
        foreach ( $categories as $category ) {
            $thumbnail_id  = get_term_meta( $category->term_id, 'thumbnail_id', true );
            $image         = wp_get_attachment_url( $thumbnail_id );
            $category_link = get_term_link( $category );
            ?>
            <li class="tfc-woo-category-card">
                <a href="<?php echo esc_url( get_permalink( wc_get_page_id('shop') ) . '?product_cat=' . $category->slug ); ?>">
                    <?php if ( $image ) : ?>
                        <div class="tfc-woo-category-image" style="background-image: url('<?php echo esc_url( $image ); ?>');"></div>
                    <?php else : ?>
                        <div class="tfc-woo-category-image no-image"></div>
                    <?php endif; ?>
                    <h3 class="tfc-woo-category-card-title"><?php echo esc_html( $category->name ); ?></h3>
                    <?php if ( $category->description ) : ?>
                        <div class="tfc-woo-category-card-description"><?php echo wpautop( wp_kses_post( $category->description ) ); ?></div>
                    <?php endif; ?>
                    <div class="tfc_categoryshop">
                    <button class="tfc-woo-category-shop-button"><?php _e( 'Shop Now', 'textdomain' ); ?></button>
                    </div>
                </a>
            </li>
            <?php
        }
        echo '</ul>';

        // Pagination
        if ( $total_pages > 1 ) {
            echo '<nav class="woocommerce-pagination">';
            echo paginate_links( apply_filters( 'woocommerce_pagination_args', array(
                'base'         => '#%#%',
                'format'       => '?paged=%#%',
                'add_args'     => false,
                'current'      => max( 1, $paged ),
                'total'        => $total_pages,
                'prev_text'    => '&larr;',
                'next_text'    => '&rarr;',
                'type'         => 'plain',
                'end_size'     => 3,
                'mid_size'     => 3,
            ) ) );
            echo '</nav>';
        }

    } else {
        echo '<p>No categories found.</p>';
    }

    $response = ob_get_clean();
    wp_send_json_success( array( 'html' => $response, 'total_pages' => $total_pages ) );
}
add_action( 'wp_ajax_tfc_load_woocommerce_categories', 'tfc_load_woocommerce_categories_ajax_handler' );
add_action( 'wp_ajax_nopriv_tfc_load_woocommerce_categories', 'tfc_load_woocommerce_categories_ajax_handler' );


function tfc_product_features_shortcode() {
    ob_start();

    if ( have_rows('product_feature') ) : 
        echo '<div class="tfc-product-features">';
        
        while ( have_rows('product_feature') ) : the_row();
            $learn_btn       = get_sub_field('learn_btn');
            $read_blog       = get_sub_field('read_blog');
            $versatile_use   = get_sub_field('versatile_use');
            $see_products    = get_sub_field('see_other_products');

            // Learn Button
            if ( $learn_btn ) {
                echo '<a class="tfc-learn-btn" href="'. esc_url($learn_btn['url']) .'" target="'. esc_attr($learn_btn['target'] ?: '_self') .'">'. esc_html($learn_btn['title']) .'</a>';
            }

            // Links list
            echo '<div class="tfc-features-list">';
            if ( $read_blog ) {
                echo '<li><a href="'. esc_url($read_blog['url']) .'" target="'. esc_attr($read_blog['target'] ?: '_self') .'">'. esc_html($read_blog['title']) .'</a></li>';
            }
            if ( $versatile_use ) {
                echo '<li><a href="'. esc_url($versatile_use['url']) .'" target="'. esc_attr($versatile_use['target'] ?: '_self') .'">'. esc_html($versatile_use['title']) .'</a></li>';
            }
            if ( $see_products ) {
                echo '<li><a href="'. esc_url($see_products['url']) .'" target="'. esc_attr($see_products['target'] ?: '_self') .'">'. esc_html($see_products['title']) .'</a></li>';
            }
            echo '</div>';
        endwhile;

        // Read Less toggle
        echo '<a href="#" class="tfc-read-toggle">Read Less</a>';
        echo '</div>';
    endif;

    return ob_get_clean();
}
add_shortcode('product_features', 'tfc_product_features_shortcode');

// Add Buy Now button after Add to Cart
add_action( 'woocommerce_after_add_to_cart_button', 'tfc_add_buy_now_button' );
function tfc_add_buy_now_button() {
    global $product;
    if ( ! $product ) return;
    echo '<a href="#"
        class="button tfc-buy-now-btn"
        data-product_id="' . esc_attr( $product->get_id() ) . '"
        style="margin-left:10px;">Buy Now</a>';
}

// Handle Buy Now functionality (JS)
add_action( 'wp_footer', 'tfc_buy_now_js' );
function tfc_buy_now_js() {
    if ( ! is_product() ) return;
    ?>
    <script type="text/javascript">
jQuery(document).ready(function($) {
    $('.tfc-buy-now-btn').on('click', function(e) {
        e.preventDefault();
        e.stopPropagation();

        var $thisBtn = $(this),
            $form = $thisBtn.closest('form.cart'),
            productID = $thisBtn.data('product_id'),
            isVariable = $form.find('input.variation_id').length > 0,
            quantity = $form.find('input.qty').val() || 1;

        if (isVariable) {
            var variationID = $form.find('input.variation_id').val();
            if (!variationID || variationID === '0') {
                alert('Please select product options before proceeding.');
                return;
            }
        }

        if ($thisBtn.prop('disabled')) return;
        $thisBtn.prop('disabled', true);

        setTimeout(function() {
            var formData = $form.serializeArray();

            var hasProductId = formData.some(item => item.name === 'add-to-cart');
            if (!hasProductId) {
                formData.push({ name: 'add-to-cart', value: productID });
            }

            var dataString = $.param(formData);

            $.ajax({
                type: 'POST',
                url: wc_add_to_cart_params.ajax_url,
                data: dataString + '&action=tfc_buy_now_add_to_cart',
                success: function(response) {
                    if (response.success) {
                        // Refresh mini cart / fragments
                        $(document.body).trigger('wc_fragment_refresh');

                        // Redirect to checkout immediately
                        window.location.href = "<?php echo esc_url( wc_get_checkout_url() ); ?>";
                    } else {
                        alert('Something went wrong. Please try again.');
                        $thisBtn.prop('disabled', false);
                    }
                },
                error: function() {
                    alert('Something went wrong. Please try again.');
                    $thisBtn.prop('disabled', false);
                }
            });
        }, 150);
    });
});
</script>

    <?php
}

// Handle the AJAX add to cart action
add_action('wp_ajax_tfc_buy_now_add_to_cart', 'tfc_buy_now_add_to_cart');
add_action('wp_ajax_nopriv_tfc_buy_now_add_to_cart', 'tfc_buy_now_add_to_cart');
function tfc_buy_now_add_to_cart() {
    $product_id   = absint($_POST['add-to-cart']);
    $quantity     = !empty($_POST['quantity']) ? absint($_POST['quantity']) : 1;
    $variation_id = !empty($_POST['variation_id']) ? absint($_POST['variation_id']) : 0;
    $variation    = array();

    // Collect variation attributes properly
    if ($variation_id) {
        foreach ($_POST as $key => $value) {
            if (strpos($key, 'attribute_') === 0) {
                $variation[$key] = sanitize_text_field($value);
            }
        }
    }

    $cart_id = WC()->cart->generate_cart_id($product_id, $variation_id, $variation);
    $cart_item_key = WC()->cart->find_product_in_cart($cart_id);

    if (!$cart_item_key) {
        $passed_validation = apply_filters('woocommerce_add_to_cart_validation', true, $product_id, $quantity);
        if ($passed_validation && WC()->cart->add_to_cart($product_id, $quantity, $variation_id, $variation)) {
            // Clear all WooCommerce notices to prevent them from showing on other pages
            wc_clear_notices();
            wp_send_json_success();
        } else {
            wp_send_json_error();
        }
    } else {
        // Clear all WooCommerce notices
        wc_clear_notices();
        wp_send_json_success();
    }
}

// Clear notices after redirecting from Buy Now to prevent them showing on other pages
add_action('template_redirect', 'tfc_clear_buy_now_notices');
function tfc_clear_buy_now_notices() {
    // Clear notices on all pages except product pages to prevent persistent notices
    if (!is_product() && !is_checkout()) {
        wc_clear_notices();
    }
}

// Accordion Shortcode with FontAwesome icon
function tfc_product_accordion_shortcode() {
    ob_start();

    if( have_rows('accordion_group') ): ?>
        <div class="tfc-accordion">

            <?php while( have_rows('accordion_group') ): the_row(); 
                $accordion_title = get_sub_field('accordion_title');
            ?>
                <div class="tfc-accordion-item">
                    <h3 class="tfc-accordion-header">
                        <?php echo esc_html($accordion_title); ?>
                        <i class="fas fa-chevron-right tfc-accordion-arrow"></i>
                    </h3>

                    <?php if( have_rows('accordion_content') ): ?>
                        <div class="tfc-accordion-body">
                            <ul>
                                <?php while( have_rows('accordion_content') ): the_row(); 
                                    $content_title = get_sub_field('accordion_content_title');
                                    $content_desc  = get_sub_field('accordion_content_description');
                                ?>
                                    <li>
                                        <strong><?php echo esc_html($content_title); ?>:</strong> 
                                        <?php echo esc_html($content_desc); ?>
                                    </li>
                                <?php endwhile; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                </div>
            <?php endwhile; ?>

        </div>
    <?php endif;

    return ob_get_clean();
}
add_shortcode('tfc_product_accordion', 'tfc_product_accordion_shortcode');


// Shortcode for Login Button
function custom_login_button_shortcode() {
     if (is_user_logged_in()) {
        // User is logged in - show My Account button
        return '<a href="' . esc_url(wc_get_page_permalink('myaccount')) . '" class="custom-account-btn">My Account</a>';
    } else {
        // User is not logged in - show Login and Sign Up buttons
        $login_button = '<a href="' . esc_url(site_url('/login')) . '" class="custom-login-btn">Login</a>';
        
        return $login_button;
    }
}
add_shortcode('login_button', 'custom_login_button_shortcode');

// Shortcode for Sign Up Button
function custom_signup_button_shortcode() {
   if (is_user_logged_in()) {
        // User is logged in - show My Account button
        return '<a href="' . esc_url(wc_get_page_permalink('myaccount')) . '" class="custom-accounts-btn">My Account</a>';
    } else {
        // User is not logged in - show Login and Sign Up buttons
        $signup_button = '<a href="' . esc_url(site_url('/register')) . '" class="custom-signup-btn">Sign Up</a>';
        
        return $signup_button;
    }
}
add_shortcode('signup_button', 'custom_signup_button_shortcode');

function custom_signup_page_shortcode() {
    ob_start(); ?>

    <div class="custom-signup-wrapper">
        <div class="custom-signup-form">
            <h2>Create an Account</h2>
            <p>Fill in the fields below to begin.</p>

            <button class="btn-email">Sign up by email</button>

            <div class="email-signup-form">
                <form id="custom-register-form" method="POST">
					<div class="tfc_formgroup">
						 <div class="form-group">
                        <input type="text" name="first_name" id="first_name" required placeholder="Name">
                    </div>
					<div class="form-group">
                        <input type="text" name="last_name" id="last_name" required placeholder="Last Name">
                    </div>
					</div>
                    <div class="form-group">
                        <input type="email" name="user_email" id="user_email" required placeholder="example@gmail.com">
                    </div>

                    <div class="form-group password-group">
                        <input type="password" name="password" id="password" required placeholder="example.2584">
                    </div>

                    <div class="form-group password-group">
                        <input type="password" name="confirm_password" id="confirm_password" required placeholder="example.2584">
                    </div>

                    <div class="form-group checkbox-group">
                        <label>
                            <input type="checkbox" name="terms_accept" id="terms_accept" required>
                            <span>I agree to the Terms of service and Privacy policy.</span>
                        </label>
                    </div>

                    <input type="hidden" name="action" value="custom_user_registration_ajax">
                    <button type="submit" class="signup-button">Submit</button>
                </form>
                <div class="form-error"></div>
                <div class="success-message"></div>
            </div>

            <div class="separator">Or</div>



            <div class="tcf-login-social">
    <div class="social-login">
            <?php
            // Check if Nextend Social Login is active and render Google button
            if (class_exists('NextendSocialLogin')) {
                // Include redirect URL directly in the shortcode
                echo do_shortcode('[nextend_social_login provider="google" style="btn-google" class="btn-google redirect="' . wc_get_page_permalink('myaccount') . '"]');
            } else {
                // Fallback button if plugin is not active
                ?>
                <button class="btn-google">
                    <img src="https://img.icons8.com/color/16/000000/google-logo.png" alt="Google" /> Log In with Google
                </button>
                <?php
            }
            ?>
            <button class="btn-facebook">
                <img src="https://img.icons8.com/color/24/000000/facebook-new.png" alt="Facebook" width="20" height="20" />
 Log In with Facebook
            </button>
        </div>
        <div class="bottom-text">
            Already have an Account? <a href="<?php echo site_url('/login')?>">Sign in here.</a>
        </div>
    </div>
        </div>
        </div>

    <script>
        jQuery(document).ready(function($) {
            // Clean URL from nsl_bypass_cache parameter
            if (window.location.href.indexOf('nsl_bypass_cache') > -1) {
                var cleanUrl = window.location.href.split('?')[0];
                window.history.replaceState({}, document.title, cleanUrl);
            }
            
            $('.btn-email').on('click', function(e) {
                e.preventDefault();
                $('.email-signup-form').slideToggle();
            });

            $('#custom-register-form').on('submit', function(e) {
                e.preventDefault();

                $('.form-error').text('');
                $('.success-message').text('');

                const first_name = $('#first_name').val().trim();
				const last_name = $('#last_name').val().trim();
                const email = $('#user_email').val().trim();
                const password = $('#password').val().trim();
                const confirm_password = $('#confirm_password').val().trim();
                const terms_accepted = $('#terms_accept').is(':checked');

                if (!first_name ||!last_name || !email || !password || !confirm_password) {
                    $('.form-error').text('All fields are required.');
                    return;
                }

                if (!validateEmail(email)) {
                    $('.form-error').text('Invalid email address.');
                    return;
                }

                if (!terms_accepted) {
                    $('.form-error').text('You must accept the terms.');
                    return;
                }

                if (password !== confirm_password) {
                    $('.form-error').text('Passwords do not match.');
                    return;
                }

                if (!isStrongPassword(password)) {
                    $('.form-error').text('Password must be at least 8 characters, include uppercase, lowercase, number, and symbol.');
                    return;
                }

                $.ajax({
                    type: 'POST',
                    url: '<?php echo admin_url('admin-ajax.php'); ?>',
                    data: {
                        action: 'custom_user_registration_ajax',
                        first_name,
						last_name,
                        email,
                        password,
                        confirm_password
                    },
                    success: function(response) {
                        if (response.success) {
                            $('.success-message').text('Registration successful! Redirecting to your account...');
                            setTimeout(function() {
                                window.location.href = response.data.redirect_url;
                            }, 2000); // 2 seconds delay
                        } else {
                            $('.form-error').text(response.data);
                        }
                    }
                });
            });

            function validateEmail(email) {
                const re = /^[^@\s]+@[^@\s]+\.[^@\s]+$/;
                return re.test(email);
            }

            function isStrongPassword(password) {
                return /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*#?&^+=-]).{8,}$/.test(password);
            }
        });
    </script>

    <?php return ob_get_clean();
}
add_shortcode('custom_signup_form', 'custom_signup_page_shortcode');

add_action('wp_ajax_nopriv_custom_user_registration_ajax', 'handle_custom_register_form_ajax');
function handle_custom_register_form_ajax() {
    $first_name = sanitize_text_field($_POST['first_name']);
    $last_name = sanitize_text_field($_POST['last_name']);
    $email = sanitize_email($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($password !== $confirm_password) {
        wp_send_json_error('Passwords do not match.');
    }

    if (!is_email($email)) {
        wp_send_json_error('Invalid email format.');
    }

    if (email_exists($email)) {
        wp_send_json_error('Email already registered.');
    }

    $user_id = wp_insert_user([
        'user_login' => $email,
        'user_pass'  => $password,
        'user_email' => $email,
        'first_name' => $first_name,
		'last_name' => $last_name,
        'role'       => 'customer'
    ]);

    if (is_wp_error($user_id)) {
        wp_send_json_error('Registration failed. Please try again.');
    }

    // Auto login
    wp_set_current_user($user_id);
    wp_set_auth_cookie($user_id);

    // Redirect to My Account page
    wp_send_json_success([
        'redirect_url' => wc_get_page_permalink('myaccount')
    ]);
}

// Redirect Nextend Social Login to WooCommerce My Account page - Higher priority (1 instead of 10)
add_filter('nextend_social_login_redirect_url', 'custom_nsl_redirect_to_myaccount', 1, 2);
function custom_nsl_redirect_to_myaccount($redirect_url, $provider) {
    // Redirect to WooCommerce My Account page for all providers (Google, etc.)
    return wc_get_page_permalink('myaccount');
}

// Updated function to clean the URL after social login
add_action('wp_login', 'redirect_after_social_login', 10, 2);
function redirect_after_social_login($user_login, $user) {
    // Check if this login was initiated by Nextend Social Login
    if (isset($_GET['nsl_bypass_cache'])) {
        // Get clean URL without parameters
        $clean_url = wc_get_page_permalink('myaccount');
        wp_redirect($clean_url);
        exit;
    }
}

// Force Nextend Social Login to use our redirect
add_filter('nsl_register_redirect_url', 'custom_nsl_register_redirect', 1, 2);
add_filter('nsl_login_redirect_url', 'custom_nsl_register_redirect', 1, 2);
function custom_nsl_register_redirect($redirect_url, $provider) {
    return wc_get_page_permalink('myaccount');
}

// Add script to clean URL parameters
add_action('wp_footer', 'clean_nsl_url_parameters');
function clean_nsl_url_parameters() {
    ?>
    <script>
    (function() {
        // Check if the URL contains nsl_bypass_cache
        if (window.location.href.indexOf('nsl_bypass_cache') > -1) {
            // Get the base URL without parameters
            var cleanUrl = window.location.href.split('?')[0];
            // Replace the current URL without reloading the page
            window.history.replaceState({}, document.title, cleanUrl);
        }
    })();
    </script>
    <?php
}

// Shortcode for Login Form
function custom_login_form_shortcode() {
    ob_start(); ?>
    <div class="custom-login-wrapper">
        <div class="tcf-login-social">
            <div class="social-login">
                <?php
                if (class_exists('NextendSocialLogin')) {
                    if (NextendSocialLogin::isProviderEnabled('google')) {
                        echo do_shortcode('[nextend_social_login provider="google" redirect="' . wc_get_page_permalink('myaccount') . '"]');
                    } else {
                        ?>
                        <a href="#" class="nsl-button nsl-google">
                            <img src="https://img.icons8.com/color/16/000000/google-logo.png" alt="Google" /> 
                            Log In with Google
                        </a>
                        <?php
                    }

                    if (NextendSocialLogin::isProviderEnabled('facebook')) {
                        echo do_shortcode('[nextend_social_login provider="facebook" redirect="' . wc_get_page_permalink('myaccount') . '"]');
                    } else {
                        ?>
                        <a href="#" class="nsl-button nsl-facebook">
                            <img src="https://img.icons8.com/color/24/000000/facebook-new.png" alt="Facebook" width="20" height="20" /> 
                            Log In with Facebook
                        </a>
                        <?php
                    }
                } else {
                    ?>
                    <a href="#" class="nsl-button nsl-google">
                        <img src="https://img.icons8.com/color/16/000000/google-logo.png" alt="Google" /> 
                        Log In with Google
                    </a>
                    <a href="#" class="nsl-button nsl-facebook">
<img src="https://img.icons8.com/color/48/000000/facebook-new.png" alt="Facebook" width="20" height="20" />
                        Log In with Facebook
                    </a>
                    <?php
                }
                ?>
            </div>

            <!-- OR Separator -->
            <div class="separator"><span>Or</span></div>
        </div>

        <div class="tfc-login-page">
            <div class="tfc-custom-login">
                <form id="custom-login-form">
                    <input type="text" name="login_email" placeholder="Email" required>
                    <div class="password-field" style="position: relative;">
                        <input type="password" name="login_password" id="login_password" placeholder="Password" required>
                        <span class="password-toggle" onclick="togglePassword()">👁️</span>
                    </div>
                    <div class="remember-forgot">
                        <label><input type="checkbox"> Remember Me</label>
                        <a href="<?php echo site_url('/forgot-password'); ?>">Forgot your password?</a>
                    </div>
                    <div class="tfc-login-response">
                        <div class="login-response"></div>
                        <button type="submit">Submit</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="login-footer">
            <p>Don't have an account? <a href="<?php echo site_url('/register'); ?>">Register</a></p>
        </div>
    </div>
    <script>
        // Clean URL from nsl_bypass_cache parameter
        if (window.location.href.indexOf('nsl_bypass_cache') > -1) {
            var cleanUrl = window.location.href.split('?')[0];
            window.history.replaceState({}, document.title, cleanUrl);
        }

        // Simple vanilla JS password toggle function
        function togglePassword() {
            var passwordField = document.getElementById('login_password');
            var toggleIcon = document.querySelector('.password-toggle');
            
            if (passwordField && toggleIcon) {
                if (passwordField.type === 'password') {
                    passwordField.type = 'text';
                    toggleIcon.textContent = '🙈';
                } else {
                    passwordField.type = 'password';
                    toggleIcon.textContent = '👁️';
                }
            }
        }

        // jQuery for form submission
        jQuery(document).ready(function($) {
            // Form submission
            $('#custom-login-form').on('submit', function(e) {
                e.preventDefault();
                
                var email = $('input[name="login_email"]').val();
                var password = $('input[name="login_password"]').val();
                
                // Clear previous messages
                $('.login-response').html('');
                
                $.ajax({
                    type: 'POST',
                    url: '<?php echo admin_url('admin-ajax.php'); ?>',
                    data: {
                        action: 'custom_user_login_ajax',
                        email: email,
                        password: password
                    },
                    success: function(response) {
                        if (response.success) {
                            $('.login-response').html('<p style="color:#214842;">Login successful! Redirecting...</p>');
                            setTimeout(function() {
                                window.location.href = '<?php echo wc_get_page_permalink("myaccount"); ?>';
                            }, 1000);
                        } else {
                            $('.login-response').html('<p style="color:red;">' + response.data + '</p>');
                        }
                    },
                    error: function() {
                        $('.login-response').html('<p style="color:red;">An error occurred. Please try again.</p>');
                    }
                });
            });

            // Backup jQuery toggle (in case onclick doesn't work)
            $(document).on('click', '.password-toggle', function(e) {
                e.preventDefault();
                togglePassword();
            });
        });
    </script>

    <?php
    return ob_get_clean();
}
add_shortcode('login_form', 'custom_login_form_shortcode');

// Handle AJAX Login
function handle_custom_login_form_ajax() {
    $email = sanitize_email($_POST['email']);
    $password = $_POST['password'];

    $user = get_user_by('email', $email);

    if (!$user) {
        wp_send_json_error('User not found.');
    }

    if (!wp_check_password($password, $user->user_pass, $user->ID)) {
        wp_send_json_error('Incorrect password.');
    }

    wp_set_current_user($user->ID);
    wp_set_auth_cookie($user->ID);

    wp_send_json_success();
}
add_action('wp_ajax_nopriv_custom_user_login_ajax', 'handle_custom_login_form_ajax');
add_action('wp_ajax_custom_user_login_ajax', 'handle_custom_login_form_ajax');


// Shortcode for Forgot Password Form
function custom_forgot_password_form_shortcode() {
    ob_start(); ?>
    
    <div class="custom-forgot-wrapper">
        <div class="tfc-forgot-page">
            <div class="tfc-custom-forgot">
                <form id="custom-forgot-form">
                    <input type="email" name="reset_email" placeholder="Email address" required>
                    <div class="tfc-forgot-response">
                        <div class="forgot-response"></div>
                        <button type="submit">Send Reset Link</button>
                    </div>
                </form>
            </div>
            
            <div class="separator">
                <span>Or</span>
            </div>
            
            <div class="tcf-login-social">
    <div class="social-login">
        <?php
        // Check if Nextend Social Login is active
        if (class_exists('NextendSocialLogin')) {
            // Google login button
            if (NextendSocialLogin::isProviderEnabled('google')) {
                echo do_shortcode('[nextend_social_login provider="google" redirect="' . wc_get_page_permalink('myaccount') . '"]');
            } else {
                // Fallback Google button if provider is not enabled
                ?>
                <a href="#" class="nsl-button nsl-google"><img src="https://img.icons8.com/color/16/000000/google-logo.png" alt="Google" /> Log In with Google</a>
                <?php
            }

            // Facebook login button
            if (NextendSocialLogin::isProviderEnabled('facebook')) {
                echo do_shortcode('[nextend_social_login provider="facebook" redirect="' . wc_get_page_permalink('myaccount') . '"]');
            } else {
                // Fallback Facebook button if provider is not enabled
                ?>
                <a href="#" class="nsl-button nsl-facebook"><img src="https://img.icons8.com/color/24/000000/facebook-new.png" alt="Facebook" /> Log In with Facebook</a>
                <?php
            }
        } else {
            // Fallback for both buttons if plugin is not active
            ?>
            <a href="#" class="nsl-button nsl-google"><img src="https://img.icons8.com/color/16/000000/google-logo.png" alt="Google" /> Log In with Google</a>
            <a href="#" class="nsl-button nsl-facebook"><img src="https://img.icons8.com/color/24/000000/facebook-new.png" alt="Facebook" /> Log In with Facebook</a>
            <?php
        }
        ?>
    </div>
</div>
        </div>
        <div class="forgot-footer">
            <p>Remember your password? <a href="<?php echo site_url('/login'); ?>">Login</a></p>
        </div>
    </div>

    <script>
        jQuery(document).ready(function($) {
            $('#custom-forgot-form').on('submit', function(e) {
                e.preventDefault();
                var email = $('input[name="reset_email"]').val();
                
                $.ajax({
                    type: 'POST',
                    url: '<?php echo admin_url('admin-ajax.php'); ?>',
                    data: {
                        action: 'custom_forgot_password_ajax',
                        email: email
                    },
                    success: function(response) {
                        if (response.success) {
                            $('.forgot-response').html('<p style="color:#214842;">' + response.data + '</p>');
                        } else {
                            $('.forgot-response').html('<p style="color:red;">' + response.data + '</p>');
                        }
                    }
                });
            });
        });
    </script>

    <?php
    return ob_get_clean();
}

add_shortcode('forgot_password_form', 'custom_forgot_password_form_shortcode');

// Redirect users to Login page after logout
add_action('wp_logout', 'custom_logout_redirect');
function custom_logout_redirect() {
    wp_safe_redirect(site_url('/login'));
    exit;
}


function handle_custom_forgot_password_ajax() {
    $email = sanitize_email($_POST['email']);

    if (empty($email) || !is_email($email)) {
        wp_send_json_error('Please enter a valid email address.');
    }

    $user = get_user_by('email', $email);

    if (!$user) {
        wp_send_json_error('No user found with this email.');
    }

    // Generate password reset key
    $reset_key = get_password_reset_key($user);

    if (is_wp_error($reset_key)) {
        wp_send_json_error('Failed to generate reset link.');
    }

    // Create reset link
    $reset_url = network_site_url("wp-login.php?action=rp&key=$reset_key&login=" . rawurlencode($user->user_login), 'login');

    // Send email
    $subject = 'Password Reset Request';
    $message = "Hi " . $user->user_login . ",\n\nClick the link below to reset your password:\n\n$reset_url\n\nIf you didn't request a password reset, please ignore this email.";
    $headers = ['Content-Type: text/plain; charset=UTF-8'];

    wp_mail($email, $subject, $message, $headers);

    wp_send_json_success('Reset link has been sent to your email.');
}
add_action('wp_ajax_nopriv_custom_forgot_password_ajax', 'handle_custom_forgot_password_ajax');
add_action('wp_ajax_custom_forgot_password_ajax', 'handle_custom_forgot_password_ajax');


// Redirect to home page after logout instead of the default WordPress behavior
function custom_logout_redirect_home() {
    // Check if this is the customer-logout endpoint
    global $wp;
    if (isset($wp->query_vars['customer-logout'])) {
        // Get the nonce from the URL
        $nonce = isset($_GET['_wpnonce']) ? $_GET['_wpnonce'] : '';
        
        // Verify the nonce and process the logout
        if ($nonce && wp_verify_nonce($nonce, 'customer-logout')) {
            // Clear the WooCommerce session
            if (function_exists('WC')) {
                WC()->session->destroy_session();
            }
            
            // Logout the user
            wp_logout();
            
            // Redirect to home
            wp_redirect(home_url());
            exit;
        }
    }
}
add_action('template_redirect', 'custom_logout_redirect_home', 5);

// Alternative approach - modify the WooCommerce logout URL
function custom_wc_logout_redirect($redirect) {
    return home_url();
}
add_filter('woocommerce_logout_default_redirect_url', 'custom_wc_logout_redirect');


// ==========================
// Shortcode for Single Post Design
// ==========================
function tfc_single_post_block_shortcode() {
    ob_start();

    if( have_rows('single_post_block') ):
        while( have_rows('single_post_block') ): the_row();

            $image = get_sub_field('single_post_image');
            $title = get_sub_field('single_post_title');
            $content = get_sub_field('single_post_content');
            $benefit_title = get_sub_field('benefit_title');
            ?>

            <div class="tfc-single-post-block">

                <!-- Banner Image -->
                <?php if($image): ?>
                    <div class="tfc-post-banner">
                        <img src="<?php echo esc_url($image['url']); ?>" alt="<?php echo esc_attr($title); ?>">
                    </div>
                <?php endif; ?>

                <!-- Post Content -->
                <div class="tfc-post-content">
                    <?php if($title): ?>
                        <h2 class="tfc-post-title"><?php echo esc_html($title); ?></h2>
                    <?php endif; ?>

                    <?php if($content): ?>
                        <p class="tfc-post-text"><?php echo esc_html($content); ?></p>
                    <?php endif; ?>
                </div>

                <!-- Benefits -->
                <?php if($benefit_title || have_rows('benefit_field')): ?>
                    <div class="tfc-benefits">
                        <?php if($benefit_title): ?>
                            <h3 class="tfc-benefit-title"><?php echo esc_html($benefit_title); ?></h3>
                        <?php endif; ?>

                        <?php if( have_rows('benefit_field') ): ?>
                            <ul class="tfc-benefit-list">
                                <?php while( have_rows('benefit_field') ): the_row(); 
                                    $benefit_name = get_sub_field('benefit_name');
                                    $benefit_content  = get_sub_field('benefit_content');
                                ?>
                                    <li>
                                        <strong><?php echo esc_html($benefit_name); ?>:</strong> 
                                        <?php echo esc_html($benefit_content); ?>
                                    </li>
                                <?php endwhile; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            </div>

            <?php
        endwhile;
    endif;

    return ob_get_clean();
}
add_shortcode('single_post_block', 'tfc_single_post_block_shortcode');


// =========================================================
// FRONTEND SHORTCODE: SHOW ALL WOOCOMMERCE REVIEWS + FORM
// =========================================================
function tfc_woo_all_reviews_shortcode() {
    ob_start();

   
    $args = array(
        'status' => 'approve',
        'post_type' => 'product',
        'number' => 50,
    );
    $comments = get_comments($args);

    $total_reviews = count($comments);
    $rating_counts = array_fill(1, 5, 0);
    $total_rating = 0;

    foreach ($comments as $comment) {
        $rating = intval(get_comment_meta($comment->comment_ID, 'rating', true));
        if ($rating >= 1 && $rating <= 5) {
            $rating_counts[$rating]++;
            $total_rating += $rating;
        }
    }

    $average_rating = $total_reviews ? round($total_rating / $total_reviews, 1) : 0;

    // Server-side default sort -> Top Rated first (tie-break by newest)
    usort($comments, function($a, $b) {
        $ratingA = intval(get_comment_meta($a->comment_ID, 'rating', true));
        $ratingB = intval(get_comment_meta($b->comment_ID, 'rating', true));
        if ($ratingA === $ratingB) {
            return strtotime($b->comment_date) - strtotime($a->comment_date);
        }
        return $ratingB - $ratingA;
    });

    // Get all products for dropdown
    $products = wc_get_products(array('limit' => -1, 'status' => 'publish'));
    ?>

    <div class="tfc-review-wrapper">
        <!-- Review Form (collapsible with button) -->
        <div class="tfc-review-form-wrapper">
            <button id="tfc-toggle-review-form" class="tfc-toggle-btn">Write a Review</button>
            <div class="tfc-review-form" style="display:none;">
                <form id="tfc-review-form" enctype="multipart/form-data">
                    <?php 
                    // Auto-detect current product ID (works on product pages)
                    global $product;
                    $product_id = isset($product) && is_object($product) ? intval($product->get_id()) : 0;
                    
                    // Fallback: try to get from URL or query
                    if (!$product_id && isset($_GET['product_id'])) {
                        $product_id = intval($_GET['product_id']);
                    }
                    ?>
                    <input type="hidden" name="product_id" value="<?php echo esc_attr($product_id); ?>">

                    <input type="text" name="author" placeholder="Your Name *" required>
                    <input type="email" name="email" placeholder="Your Email *" required>
                    <input type="text" name="title" placeholder="Review Title">
                    <textarea name="content" placeholder="Write your review... *" required></textarea>

                    <label>Rating *</label>
                    <select name="rating" required>
                        <option value="">Select Rating</option>
                        <option value="5">⭐⭐⭐⭐⭐ (5 Stars)</option>
                        <option value="4">⭐⭐⭐⭐ (4 Stars)</option>
                        <option value="3">⭐⭐⭐ (3 Stars)</option>
                        <option value="2">⭐⭐ (2 Stars)</option>
                        <option value="1">⭐ (1 Star)</option>
                    </select>

                    <label>Upload Images (Optional):</label>
<input type="file" name="review_images[]" multiple accept="image/jpeg,image/png,image/jpg,image/gif">
<small style="color:#666;">You can upload multiple images (Max size: 2MB each)</small>
                    <input type="hidden" name="action" value="tfc_submit_review">
                    <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('tfc_review_nonce'); ?>">

                    <button type="submit">Submit Review</button>
                </form>
                <div id="tfc-review-message"></div>
            </div>
        </div>

        <!-- Review Summary -->
        <div class="tfc-review-summary">
            <div class="tfc-average">
                <span class="tfc-average-score"><?php echo esc_html($average_rating); ?>/5</span>
                <div class="tfc-stars">
                    <?php for ($i = 1; $i <= 5; $i++) : ?>
                        <span class="star <?php echo $i <= round($average_rating) ? 'filled' : ''; ?>">★</span>
                    <?php endfor; ?>
                </div>
                <p>Based on <?php echo esc_html($total_reviews); ?> Reviews</p>
            </div>

            <div class="tfc-rating-bars">
                <?php 
                // FIXED: Simplified percentage calculation
                $total_reviews_count = array_sum($rating_counts);
                if ($total_reviews_count == 0) $total_reviews_count = 1;

                for ($i = 5; $i >= 1; $i--) :
                    // Calculate percentage based on count
                    $percent = round(($rating_counts[$i] / $total_reviews_count) * 100);
                    $review_count = $rating_counts[$i];
                ?>
                    <div class="tfc-bar">
                        <span class="tfc-bar-label">
                            <?php 
                            for ($s = 1; $s <= 5; $s++) {
                                echo '<span class="star'.($s <= $i ? ' filled' : '').'">★</span>';
                            }
                            ?>
                        </span>

                        <div class="tfc-bar-bg">
                            <div class="tfc-bar-fill" style="width: <?php echo $percent; ?>%;"></div>
                        </div>
                        <span class="tfc-bar-percent"><?php echo $percent; ?>%</span>
                        <span class="tfc-bar-count">(<?php echo $review_count; ?> review<?php echo $review_count != 1 ? 's' : ''; ?>)</span>
                    </div>
                <?php endfor; ?>
            </div>

            <div class="tfc-sort">
                <label>Sort:</label>
                <select id="tfc-sort-select">
                    <option value="top" selected>Top Rated</option>
                    <option value="newest">Newest</option>
                </select>
            </div>
        </div>

        <!-- Reviews Carousel -->
        <div class="owl-carousel tfc-review-carousel">
            <?php foreach ($comments as $comment) :
                $rating = intval(get_comment_meta($comment->comment_ID, 'rating', true));
                $image_url = get_comment_meta($comment->comment_ID, 'tfc_review_image_base64', true);
                $title = get_comment_meta($comment->comment_ID, 'title', true);
                $avatar_url = get_avatar_url($comment->comment_author_email, array('size' => 60));
            ?>
                <div class="tfc-review-item" 
                     data-rating="<?php echo esc_attr($rating); ?>" 
                     data-date="<?php echo esc_attr(get_comment_date('Y-m-d H:i:s', $comment)); ?>">

                    <div class="tfc-review-header">
                        <div class="tfc-review-user">
                            <div class="tfc-user-avatar">
                                <img src="<?php echo esc_url($avatar_url); ?>" alt="<?php echo esc_attr($comment->comment_author); ?>">
                            </div>
                            <strong><?php echo esc_html($comment->comment_author); ?></strong>
                        </div>
                    </div>

                    <div>
                        <div class="tfc-review-stars">
                            <?php for ($i = 1; $i <= 5; $i++) : ?>
                                <span class="star <?php echo $i <= $rating ? 'filled' : ''; ?>">★</span>
                            <?php endfor; ?>
                        </div>

                        <div class="tfc-review-content">
                            <?php if (!empty($title)) : ?>
                                <h4><?php echo esc_html($title); ?></h4>
                            <?php endif; ?>
                            <p><?php echo esc_html($comment->comment_content); ?></p>
                            <div class="tfc_reviewdate">
                                <small><?php echo esc_html(date('d M Y', strtotime($comment->comment_date))); ?></small>
                               <span class="verified">
                                 Verified Buyer
                                 <img src="wp-content/uploads/2025/10/mdi_tick-decagram.png" alt="Verified" style="width:15px; height:15px; vertical-align:middle; margin-right:4px;">
                                 </span>

                            </div>
                        </div>

                        <?php 
$images = get_comment_meta($comment->comment_ID, 'tfc_review_images_base64', true);
if (!empty($images) && is_array($images)) : ?>
    <div class="tfc-review-images">
        <?php foreach ($images as $img) : ?>
            <?php if (strpos($img, 'data:image/') === 0) : ?>
                <img src="<?php echo esc_attr($img); ?>" alt="Review image" loading="lazy" />
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

                        <div class="tfc-review-footer">
    <div class="tfc-share">
        <span>Share:</span>
        <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode(get_permalink($comment->comment_post_ID)); ?>" target="_blank" aria-label="Share on Facebook">
            <i class="fab fa-facebook-f"></i>
        </a>
        <a href="https://www.instagram.com/" target="_blank" aria-label="Share on Instagram">
            <i class="fab fa-instagram"></i>
        </a>
        <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode(get_permalink($comment->comment_post_ID)); ?>" target="_blank" aria-label="Share on Twitter">
            <i class="fab fa-twitter"></i>
        </a>
    </div>

    <?php
    $helpful_count = intval(get_comment_meta($comment->comment_ID, 'tfc_helpful_count', true));
    $user_voted = isset($_COOKIE['tfc_helpful_' . $comment->comment_ID]);
    ?>
    <button class="helpful-btn" 
    data-comment-id="<?php echo $comment->comment_ID; ?>"
    <?php echo $user_voted ? 'disabled' : ''; ?>>
    Helpful? 
     <img src="<?php echo esc_url( get_site_url() . '/wp-content/uploads/2025/10/thumbicon.jpg' ); ?>" 
     alt="thumbicon" 
     style="width:15px; height:15px; vertical-align:middle; margin-right:4px;">


    <?php echo $helpful_count ? '(' . $helpful_count . ')' : ''; ?>
</button>

</div>

                    </div>
                </div>
            <?php endforeach; ?>
            </div>
        </div>
    </div>

    <script>
    jQuery(document).ready(function($){
        var $carousel = $('.tfc-review-carousel');
        $carousel.owlCarousel({
            items: 2,
            margin: 20,
            loop: false,
            nav: true,
            dots: false,
            autoplay: true,
            autoplayTimeout: 5000,
            responsive: {
                0: {items: 1},
                1024: {items: 2}
            }
        });

        $('#tfc-toggle-review-form').on('click', function(e){
            e.preventDefault();
            $('.tfc-review-form').slideToggle(300);
        });

        $('#tfc-review-form').on('submit', function(e){
            e.preventDefault();

            var formData = new FormData(this);
            var $btn = $(this).find('button[type="submit"]');
            var originalText = $btn.text();

            $btn.text('Submitting...').prop('disabled', true);
            $('#tfc-review-message').html('');

            $.ajax({
                url: '<?php echo admin_url('admin-ajax.php'); ?>',
                type: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                success: function(response){
                    $('#tfc-review-message').html(response);
                    if(response.indexOf('✅') > -1){
                        $('#tfc-review-form')[0].reset();
                        setTimeout(function(){
                            location.reload();
                        }, 2000);
                    }
                },
                error: function(){
                    $('#tfc-review-message').html('<span style="color:red;">❌ Error! Please try again.</span>');
                },
                complete: function(){
                    $btn.text(originalText).prop('disabled', false);
                }
            });
        });

        // FIXED: Sort Reviews with proper tie-breaker
        $('#tfc-sort-select').on('change', function(){
            var sortType = $(this).val();
            var $carousel = $('.tfc-review-carousel');
            var $items = $carousel.find('.tfc-review-item');

            var sorted = $items.get().sort(function(a, b){
                var aRating = parseFloat($(a).data('rating'));
                var bRating = parseFloat($(b).data('rating'));
                var aDate = new Date($(a).data('date'));
                var bDate = new Date($(b).data('date'));

                if(sortType === 'top') {
                    // Top rated with date tie-breaker
                    if(bRating !== aRating) return bRating - aRating;
                    return bDate - aDate;
                }
                if(sortType === 'newest') return bDate - aDate;
                return 0;
            });

            try {
                $carousel.trigger('destroy.owl.carousel');
            } catch(e) {}
            $carousel.removeClass('owl-loaded owl-hidden');

            $carousel.empty().append(sorted);

            $carousel.owlCarousel({
                items: 2,
                margin: 20,
                loop: false,
                nav: true,
                dots: false,
                autoplay: true,
                autoplayTimeout: 5000,
                responsive: {
                    0: {items: 1},
                    768: {items: 2}
                }
            });
        });

        // FIXED: Helpful Button with cookie tracking
       $(document).on('click', '.helpful-btn', function(e) {
    e.preventDefault();
    var $btn = $(this);
    var commentID = $btn.data('comment-id');

    $.post('<?php echo admin_url('admin-ajax.php'); ?>', {
        action: 'tfc_mark_helpful',
        comment_id: commentID,
        nonce: '<?php echo wp_create_nonce('tfc_helpful_nonce'); ?>'
    }, function(response) {
        if (response.success) {
            var icon = '<img src="<?php echo esc_url( get_site_url() . "/wp-content/uploads/2025/10/thumbicon.jpg" ); ?>" alt="Thumbs Up" style="width:15px; height:15px; vertical-align:middle; margin-right:4px;">';
            $btn.html(icon + 'Helpful (' + response.data.count + ')');
            $btn.prop('disabled', true);
            // Set cookie to prevent multiple votes
            document.cookie = 'tfc_helpful_' + commentID + '=1; max-age=31536000; path=/';
        }
    });
});

    });
    </script>

    <style>
        .tfc-review-wrapper {
    max-width: 1360px;
    margin: 0 auto;
    padding: 0px 20px;
}

.tfc-toggle-btn {
    background: #214842;
    color: #fff;
    border: none;
    padding: 12px 24px;
    cursor: pointer;
    margin-bottom: 15px;
    font-size: 16px;
    width: 100%;
    max-width: 300px;
}

.tfc-toggle-btn:hover,.tfc-toggle-btn:focus{
    background: #efc360;
    color: #214842;
}

.tfc-review-form-wrapper {
    text-align: center;
    margin-bottom: 30px;
}

.tfc-review-form {
    max-width: 500px;
    margin: 20px auto;
    background: #f9f9f9;
    padding: 20px;
    border-radius: 10px;
    text-align: left;
}

.tfc-review-form input,
.tfc-review-form textarea,
.tfc-review-form select {
    width: 100%;
    margin: 8px 0;
    padding: 10px;
    border: 1px solid #ccc;
    border-radius: 5px;
    font-size: 14px;
}

.tfc-review-form textarea {
    min-height: 100px;
    resize: vertical;
}

.tfc-review-form button {
    width: 100%;
    background: #214842;
    color: #fff;
    padding: 12px;
    border: none;
    cursor: pointer;
    font-size: 16px;
    margin-top: 10px;
}

.tfc-review-form button:hover {
    background: #efc360;
    color:var(--primary-color);
}

.tfc-review-form label {
    display: block;
    margin-top: 10px;
    font-weight: 600;
    color: #333;
}

#tfc-review-message {
    margin-top: 15px;
    text-align: center;
    font-weight: 600;
}

.tfc-review-summary {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    border-bottom: 1px solid #eee;
    padding-bottom: 60px;
    margin-bottom: 70px;
    gap: 20px;
}

.tfc-average {
    flex: 1;
    text-align: center;
    min-width: 150px;
}

.tfc-average p {
    font-size: 15px;
    color: #333333;
    font-weight: 600;
}

.tfc_reviewdate {
    display: flex;
    flex-direction: row;
    gap: 20px;
    align-items: center;
}

.tfc-average-score {
    font-size: 24px;
    font-weight: 600;
    color: #214842;
}

.tfc-stars .star {
    color: #ccc;
    font-size: 20px;
}

.tfc-stars .star.filled,
.tfc-review-item .star.filled,
.tfc-bar-label .star.filled {
    color: #efc360;
    font-size:18px;
}
.tfc-sort label{
    padding:14px 20px;
    background-color:#214842;
    color:#fafaf5;
    font-weight:400;
    font-size:14px;
}
#tfc-sort-select option{
    background-color:#fafaf5;
    color:#214842;
}
.tfc-bar-label .star,
.tfc-review-stars .star {
    color: #ccc;
}
.tfc_addtocart .woocommerce-variation-add-to-cart{
    display: block !important;
}
.tfc-rating-bars {
    flex: 2;
    min-width: 220px;
    border-left: 1px solid #d9d9d9;
    border-right: 1px solid #d9d9d9;
    padding: 0 50px;
}

.tfc-bar {
    display: flex;
    align-items: center;
    margin: 6px 0;
    gap: 20px;
}

.tfc-bar-label {
    /* width: 45px; */
    text-align: right;
    font-size: 14px;
}

.tfc-bar-bg {
    flex: 1;
    height: 10px;
    background: #fff;
    margin: 0 10px;
    overflow: hidden;
    border: 1px solid #c1c5c4;
}

.tfc-bar-fill {
    height: 100%;
    background: #214842;
    transition: width 0.5s ease;
}

.tfc-bar-percent {
    width: 35px;
    text-align: left;
    font-size: 13px;
    color: #666666;
}

.tfc-sort {
    flex: 1;
    min-width: 150px;
    text-align: right;
}

.tfc-sort select {
    padding: 10px 35px 10px 15px;
    background-color: #214842;
    color: #fff;
    font-size: 14px;
    font-weight: 400;
}
/* Carousel wrapper */
.tfc-review-carousel-wrapper {
    position: relative;
    padding: 0 60px;
}

.tfc-review-item {
    background: #fafaf5;
    padding: 10px;
    display: grid;
    grid-template-columns: 0.3fr 1.5fr;
    gap: 10px;
    align-items: start;
    align-items: start;
    justify-items: center;
}

.tfc-review-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}

.tfc-user-avatar img {
    width: 50px !important;
    height: 50px;
    border-radius: 50%;
    object-fit: cover;
    /* margin-right: 10px; */
    border: 1px solid #ddd;
}

.verified {
    display: flex;
    font-size: 15px;
    color: #214842;
    padding: 2px 8px;
    font-weight:500;
    gap: 8px;
    align-items: center;
}

.tfc-review-content h4 {
    margin: 0 0 8px;
    color: #214842;
    font-size: 20px;
    font-weight: 600;
}

.tfc-review-content p {
    margin: 8px 0;
    color: #333333;
    font-size: 16px;
    line-height: 22px;
}

.tfc-review-content small {
    color: #999;
    font-size: 12px;
}

.tfc-review-image img {
    width: 60px !important;
    height: 60px !important;
    margin-top: 10px;
    object-fit: cover;
}

.tfc-review-footer {
    margin-top: 15px;
    display: flex;
    justify-content: space-between;
    gap: 10px;
    flex-wrap: wrap;
}

.helpful-btn {
    border: none;
    background: transparent;
    color: #214842;
    padding: 6px 12px;
    cursor: pointer;
    font-size: 15px;
    box-shadow: none;
    display: flex;
    gap: 10px;
    align-items: center;
}

.helpful-btn:hover,.helpful-btn:focus {
    background: transparent;
    color: #214842;
    padding: 6px 12px;
    cursor: pointer;
    font-size: 15px;
    box-shadow: none;
}

.helpful-btn:disabled {
    /* background: #ccc; */
    cursor: not-allowed;
}

.tfc-share span {
    font-size: 15px;
    color: #eb001b;
    font-weight: 500;
    margin-right:15px;
}

.tfc-share a {
    color: #666666;
    text-decoration: none;
    font-size: 16px;
    transition: color 0.2s ease;
    margin-right: 10px;
}

/* Owl Carousel Navigation */
.tfc-review-carousel-wrapper .owl-nav {
    position: absolute;
    top: 50%;
    left: 0;
    right: 0;
    transform: translateY(-50%);
    pointer-events: none;
    z-index: 10;
}

.tfc-review-carousel-wrapper .owl-nav button {
    background: #214842 !important;
    color: #fff !important;
    font-size: 28px !important;
    padding: 10px 18px !important;
    border-radius: 50% !important;
    position: absolute;
    pointer-events: all;
    width: 50px;
    height: 50px;
    display: flex !important;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
}

.tfc-review-carousel-wrapper .owl-nav button.owl-prev {
    left: 0;
}

.tfc-review-carousel-wrapper .owl-nav button.owl-next {
    right: 0;
}

.tfc-review-carousel-wrapper .owl-nav button:hover {
    background: #1b4332 !important;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
}

.tfc-review-carousel-wrapper .owl-nav button:disabled {
    opacity: 0.3;
    cursor: not-allowed;
}

.tfc-bar-count {
    font-weight: 400;
    font-size: 13px;
    color: #666666;
}

/* Mobile responsiveness */
@media (max-width: 768px) {
    .tfc-review-carousel-wrapper {
        padding: 0 50px;
    }

    .tfc-review-carousel-wrapper .owl-nav button {
        width: 40px;
        height: 40px;
        font-size: 22px !important;
        padding: 8px 14px !important;
    }
}

        </style>

    <?php
    return ob_get_clean();
}
add_shortcode('tfc_woo_all_reviews', 'tfc_woo_all_reviews_shortcode');

/**
 * AJAX: Submit Review
 */
function tfc_submit_review_ajax() {
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'tfc_review_nonce')) {
        echo '<span style="color:red;">❌ Security check failed.</span>';
        wp_die();
    }

    $product_id = intval($_POST['product_id']);
    $author = sanitize_text_field($_POST['author']);
    $email = sanitize_email($_POST['email']);
    $title = sanitize_text_field($_POST['title']);
    $content = sanitize_textarea_field($_POST['content']);
    $rating = intval($_POST['rating']);

    if (!$product_id || !$author || !$email || !$content || !$rating) {
        echo '<span style="color:red;">❌ Please fill all required fields.</span>';
        wp_die();
    }

    if (!is_email($email)) {
        echo '<span style="color:red;">❌ Invalid email address.</span>';
        wp_die();
    }

    if ($rating < 1 || $rating > 5) {
        echo '<span style="color:red;">❌ Invalid rating.</span>';
        wp_die();
    }

    $product = wc_get_product($product_id);
    if (!$product) {
        echo '<span style="color:red;">❌ Product not found.</span>';
        wp_die();
    }

    $comment_data = array(
        'comment_post_ID' => $product_id,
        'comment_author' => $author,
        'comment_author_email' => $email,
        'comment_content' => $content,
        'comment_approved' => 0,
        'comment_type' => 'review'
    );

    $comment_id = wp_insert_comment($comment_data);

    if ($comment_id) {
        update_comment_meta($comment_id, 'rating', $rating);
        if ($title) update_comment_meta($comment_id, 'title', $title);

        // Handle multiple image uploads
        $uploaded_images = array();
        if (isset($_FILES['review_images']) && !empty($_FILES['review_images']['name'][0])) {
            $files = $_FILES['review_images'];
            $allowed = array('jpg', 'jpeg', 'png', 'gif');

            foreach ($files['tmp_name'] as $key => $tmp_name) {
                if (empty($tmp_name)) continue;

                $file_size = $files['size'][$key];
                $file_type = wp_check_filetype($files['name'][$key]);

                if ($file_size > 2097152) continue; // skip large
                if (!in_array(strtolower($file_type['ext']), $allowed)) continue;

                $image_data = file_get_contents($tmp_name);
                $base64 = 'data:image/' . $file_type['ext'] . ';base64,' . base64_encode($image_data);
                $uploaded_images[] = $base64;
            }

            if (!empty($uploaded_images)) {
                update_comment_meta($comment_id, 'tfc_review_images_base64', $uploaded_images);
            }
        }

        echo '<span style="color:green;">✅ Thank you! Your review has been submitted and is pending approval.</span>';
    } else {
        echo '<span style="color:red;">❌ Error submitting review. Please try again.</span>';
    }

    wp_die();
}
add_action('wp_ajax_tfc_submit_review', 'tfc_submit_review_ajax');
add_action('wp_ajax_nopriv_tfc_submit_review', 'tfc_submit_review_ajax');

/**
 * AJAX: Helpful Count - FIXED with nonce verification
 */
function tfc_mark_helpful() {
    // FIXED: Add nonce verification
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'tfc_helpful_nonce')) {
        wp_send_json_error(array('message' => 'Security check failed'));
    }

    $comment_id = intval($_POST['comment_id']);

    if (!$comment_id) {
        wp_send_json_error();
    }

    $count = get_comment_meta($comment_id, 'tfc_helpful_count', true);
    $count = $count ? intval($count) + 1 : 1;
    update_comment_meta($comment_id, 'tfc_helpful_count', $count);

    wp_send_json_success(array('count' => $count));
}
add_action('wp_ajax_tfc_mark_helpful', 'tfc_mark_helpful');
add_action('wp_ajax_nopriv_tfc_mark_helpful', 'tfc_mark_helpful');

/**
 * Append image to comment text in admin/frontend
 */
add_filter('comment_text', function($comment_text, $comment) {
    $img = get_comment_meta($comment->comment_ID, 'tfc_review_image_base64', true);
    if (!empty($img)) {
        $comment_text .= '<div class="tfc-review-image"><img src="' . esc_attr($img) . '" alt="Review image" style="max-width:120px; border-radius:8px; margin-top:10px;" loading="lazy"></div>';
    }
    return $comment_text;
}, 10, 2);

/**
 * Admin meta box to view / replace / delete review image
 */
add_action('add_meta_boxes_comment', function() {
    add_meta_box(
        'tfc_review_images_meta',
        'Review Images',
        function($comment) {
            $imgs = get_comment_meta($comment->comment_ID, 'tfc_review_images_base64', true);

            echo '<p><label for="tfc_review_images">Upload/Replace Images</label><br>';
            echo '<input type="file" id="tfc_review_images" name="tfc_review_images[]" multiple accept="image/*" /></p>';

            if (!empty($imgs) && is_array($imgs)) {
                echo '<p><strong>Current Images:</strong></p>';
                foreach ($imgs as $index => $img) {
                    echo '<div style="margin-bottom:10px;">';
                    echo '<img src="' . esc_attr($img) . '" style="max-width:150px;border:1px solid #ddd;border-radius:8px;margin-right:10px;">';
                    echo '<label><input type="checkbox" name="tfc_delete_images[]" value="' . $index . '"> Delete</label>';
                    echo '</div>';
                }
            } else {
                echo '<p style="color:#999;">No images uploaded for this review.</p>';
            }
        },
        'comment',
        'normal',
        'high'
    );
});

/**
 * Save/Delete image from admin comment edit
 */
add_action('edit_comment', function($comment_id) {
    $imgs = get_comment_meta($comment_id, 'tfc_review_images_base64', true);
    if (!is_array($imgs)) $imgs = array();

    // Delete selected
    if (isset($_POST['tfc_delete_images'])) {
        foreach ($_POST['tfc_delete_images'] as $index) {
            unset($imgs[$index]);
        }
        $imgs = array_values($imgs);
    }

    // Add new uploads
    if (isset($_FILES['tfc_review_images']) && !empty($_FILES['tfc_review_images']['tmp_name'][0])) {
        $files = $_FILES['tfc_review_images'];
        $allowed = array('jpg', 'jpeg', 'png', 'gif');

        foreach ($files['tmp_name'] as $key => $tmp_name) {
            if (empty($tmp_name)) continue;

            $file_type = wp_check_filetype($files['name'][$key]);
            if (!in_array(strtolower($file_type['ext']), $allowed)) continue;

            $image_data = file_get_contents($tmp_name);
            $base64 = 'data:image/' . $file_type['ext'] . ';base64,' . base64_encode($image_data);
            $imgs[] = $base64;
        }
    }

    update_comment_meta($comment_id, 'tfc_review_images_base64', $imgs);
});


function tfc_recipe_time_shortcode() {
    ob_start();

    if( have_rows('recipe_prep_time') ) :
        $total_rows = count(get_field('recipe_prep_time'));
        $index = 0;
        ?>
        <div class="tfc-recipe-time-wrapper">
            <?php while( have_rows('recipe_prep_time') ) : the_row(); 
                $index++;
                $time_title = get_sub_field('time_title');
                $recipe_time_taken = get_sub_field('recipe_time_taken');
                $is_last = ($index === $total_rows);
            ?>
                <div class="tfc-recipe-time-item<?php echo $is_last ? ' tfc-last-review' : ''; ?>">
                    <span class="tfc-time-title"><?php echo esc_html($time_title); ?></span>
                    <span class="tfc-time-value">
                        <?php 
                        // If last item, color only the stars
                        if ( $is_last ) {
                            // Replace plain stars with styled span
                            $recipe_time_taken = str_replace('★', '<span class="tfc-star">★</span>', $recipe_time_taken);
                            echo wp_kses_post($recipe_time_taken);
                        } else {
                            echo esc_html($recipe_time_taken);
                        }
                        ?>
                    </span>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif;

    return ob_get_clean();
}
add_shortcode('recipe_time', 'tfc_recipe_time_shortcode');


function tfc_recipe_making_shortcode() {
    ob_start();

    if ( have_rows('recipe_making') ) : ?>
        <div class="tfc-recipe-making-wrapper">
            <ol class="tfc-recipe-making-list">
                <?php while ( have_rows('recipe_making') ) : the_row();
                    $recipe_point = get_sub_field('recipe_making_point');
                    if ( !empty($recipe_point) ) : ?>
                        <li class="tfc-recipe-step">
                            <?php echo esc_html($recipe_point); ?>
                        </li>
                    <?php endif;
                endwhile; ?>
            </ol>
        </div>
    <?php endif;

    return ob_get_clean();
}
add_shortcode('recipe_making', 'tfc_recipe_making_shortcode');


// Shortcode to display utensils repeater field
function tfc_recipe_utensils_shortcode() {
    ob_start();

    if (have_rows('utensils')) {
        echo '<div class="tfc-utensils-wrap">';
        
        while (have_rows('utensils')) {
            the_row();
            
            $utensil_image = get_sub_field('recipe_utensils');
            $utensil_name  = get_sub_field('recipe_utensils_name');

            echo '<div class="tfc-utensil-item" style="text-align:center;">';
            
            if ($utensil_image) {
                echo '<div class="tfc-utensil-image">';
                echo '<img src="' . esc_url($utensil_image['url']) . '" alt="' . esc_attr($utensil_name) . '" style="max-width:80px; height:auto;">';
                echo '</div>';
            }

            if ($utensil_name) {
                echo '<div class="tfc-utensil-name" style="margin-top:8px; font-weight:500;">' . esc_html($utensil_name) . '</div>';
            }

            echo '</div>'; // .tfc-utensil-item
        }

        echo '</div>'; // .tfc-utensils-wrap
    }

    return ob_get_clean();
}
add_shortcode('tfc_recipe_utensils', 'tfc_recipe_utensils_shortcode');


function tfc_recipe_ingredients_shortcode( $atts ) {
    $atts = shortcode_atts( array(
        'id' => 0,
    ), $atts, 'recipe_ingredients' );

    $post_id = $atts['id'] ? intval( $atts['id'] ) : get_the_ID();

    $base_serving = get_field( 'base_serving', $post_id );
    if ( empty( $base_serving ) ) $base_serving = 1;

    $ingredients = get_field( 'ingredients_serving', $post_id );
    if ( ! $ingredients || ! is_array( $ingredients ) ) {
        return '<p>No ingredients found.</p>';
    }

    $uid = 'tfc_ing_' . wp_rand( 1000, 9999 );

    ob_start();
    ?>
    <div id="<?php echo esc_attr( $uid ); ?>" 
         class="tfc-ingredients-wrapper" 
         data-base-serving="<?php echo esc_attr( $base_serving ); ?>">
          <span class="tfcserving">Servings</span>
        <div class="tfc-controls">
            <div class="tfc-serving-control">
                <button class="tfc-serving-btn tfc-serving-decrease" type="button">−</button>
                <span class="tfc-serving-count"><?php echo esc_html( $base_serving ); ?></span>
                <button class="tfc-serving-btn tfc-serving-increase" type="button">+</button>
            </div>

            <div class="tfc-toggle">
                <button class="tfc-toggle-btn active" data-unit="metric" type="button">Metric</button>
                <button class="tfc-toggle-btn" data-unit="us" type="button">US</button>
            </div>
        </div>

        <ul class="tfc-ingredients-list">
            <?php foreach ( $ingredients as $ing ) :
                $name = $ing['ingredient_name'] ?? '';
                $metric_qty = $ing['ingredient_quantity_metric'] ?? '';
                $metric_unit = $ing['ingredient_unit_metric'] ?? '';
                $us_qty = $ing['ingredient_quantity_us'] ?? '';
                $us_unit = $ing['ingredient_unit_us'] ?? '';

                $metric_qty_num = is_numeric( $metric_qty ) ? floatval( $metric_qty ) : '';
                $us_qty_num = is_numeric( $us_qty ) ? floatval( $us_qty ) : '';
                ?>
                <li class="tfc-ingredient-item"
                    data-base-metric="<?php echo esc_attr( $metric_qty_num ); ?>"
                    data-base-us="<?php echo esc_attr( $us_qty_num ); ?>"
                    data-metric-unit="<?php echo esc_attr( $metric_unit ); ?>"
                    data-us-unit="<?php echo esc_attr( $us_unit ); ?>">

                    <span class="tfc-ingredient-name"><?php echo esc_html( $name ); ?></span>

                    <span class="tfc-ingredient-quantities">
                        <span class="tfc-metric-qty">
                            <?php echo esc_html( $metric_qty . ' ' . $metric_unit ); ?>
                        </span>
                        <span class="tfc-us-qty" style="display:none;">
                            <?php echo esc_html( $us_qty . ' ' . $us_unit ); ?>
                        </span>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php

    return ob_get_clean();
}
add_shortcode( 'recipe_ingredients', 'tfc_recipe_ingredients_shortcode' );


function tfc_serving_facts_shortcode() {
    ob_start();

    if ( have_rows('nutrition_item') ) :
        $total_rows = count( get_field('nutrition_item') );
        $index = 0;
        ?>
        <div class="tfc-serving-wrapper" style="display:flex;flex-wrap:wrap;gap:40px;">
            <?php while ( have_rows('nutrition_item') ) : the_row();
                $index++;
                $nutrition_item_name = get_sub_field('nutrition_item_name');
                $nutrition_item_quantity = get_sub_field('nutrition_item_quantity');
                $is_last = ($index === $total_rows);
            ?>
                <div class="tfc-serving-item">
                    <span class="tfc-serving-name">
                        <?php echo esc_html( $nutrition_item_name ); ?>
                    </span>
                    <strong class="tfc-serving-quantity" style="font-size:15px;color:#333;">
                        <?php echo esc_html( $nutrition_item_quantity ); ?>
                    </strong>
                </div>
            <?php endwhile; ?>
        </div>
        <?php
    endif;

    return ob_get_clean();
}
add_shortcode('serving_facts', 'tfc_serving_facts_shortcode');


function tfc_custom_coupon_alert_script() {
    wp_add_inline_script('jquery', "
        jQuery(document).ready(function($){
            // Target both cart and checkout forms
            $(document).on('click', 'button[name=\"apply_coupon\"]', function(e){
                var form = $(this).closest('form');
                var couponField = form.find('input[name=\"coupon_code\"]');
                var couponValue = couponField.val().trim();

                if (couponValue === '') {
                    e.preventDefault();
                    // Remove existing WooCommerce notices
                    $('.woocommerce-error, .woocommerce-message').remove();
                    // Show WooCommerce-style notice
                    form.before('<ul class=\"woocommerce-error\" role=\"alert\"><li>Please enter a coupon code.</li></ul>');
                    couponField.focus();
                }
            });
        });
    ");
}
add_action('wp_enqueue_scripts', 'tfc_custom_coupon_alert_script');


function display_product_rating() {
    global $product;

    if (!is_product() || !$product) {
        return '';
    }

    $product_id = $product->get_id();

    // Get WooCommerce default reviews
    $comment_reviews = get_comments(array(
        'post_id' => $product_id,
        'status'  => 'approve',
        'type'    => 'review',
    ));

    // Get custom post type reviews
    $custom_reviews_args = array(
        'post_type'      => 'wc_product_review',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'meta_query'     => array(
            array(
                'key'     => 'product_id',
                'value'   => $product_id,
                'compare' => '=',
            ),
        ),
    );
    $custom_reviews_query = new WP_Query($custom_reviews_args);
    $custom_reviews = $custom_reviews_query->posts;

    // Calculate average rating
    $total_rating = 0;
    $rating_count = 0;

    foreach ($comment_reviews as $comment) {
        $rating = intval(get_comment_meta($comment->comment_ID, 'rating', true));
        if ($rating > 0) {
            $total_rating += $rating;
            $rating_count++;
        }
    }

    foreach ($custom_reviews as $review) {
        $rating = intval(get_post_meta($review->ID, 'rating', true));
        if ($rating > 0) {
            $total_rating += $rating;
            $rating_count++;
        }
    }

    $average_rating = ($rating_count > 0) ? $total_rating / $rating_count : 0;
    $total_review_count = count($comment_reviews) + count($custom_reviews);

    wp_reset_postdata();

    if ($average_rating == 0) {
        return '<div class="custom-rating-container"><span class="no-rating">No reviews yet</span></div>';
    }

    // Build stars
    $stars_html = '<span class="star-rating-custom">';
    for ($i = 1; $i <= 5; $i++) {
        $stars_html .= ($i <= round($average_rating)) ? '<span class="star-full">★</span>' : '<span class="star-empty">☆</span>';
    }
    $stars_html .= '</span>';

    // Review text like "(24 customer reviews)"
    $review_text = sprintf(
        '<span class="review-count">(%d customer review%s)</span>',
        $total_review_count,
        $total_review_count > 1 ? 's' : ''
    );

    // Final output
    return sprintf(
        '<div class="custom-rating-container">%s %s</div>',
        $stars_html,
        $review_text
    );
}
add_shortcode('product_rating', 'display_product_rating');
