<?php
// Icons
function icon(string $name): string
{
    $paths = [
        'pin'    => '<path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        'user'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-5 4-7 8-7s7 2 8 7"/>',
        'arrow'  => '<path d="M4 12h16m-6-6 6 6-6 6"/>',
        'back'   => '<path d="M20 12H4m6-6-6 6 6 6"/>',
        'box'    => '<path d="m12 3 8 4.5v9L12 21l-8-4.5v-9zM4 7.5l8 4.5 8-4.5M12 12v9"/>',
        'shield' => '<path d="M12 3 5 6v6c0 4.5 3 7.5 7 9 4-1.5 7-4.5 7-9V6z"/><path d="m9 12 2 2 4-4"/>',
        'truck'  => '<path d="M2 6h12v11H2zM14 10h4l4 4v3h-8z"/><circle cx="7" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>',
        'ship'   => '<path d="M3 17l2 4h14l2-4-9-3zM12 14V4M8 7h8l-2 4h-4z"/>',
        'head'   => '<path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="2.5" y="13" width="4" height="6" rx="1.5"/><rect x="17.5" y="13" width="4" height="6" rx="1.5"/>',
        'seat'   => '<path d="M5 17V9l2-4h10l2 4v8M3 11h18v6H3zM6 17v2M18 17v2"/>',
        'fuel'   => '<path d="M5 21V4h9v17M3 21h13M14 11h3v6a2 2 0 0 0 4 0V9l-3-3M8 8h3"/>',
        'x4'     => '<circle cx="6" cy="6" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="6" cy="18" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="M8.5 6h7M12 6v12M8.5 18h7"/>',
        'gear'   => '<circle cx="12" cy="12" r="3"/><path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2 2M16.4 16.4l2 2M18.4 5.6l-2 2M7.6 16.4l-2 2"/>',
        'check'  => '<path d="m5 13 4 4 10-11"/>',
        'flag'   => '<path d="M6 21V4h12l-3 4 3 4H6"/>',
        'key'    => '<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9M17 6l3 3M14 9l2 2"/>',
        'menu'   => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'dash'   => '<rect x="3" y="3" width="8" height="8" rx="1"/><rect x="13" y="3" width="8" height="8" rx="1"/><rect x="3" y="13" width="8" height="8" rx="1"/><rect x="13" y="13" width="8" height="8" rx="1"/>',
        'car'    => '<path d="M3 16v-4l2-5h14l2 5v4H3z"/><circle cx="7" cy="16" r="2"/><circle cx="17" cy="16" r="2"/><path d="M5 12h14"/>',
        'cal'    => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'note'   => '<path d="M5 3h14v18H5zM9 8h6M9 12h6M9 16h4"/>',
        'users'  => '<circle cx="9" cy="8" r="3.5"/><path d="M2 20c.6-4 3-6 7-6s6.4 2 7 6M16 4.5a3.5 3.5 0 0 1 0 7M18 14c2.4.6 3.6 2.5 4 6"/>',
        'money'  => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="3"/><path d="M6 9v6M18 9v6"/>',
        'chat'   => '<path d="M4 19.5 5.3 15.6A8 8 0 1 1 8.6 18.8z"/><path d="M9.2 9.3c.3 1.9 1.7 3.6 3.6 4.4l1-1 1.7.7v1.3c-3.8.2-7-2.9-7.2-6.6h1.3l.6 1.7z"/>',
        'mail'   => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'chart'  => '<path d="M4 20V10M10 20V4M16 20v-7M21 20H3"/>',
        'cog'    => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-2.9-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 3.1 14H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.2-2.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1A1.7 1.7 0 0 0 10 3.1V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 2.9 1.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0 1.2 2.9H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
        'log'    => '<path d="M12 8v4l3 2"/><circle cx="12" cy="12" r="9"/>',
        'spark'  => '<path d="M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5 18 18M18 6l-2.5 2.5M8.5 15.5 6 18"/>',
        'eye'    => '<path d="M1.5 12S5.5 4.5 12 4.5 22.5 12 22.5 12 18.5 19.5 12 19.5 1.5 12 1.5 12Z"/><circle cx="12" cy="12" r="3.2"/>',
        'logout' => '<path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/>',
    ];
    return '<svg class="i" viewBox="0 0 24 24" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
}

// Eye button
function eye_button(string $inputId): string
{
    return '<button type="button" class="toggle-password" data-toggle-password="' . $inputId . '" aria-label="' . t('reg.show_password')
        . '" aria-pressed="false" data-label-show="' . t('reg.show_password') . '" data-label-hide="' . t('reg.hide_password') . '">' . icon('eye') . '</button>';
}

// Field errors
function field_class(array $errors, string $key): string
{
    return isset($errors[$key]) ? 'field invalid' : 'field';
}

function field_error(array $errors, string $key): string
{
    return isset($errors[$key]) ? '<div class="field-error">' . e($errors[$key]) . '</div>' : '';
}

// Vehicle picture
function vehicle_photo(?string $file): string
{
    if ($file !== null && $file !== '' && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $file)) {
        return url('images/vehicles/' . $file);
    }
    return url('images/site/no_photo.svg');
}

// Status name
// Payment pictures
function pay_logos(): string
{
    $methods = ['visa' => 'VISA', 'mastercard' => 'Mastercard', 'mobile_money' => msg('foot.mobile'), 'paystack' => 'Paystack'];
    $root = dirname(__DIR__, 2) . '/images/payments/';
    $html = '';
    foreach ($methods as $key => $label) {
        $inside = '<span>' . e($label) . '</span>';
        foreach (['png', 'jpg', 'webp', 'svg'] as $ext) {
            if (is_file($root . $key . '.' . $ext)) {
                $inside = '<img src="' . url('images/payments/' . $key . '.' . $ext) . '" alt="' . e($label) . '" height="34">';
                break;
            }
        }
        $html .= '<a class="pay-logo" href="' . url('views/about.php#payment') . '" title="' . e(msg('pay.how_title')) . '">' . $inside . '</a>';
    }
    return '<div class="pay-logos">' . $html . '</div>';
}

// WhatsApp link
function whatsapp_url(string $text = ''): string
{
    $number = preg_replace('/\D/', '', cfg('whatsapp'));
    if ($number === '') {
        return '';
    }
    return 'https://wa.me/' . $number . '?text=' . rawurlencode($text !== '' ? $text : msg('wa.hello'));
}

function status_label(string $status, string $origin = 'benin'): string
{
    return t('st.' . $status . ($status === 'confirmed' ? '_' . $origin : ''));
}

function status_pill(string $status, string $origin = 'benin'): string
{
    return '<span class="pill p-' . e($status) . '">' . status_label($status, $origin) . '</span>';
}

function pay_pill(string $state): string
{
    return '<span class="pill pay-' . e($state) . '">' . t('ps.' . $state) . '</span>';
}
