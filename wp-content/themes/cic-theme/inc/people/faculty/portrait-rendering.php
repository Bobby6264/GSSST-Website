<?php

if (!defined('ABSPATH')) {
    exit();
}

/**
 * Render faculty photo or high-fidelity local academic SVG avatar.
 * Guarantees zero external internet requests and zero broken images.
 *
 * @param array $member Faculty member data array.
 * @param string $class CSS class for the image element.
 * @return string HTML img or svg string.
 */
function cic_render_faculty_photo($member, $class = 'faculty-card-photo')
{
    $photo_url = !empty($member['photo_url']) ? $member['photo_url'] : '';
    $name = !empty($member['name']) ? $member['name'] : 'Faculty';

    if (!empty($photo_url) && (strpos($photo_url, 'http') === 0 || strpos($photo_url, '/') === 0)) {
        return sprintf(
            '<img src="%s" alt="%s" class="%s" style="%s" loading="lazy">',
            esc_url($photo_url),
            esc_attr($name),
            esc_attr($class),
            esc_attr(cic_image_frame_style($member['photo_frame'] ?? [])),
        );
    }

    // Extract initials (e.g. "Prof. Arundhati Sharma" -> "AS", "Dr. Elena Rostova" -> "ER")
    $clean_name = trim(preg_replace('/^(Prof\.|Dr\.|Mr\.|Ms\.|Mrs\.)\s+/i', '', $name));
    $parts = preg_split('/\s+/', $clean_name);
    $initials = '';
    if (count($parts) >= 2) {
        $initials = mb_substr($parts[0], 0, 1) . mb_substr($parts[count($parts) - 1], 0, 1);
    } elseif (!empty($parts[0])) {
        $initials = mb_substr($parts[0], 0, 2);
    } else {
        $initials = 'FA';
    }
    $initials = strtoupper($initials);

    $hash = crc32($initials);
    $gradients = [
        ['#0f172a', '#1e3a8a'],
        ['#1e293b', '#2563eb'],
        ['#1e1b4b', '#3730a3'],
        ['#064e3b', '#0d9488'],
        ['#312e81', '#1d4ed8'],
        ['#7c2d12', '#ea580c'],
    ];
    $c = $gradients[abs($hash) % count($gradients)];
    $grad_id = 'grad_' . substr(md5($name), 0, 8);

    return sprintf(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 340" class="%s faculty-avatar-svg" style="width:100%%;height:100%%;display:block;">' .
            '<defs><linearGradient id="%s" x1="0%%" y1="0%%" x2="100%%" y2="100%%">' .
            '<stop offset="0%%" stop-color="%s"/><stop offset="100%%" stop-color="%s"/>' .
            '</linearGradient></defs>' .
            '<rect width="400" height="340" fill="url(#%s)"/>' .
            '<circle cx="200" cy="170" r="130" fill="none" stroke="rgba(255,255,255,0.12)" stroke-width="2"/>' .
            '<path d="M200 65 L260 98 L200 130 L140 98 Z" fill="none" stroke="rgba(255,255,255,0.22)" stroke-width="2.5"/>' .
            '<path d="M165 112 L165 145 Q200 170 235 145 L235 112" fill="none" stroke="rgba(255,255,255,0.22)" stroke-width="2.5"/>' .
            '<text x="200" y="235" font-family="-apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif" font-size="76" font-weight="800" fill="#ffffff" text-anchor="middle" letter-spacing="4">%s</text>' .
            '</svg>',
        esc_attr($class),
        esc_attr($grad_id),
        esc_attr($c[0]),
        esc_attr($c[1]),
        esc_attr($grad_id),
        esc_html($initials),
    );
}
