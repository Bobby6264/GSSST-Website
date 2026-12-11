<?php

if (!defined('ABSPATH')) {
    exit();
}

/**
 * Sanitization Helpers
 */
function cic_sanitize_header_settings($input)
{
    $clean = [];
    $clean['dept_name'] = isset($input['dept_name'])
        ? sanitize_text_field($input['dept_name'])
        : '';
    $clean['dept_subtitle'] = isset($input['dept_subtitle'])
        ? sanitize_text_field($input['dept_subtitle'])
        : '';
    $clean['logo_url'] = isset($input['logo_url']) ? esc_url_raw($input['logo_url']) : '';
    $clean['logo_frame'] = $clean['logo_url']
        ? cic_saved_or_submitted_image_frame($input['logo_frame'] ?? null)
        : [];
    $clean['dept_logo_url'] = isset($input['dept_logo_url'])
        ? esc_url_raw($input['dept_logo_url'])
        : '';
    $clean['dept_logo_frame'] = $clean['dept_logo_url']
        ? cic_saved_or_submitted_image_frame($input['dept_logo_frame'] ?? null)
        : [];

    // Multi-tier Hierarchical Nav Headings (Heading -> Subheading -> Sub-subheading)
    $clean['nav_headings'] = [];
    if (!empty($input['nav_headings']) && is_array($input['nav_headings'])) {
        // Enforce maximum 8 navbar headings
        $input_headings = array_slice($input['nav_headings'], 0, 8);
        foreach ($input_headings as $h) {
            $h_title = isset($h['title']) ? sanitize_text_field($h['title']) : '';
            $h_url = isset($h['url']) ? esc_url_raw($h['url']) : '#';
            if ($h_title === '') {
                continue;
            }

            $subheadings = [];
            if (!empty($h['subheadings']) && is_array($h['subheadings'])) {
                foreach ($h['subheadings'] as $sub) {
                    $sub_title = isset($sub['title']) ? sanitize_text_field($sub['title']) : '';
                    $sub_url = isset($sub['url']) ? esc_url_raw($sub['url']) : '#';
                    if ($sub_title === '') {
                        continue;
                    }

                    $sub_subheadings = [];
                    if (!empty($sub['sub_subheadings']) && is_array($sub['sub_subheadings'])) {
                        foreach ($sub['sub_subheadings'] as $sub3) {
                            $sub3_title = isset($sub3['title'])
                                ? sanitize_text_field($sub3['title'])
                                : '';
                            $sub3_url = isset($sub3['url']) ? esc_url_raw($sub3['url']) : '#';
                            if ($sub3_title !== '') {
                                $sub_subheadings[] = [
                                    'title' => $sub3_title,
                                    'url' => $sub3_url,
                                ];
                            }
                        }
                    }

                    $subheadings[] = [
                        'title' => $sub_title,
                        'url' => $sub_url,
                        'sub_subheadings' => $sub_subheadings,
                    ];
                }
            }

            $clean['nav_headings'][] = [
                'title' => $h_title,
                'url' => $h_url,
                'subheadings' => $subheadings,
            ];
        }
    }

    return $clean;
}

function cic_sanitize_footer_settings($input)
{
    $clean = [];
    $clean['brand_title'] = isset($input['brand_title'])
        ? sanitize_text_field($input['brand_title'])
        : '';
    $clean['brand_address'] = isset($input['brand_address'])
        ? sanitize_textarea_field($input['brand_address'])
        : '';
    $clean['brand_logo_url'] = isset($input['brand_logo_url'])
        ? esc_url_raw($input['brand_logo_url'])
        : '';
    $clean['brand_logo_frame'] = $clean['brand_logo_url']
        ? cic_saved_or_submitted_image_frame($input['brand_logo_frame'] ?? null)
        : [];

    $clean['quick_links'] = [];
    if (!empty($input['quick_links']) && is_array($input['quick_links'])) {
        foreach ($input['quick_links'] as $item) {
            $title = isset($item['title']) ? sanitize_text_field($item['title']) : '';
            $url = isset($item['url']) ? esc_url_raw($item['url']) : '#';
            if ($title !== '') {
                $clean['quick_links'][] = ['title' => $title, 'url' => $url];
            }
        }
    }

    $clean['academics_links'] = [];
    if (!empty($input['academics_links']) && is_array($input['academics_links'])) {
        foreach ($input['academics_links'] as $item) {
            $title = isset($item['title']) ? sanitize_text_field($item['title']) : '';
            $url = isset($item['url']) ? esc_url_raw($item['url']) : '#';
            if ($title !== '') {
                $clean['academics_links'][] = ['title' => $title, 'url' => $url];
            }
        }
    }

    $clean['contact_email'] = isset($input['contact_email'])
        ? sanitize_email($input['contact_email'])
        : '';
    $clean['contact_phone'] = isset($input['contact_phone'])
        ? sanitize_text_field($input['contact_phone'])
        : '';
    $clean['copyright_text'] = isset($input['copyright_text'])
        ? wp_kses_post($input['copyright_text'])
        : '';

    $clean['legal_links'] = [];
    if (!empty($input['legal_links']) && is_array($input['legal_links'])) {
        foreach ($input['legal_links'] as $item) {
            $title = isset($item['title']) ? sanitize_text_field($item['title']) : '';
            $url = isset($item['url']) ? esc_url_raw($item['url']) : '#';
            if ($title !== '') {
                $clean['legal_links'][] = ['title' => $title, 'url' => $url];
            }
        }
    }

    $clean['show_map'] = !empty($input['show_map']) ? 1 : 0;
    $clean['map_title'] = isset($input['map_title'])
        ? sanitize_text_field($input['map_title'])
        : 'FIND US';
    $clean['map_location_name'] = isset($input['map_location_name'])
        ? sanitize_text_field($input['map_location_name'])
        : 'Takshashila Building, IIT Kharagpur';
    $clean['map_embed_url'] = isset($input['map_embed_url'])
        ? esc_url_raw($input['map_embed_url'])
        : '';

    return $clean;
}

