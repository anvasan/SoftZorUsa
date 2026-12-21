<?php
/**
 * Blog Category Archive Template (category.php)
 * Displays posts in a specific blog category with the same layout as home.php
 */
get_header();

$cat_title = single_cat_title('', false);
$cat_desc  = wp_strip_all_tags(category_description());
$blog_url  = get_permalink(get_option('page_for_posts')) ?: home_url('/blog/');
?>

<main id="primary" class="site-main">

    <!-- Category Hero -->
    <section class="blog-hero">
        <div class="container">
            <div class="breadcrumbs">
                <a href="<?php echo esc_url(home_url('/')); ?>">
                    <?php esc_html_e('Home', 'softmir'); ?>
                </a>
                <span class="sep">›</span>
                <a href="<?php echo esc_url($blog_url); ?>">
                    <?php esc_html_e('Blog', 'softmir'); ?>
                </a>
                <span class="sep">›</span>
                <span><?php echo esc_html($cat_title); ?></span>
            </div>
            <h1 class="blog-hero-title">
                <?php echo esc_html($cat_title); ?>
            </h1>
            <p class="blog-hero-subtitle">
                <?php echo esc_html($cat_desc !== '' ? $cat_desc : __('Practical articles, comparisons, and buying guides for B2B software', 'softmir')); ?>
            </p>
        </div>
    </section>

    <div class="container">
        <div class="blog-archive-layout">

            <!-- Main Content -->
            <div class="blog-archive-main">
                <?php if (have_posts()): ?>
                    <div class="blog-grid">
                        <?php while (have_posts()):
                            the_post();
                            get_template_part('template-parts/card', 'blog');
                        endwhile; ?>
                    </div>

                    <!-- Pagination -->
                    <div class="blog-pagination">
                        <?php
                        echo paginate_links([
                            'prev_text' => '← ' . __('Prev', 'softmir'),
                            'next_text' => __('Next', 'softmir') . ' →',
                            'mid_size' => 2,
                            'type' => 'list',
                        ]);
                        ?>
                    </div>
                <?php else: ?>
                    <div class="blog-empty">
                        <div class="blog-empty-icon">📝</div>
                        <h2>
                            <?php esc_html_e('No articles yet', 'softmir'); ?>
                        </h2>
                        <p>
                            <?php esc_html_e('Interesting materials about business software will appear here soon.', 'softmir'); ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Sidebar -->
            <aside class="blog-sidebar">
                <!-- SZ Smart Promo Sidebar Banner -->
                <div class="blog-widget" style="padding: 0; background: transparent; border: none; box-shadow: none; margin-bottom: 24px;">
                    <?php echo do_shortcode('[sz_promo placement="sidebar"]'); ?>
                </div>

                <!-- Search Widget -->
                <div class="blog-widget">
                    <h3 class="blog-widget-title">
                        <?php esc_html_e('Search', 'softmir'); ?>
                    </h3>
                    <form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" class="blog-search-form">
                        <input type="hidden" name="post_type" value="post">
                        <div class="blog-search-input-wrap">
                            <input type="text" name="s"
                                placeholder="<?php esc_attr_e('Search blog...', 'softmir'); ?>"
                                value="<?php echo esc_attr(get_search_query()); ?>" class="blog-search-input">
                            <button type="submit" class="blog-search-btn"
                                aria-label="<?php esc_attr_e('Search', 'softmir'); ?>">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18"
                                    height="18">
                                    <circle cx="11" cy="11" r="8" />
                                    <line x1="21" y1="21" x2="16.65" y2="16.65" />
                                </svg>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Categories Widget -->
                <?php
                $blog_cats = get_categories([
                    'hide_empty' => true,
                    'orderby' => 'count',
                    'order' => 'DESC',
                    'number' => 10,
                ]);
                $blog_cats = array_values(array_filter($blog_cats, function ($cat) {
                    return !in_array($cat->slug, ['uncategorised', 'uncategorized'], true);
                }));
                if ($blog_cats): ?>
                    <div class="blog-widget">
                        <h3 class="blog-widget-title">
                            <?php esc_html_e('Categories', 'softmir'); ?>
                        </h3>
                        <ul class="blog-cat-list">
                            <?php foreach ($blog_cats as $cat): ?>
                                <li>
                                    <a href="<?php echo esc_url(get_category_link($cat)); ?>">
                                        <span class="blog-cat-name">
                                            <?php echo esc_html($cat->name); ?>
                                        </span>
                                        <span class="blog-cat-count">
                                            <?php echo (int) $cat->count; ?>
                                        </span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <!-- Popular Posts Widget -->
                <?php
                $popular = new WP_Query([
                    'post_type' => 'post',
                    'posts_per_page' => 5,
                    'meta_key' => 'softmir_views',
                    'orderby' => 'meta_value_num',
                    'order' => 'DESC',
                    'ignore_sticky_posts' => true,
                ]);
                if ($popular->have_posts()): ?>
                    <div class="blog-widget">
                        <h3 class="blog-widget-title">
                            <?php esc_html_e('Popular articles', 'softmir'); ?>
                        </h3>
                        <div class="blog-popular-list">
                            <?php while ($popular->have_posts()):
                                $popular->the_post(); ?>
                                <a href="<?php the_permalink(); ?>" class="blog-popular-item">
                                    <?php if (has_post_thumbnail()): ?>
                                        <img src="<?php echo esc_url(get_the_post_thumbnail_url(null, 'thumbnail')); ?>"
                                            alt="<?php the_title_attribute(); ?>" title="<?php the_title_attribute(); ?>"
                                            class="blog-popular-thumb" loading="lazy">
                                    <?php else: ?>
                                        <div class="blog-popular-thumb blog-popular-thumb--placeholder">📄</div>
                                    <?php endif; ?>
                                    <div class="blog-popular-info">
                                        <span class="blog-popular-title">
                                            <?php the_title(); ?>
                                        </span>
                                        <span class="blog-popular-date">
                                            <?php echo esc_html(get_the_date()); ?>
                                        </span>
                                    </div>
                                </a>
                            <?php endwhile;
                            wp_reset_postdata(); ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Tags Widget -->
                <?php
                $tags = get_tags(['number' => 20, 'orderby' => 'count', 'order' => 'DESC']);
                if ($tags): ?>
                    <div class="blog-widget">
                        <h3 class="blog-widget-title">
                            <?php esc_html_e('Tags', 'softmir'); ?>
                        </h3>
                        <div class="blog-tag-cloud">
                            <?php foreach ($tags as $tag): ?>
                                <a href="<?php echo esc_url(get_tag_link($tag)); ?>" class="blog-tag">
                                    #
                                    <?php echo esc_html($tag->name); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

            </aside>

        </div>
    </div>

</main>

<?php get_footer(); ?>
