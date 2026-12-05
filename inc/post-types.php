<?php
/**
 * Custom post types and taxonomy.
 *
 * @package Tawfeer
 */

if (!defined('ABSPATH')) {
    exit;
}

function tawfeer_register_post_types() {
    register_post_type('tawfeer_product', array(
        'labels' => array(
            'name'               => 'المنتجات',
            'singular_name'      => 'منتج',
            'add_new'            => 'إضافة منتج',
            'add_new_item'       => 'إضافة منتج جديد',
            'edit_item'          => 'تعديل المنتج',
            'new_item'           => 'منتج جديد',
            'view_item'          => 'عرض المنتج',
            'search_items'       => 'بحث في المنتجات',
            'not_found'          => 'لا توجد منتجات',
            'not_found_in_trash' => 'لا توجد منتجات في المهملات',
            'menu_name'          => 'منتجات توفير',
        ),
        'public'             => true,
        'has_archive'        => true,
        'rewrite'            => array('slug' => 'product', 'with_front' => false),
        'menu_icon'          => 'dashicons-cart',
        'menu_position'      => 5,
        'supports'           => array('title', 'editor', 'thumbnail', 'excerpt'),
        'show_in_rest'       => false,
        'publicly_queryable' => true,
    ));

    register_taxonomy('product_cat', array('tawfeer_product'), array(
        'labels' => array(
            'name'          => 'أقسام المنتجات',
            'singular_name' => 'قسم',
            'search_items'  => 'بحث الأقسام',
            'all_items'     => 'كل الأقسام',
            'parent_item'   => 'القسم الرئيسي',
            'edit_item'     => 'تعديل القسم',
            'update_item'   => 'تحديث القسم',
            'add_new_item'  => 'إضافة قسم جديد',
            'new_item_name' => 'اسم القسم الجديد',
            'menu_name'     => 'الأقسام',
        ),
        'hierarchical'      => true,
        'public'            => true,
        'show_admin_column' => true,
        'rewrite'           => array('slug' => 'section', 'with_front' => false),
        'show_in_rest'      => false,
    ));

    register_post_type('tawfeer_order', array(
        'labels' => array(
            'name'               => 'الطلبات',
            'singular_name'      => 'طلب',
            'edit_item'          => 'عرض الطلب',
            'view_item'          => 'عرض الطلب',
            'search_items'       => 'بحث الطلبات',
            'not_found'          => 'لا توجد طلبات',
            'not_found_in_trash' => 'لا توجد طلبات في سلة المهملات',
            'menu_name'          => 'طلبات توفير',
        ),
        'public'             => false,
        'show_ui'            => true,
        'show_in_menu'       => true,
        'capability_type'    => 'post',
        'capabilities'       => array(
            'create_posts' => 'do_not_allow',
        ),
        'map_meta_cap'       => true,
        'menu_icon'          => 'dashicons-clipboard',
        'menu_position'      => 6,
        'supports'           => array('title'),
        'has_archive'        => false,
        'publicly_queryable' => false,
        'rewrite'            => false,
    ));
}
add_action('init', 'tawfeer_register_post_types');