function cic_sanitize_hero_settings($input)
{
    $clean = [];
    $clean['title'] = isset($input['title']) ? sanitize_text_field($input['title']) : '';
    $clean['headings'] = isset($input['headings'])
        ? sanitize_textarea_field($input['headings'])
        : '';
    $clean['subtitle'] = isset($input['subtitle'])
        ? sanitize_textarea_field($input['subtitle'])
        : '';

    // Keep historical slides when saving the current hero settings.
    $saved = get_option('cic_hero_settings', []);
    if (isset($saved['slides'])) {
        $clean['slides'] = $saved['slides'];
    }

    $clean['buttons'] = [];
    if (!empty($input['buttons']) && is_array($input['buttons'])) {
        foreach ($input['buttons'] as $btn) {
            $text = isset($btn['text']) ? sanitize_text_field($btn['text']) : '';
            $url = isset($btn['url']) ? esc_url_raw($btn['url']) : '#';
            $style =
                isset($btn['style']) &&
                in_array($btn['style'], ['primary', 'secondary', 'outline'], true)
                    ? $btn['style']
                    : 'primary';
            $new_tab = !empty($btn['new_tab']) ? 1 : 0;
            if ($text !== '') {
                $clean['buttons'][] = [
                    'text' => $text,
                    'url' => $url,
                    'style' => $style,
                    'new_tab' => $new_tab,
                ];
            }
        }
    }

    return $clean;
}

function cic_sanitize_news_settings($input)
{
    $clean = [];
    $clean['ticker_count'] = isset($input['ticker_count'])
        ? max(1, min(50, absint($input['ticker_count'])))
        : 10;
    $clean['events_count'] = isset($input['events_count'])
        ? max(1, min(50, absint($input['events_count'])))
        : 10;
    $clean['news_count'] = isset($input['news_count'])
        ? max(1, min(50, absint($input['news_count'])))
        : 10;
    return $clean;
}

function cic_sanitize_about_head_settings($input)
{
    $clean = [];
    $clean['about_title'] = isset($input['about_title'])
        ? sanitize_text_field($input['about_title'])
        : '';
    $clean['established_text'] = isset($input['established_text'])
        ? sanitize_text_field($input['established_text'])
        : '';
    $clean['about_body'] = isset($input['about_body']) ? wp_kses_post($input['about_body']) : '';
    $clean['visible_lines'] = isset($input['visible_lines']) ? absint($input['visible_lines']) : 0;
    $clean['read_more_text'] = isset($input['read_more_text'])
        ? sanitize_text_field($input['read_more_text'])
        : '';
    $clean['read_more_url'] = isset($input['read_more_url'])
        ? esc_url_raw($input['read_more_url'])
        : '#';

    $clean['details_table'] = [];
    if (!empty($input['details_table']) && is_array($input['details_table'])) {
        foreach ($input['details_table'] as $row) {
            $label = isset($row['label']) ? sanitize_text_field($row['label']) : '';
            $value = isset($row['value']) ? sanitize_text_field($row['value']) : '';
            if ($label !== '' || $value !== '') {
                $clean['details_table'][] = ['label' => $label, 'value' => $value];
            }
        }
    }

    // Head message
    $clean['head_tagline'] = isset($input['head_tagline'])
        ? sanitize_text_field($input['head_tagline'])
        : '';
    $clean['head_title'] = isset($input['head_title']) ? wp_kses_post($input['head_title']) : '';
    $clean['head_message'] = isset($input['head_message'])
        ? wp_kses_post($input['head_message'])
        : '';
    $clean['head_visible_lines'] = isset($input['head_visible_lines'])
        ? max(0, (int) $input['head_visible_lines'])
        : 0;
    $clean['head_read_more_text'] = isset($input['head_read_more_text'])
        ? sanitize_text_field($input['head_read_more_text'])
        : 'Read more';
    $clean['head_name'] = isset($input['head_name'])
        ? sanitize_text_field($input['head_name'])
        : '';
    $clean['head_role'] = isset($input['head_role'])
        ? sanitize_text_field($input['head_role'])
        : '';
    $clean['head_email'] = isset($input['head_email']) ? sanitize_email($input['head_email']) : '';
    $clean['head_photo_url'] = isset($input['head_photo_url'])
        ? esc_url_raw($input['head_photo_url'])
        : '';
    $clean['head_photo_frame'] = $clean['head_photo_url']
        ? cic_saved_or_submitted_image_frame($input['head_photo_frame'] ?? null)
        : [];

    return $clean;
}

