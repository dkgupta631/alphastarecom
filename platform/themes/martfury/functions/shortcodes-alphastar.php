<?php

use Botble\Theme\Facades\Theme;

/*
 * AlphaStarEcom page sections.
 *
 *  [alphastar-contact][/alphastar-contact]  Contact page: details cards, message form and map.
 *      Optional attribute map_url="https://www.google.com/maps/embed?pb=..." (Google Maps "Embed a map" link).
 *  [alphastar-about][/alphastar-about]      About page: who we are, services, how it works.
 *  [alphastar-career][/alphastar-career]    Career page: why join, benefits, teams, hiring process.
 *
 * Phone, email and address come from Theme Options (the same values the footer shows).
 */

app()->booted(function (): void {
    if (! function_exists('add_shortcode')) {
        return;
    }

    add_shortcode('alphastar-contact', __('AlphaStar contact page'), __('Contact details, message form and map'), function ($shortcode) {
        return Theme::partial('short-codes.alphastar-contact', [
            'mapUrl' => alphastar_map_embed_url($shortcode->map_url ?? null),
        ]);
    });

    add_shortcode('alphastar-about', __('AlphaStar about page'), __('About the marketplace and its services'), function () {
        return Theme::partial('short-codes.alphastar-about');
    });

    add_shortcode('alphastar-career', __('AlphaStar career page'), __('Why join, benefits, teams and hiring process'), function () {
        return Theme::partial('short-codes.alphastar-career');
    });
});

if (! function_exists('alphastar_map_embed_url')) {
    /** Only Google Maps embed links are accepted, so the page never frames another site. */
    function alphastar_map_embed_url(?string $url): string
    {
        $default = 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3596.1883161654646!2d55.7837071740031!3d25.665051477412458!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3ef60bee567a253b%3A0x80fd444807765d7!2sRAKEZ%20Compass%20Coworking%20Centre!5e0!3m2!1sen!2sus!4v1797514497117!5m2!1sen!2sus';

        $url = trim(html_entity_decode((string) $url));

        return str_starts_with($url, 'https://www.google.com/maps/embed?') ? $url : $default;
    }
}

if (! function_exists('alphastar_contact_details')) {
    /** @return array{phone: ?string, phone_link: ?string, email: ?string, address: ?string, address_link: ?string} */
    function alphastar_contact_details(): array
    {
        $phone = trim((string) theme_option('hotline')) ?: null;
        $email = trim((string) theme_option('email')) ?: null;
        $address = trim((string) theme_option('address')) ?: null;

        return [
            'phone' => $phone,
            'phone_link' => $phone ? 'tel:'.preg_replace('/[^0-9+]/', '', $phone) : null,
            'email' => $email,
            'address' => $address,
            'address_link' => $address ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($address) : null,
        ];
    }
}