function cic_sanitize_dept_settings($input)
{
    $clean = [];
    $clean['section_title'] = isset($input['section_title'])
        ? sanitize_text_field($input['section_title'])
        : '';
    $clean['section_description'] = isset($input['section_description'])
        ? sanitize_textarea_field($input['section_description'])
        : '';

    $clean['cards'] = [];
    if (!empty($input['cards']) && is_array($input['cards'])) {
        foreach ($input['cards'] as $card) {
            $title = isset($card['title']) ? sanitize_text_field($card['title']) : '';
            $desc = isset($card['description'])
                ? sanitize_textarea_field($card['description'])
                : '';
            $btn_text = isset($card['btn_text']) ? sanitize_text_field($card['btn_text']) : '';
            $btn_url = isset($card['btn_url']) ? esc_url_raw($card['btn_url']) : '#';
            $icon = isset($card['icon_type']) ? sanitize_text_field($card['icon_type']) : 'chip';
            if ($title !== '') {
                $clean['cards'][] = [
                    'title' => $title,
                    'description' => $desc,
                    'btn_text' => $btn_text,
                    'btn_url' => $btn_url,
                    'icon_type' => $icon,
                ];
            }
        }
    }

    $count = count($clean['cards']);
    if ($count < 3 || $count > 5) {
        add_settings_error(
            'cic_dept_settings',
            'invalid_count',
            __('Enter between 3 and 5 department cards. Changes were not saved.', 'cic-theme'),
        );
        return get_option('cic_dept_settings');
    }

    return $clean;
}

function cic_sanitize_academics_settings($input)
{
    $clean = [];
    $clean['section_title'] = isset($input['section_title'])
        ? sanitize_text_field($input['section_title'])
        : '';

    $clean['columns'] = [];
    if (!empty($input['columns']) && is_array($input['columns'])) {
        foreach ($input['columns'] as $col) {
            $col_title = isset($col['col_title']) ? sanitize_text_field($col['col_title']) : '';
            $items = [];
            if (!empty($col['items']) && is_array($col['items'])) {
                foreach ($col['items'] as $item) {
                    $t = isset($item['title']) ? sanitize_text_field($item['title']) : '';
                    $u = isset($item['url']) ? esc_url_raw($item['url']) : '#';
                    if ($t !== '') {
                        $items[] = ['title' => $t, 'url' => $u];
                    }
                }
            }
            if ($col_title !== '' || !empty($items)) {
                $clean['columns'][] = [
                    'col_title' => $col_title,
                    'items' => $items,
                ];
            }
        }
    }

    $count = count($clean['columns']);
    if ($count < 3 || $count > 5) {
        add_settings_error(
            'cic_academics_settings',
            'invalid_count',
            __(
                'Enter between 3 and 5 Academics & Resources groups. Changes were not saved.',
                'cic-theme',
            ),
        );
        return get_option('cic_academics_settings');
    }

    return $clean;
}

function cic_sanitize_gallery_settings($input)
{
    $clean = [];
    $clean['images'] = [];

    if (!empty($input['images']) && is_array($input['images'])) {
        foreach ($input['images'] as $img) {
            $type = isset($img['type']) && $img['type'] === 'video' ? 'video' : 'image';
            $url = isset($img['image_url']) ? esc_url_raw($img['image_url']) : '';
            $name = isset($img['name']) ? sanitize_text_field($img['name']) : '';
            $description = isset($img['description'])
                ? sanitize_text_field($img['description'])
                : '';
            $alt = isset($img['alt']) ? sanitize_text_field($img['alt']) : $name;
            $caption = isset($img['caption']) ? sanitize_text_field($img['caption']) : '';
            if (!empty($url)) {
                $clean['images'][] = [
                    'image_url' => $url,
                    'type' => $type,
                    'name' => $name,
                    'description' => $description,
                    'show_on_landing' => isset($img['show_on_landing'])
                        ? !empty($img['show_on_landing'])
                        : 1,
                    'alt' => $alt,
                    'caption' => $caption,
                    'frame' =>
                        $type === 'image'
                            ? cic_saved_or_submitted_image_frame($img['frame'] ?? null)
                            : [],
                ];
            }
        }
    }

    $valid_speeds = ['slow', 'normal', 'fast'];
    $clean['speed'] =
        isset($input['speed']) && in_array($input['speed'], $valid_speeds, true)
            ? $input['speed']
            : 'normal';
    $clean['pause_on_hover'] = !empty($input['pause_on_hover']) ? 1 : 0;

    return $clean;
}
