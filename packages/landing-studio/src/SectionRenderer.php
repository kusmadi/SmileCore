<?php

declare(strict_types=1);

namespace SmileCore\LandingStudio;

/**
 * Renders a section to semantic, responsive HTML. Every value is escaped and every URL is
 * filtered, because section content is editable data, not trusted markup.
 */
final class SectionRenderer
{
    /**
     * @param array<string, mixed> $section
     */
    public static function render(array $section, string $baseUrl = ''): string
    {
        /** @var array<string, mixed> $content */
        $content = $section['content'];
        /** @var array<string, mixed> $style */
        $style = $section['style'];
        $type = (string) $section['type'];
        $variant = (string) $section['variant'];

        $inner = match ($type) {
            'hero' => self::hero($content, $variant),
            'features' => self::features($content, $variant),
            'benefits' => self::benefits($content, $variant),
            'stats' => self::stats($content, $variant),
            'logos' => self::logos($content, $variant),
            'testimonials' => self::testimonials($content, $variant),
            'pricing' => self::pricing($content, $variant),
            'comparison' => self::comparison($content, $variant),
            'gallery' => self::gallery($content, $variant),
            'video' => self::video($content, $variant),
            'team' => self::team($content, $variant),
            'partners' => self::partners($content, $variant),
            'faq' => self::faq($content, $variant),
            'contact' => self::contact($content, $variant),
            'newsletter' => self::newsletter($content, $variant),
            'cta' => self::cta($content, $variant),
            'footer' => self::footer($content, $variant),
            default => '',
        };

        $classes = [
            'sc-section',
            'sc-section--' . $type,
            'sc-section--' . $variant,
            'sc-pad--' . (string) $style['padding'],
        ];

        if (($style['align'] ?? '') === 'center') {
            $classes[] = 'sc-align-center';
        }

        $inline = '';

        if ((string) $style['background'] !== '') {
            $inline .= 'background:' . (string) $style['background'] . ';';
        }

        if ((string) $style['text'] !== '') {
            $inline .= 'color:' . (string) $style['text'] . ';';
        }

        $id = 'section-' . (string) $section['id'];

        if ($type === 'footer') {
            return sprintf(
                "<footer id=\"%s\" class=\"%s\"%s>\n<div class=\"sc-container\">\n%s\n</div>\n</footer>\n",
                self::e($id),
                self::e(implode(' ', $classes)),
                $inline === '' ? '' : ' style="' . self::e($inline) . '"',
                $inner,
            );
        }

        return sprintf(
            "<section id=\"%s\" class=\"%s\"%s>\n<div class=\"sc-container\">\n%s\n</div>\n</section>\n",
            self::e($id),
            self::e(implode(' ', $classes)),
            $inline === '' ? '' : ' style="' . self::e($inline) . '"',
            $inner,
        );
    }

    /**
     * @param array<string, mixed> $content
     */
    private static function hero(array $content, string $variant): string
    {
        $text = self::heading((string) $content['eyebrow'], (string) $content['title'], (string) $content['subtitle'], $variant !== 'split', 1);
        $text .= self::actions(
            (string) $content['ctaLabel'],
            (string) $content['ctaUrl'],
            (string) $content['secondaryLabel'],
            (string) $content['secondaryUrl'],
        );

        $image = self::image((string) $content['image'], (string) $content['imageAlt'], 'sc-hero__image');

        if ($variant === 'split') {
            return '<div class="sc-split"><div class="sc-split__text">' . $text . '</div><div class="sc-split__media">'
                . ($image !== '' ? $image : '<div class="sc-placeholder" aria-hidden="true"></div>')
                . '</div></div>';
        }

        return '<div class="sc-hero__text">' . $text . '</div>'
            . ($image !== '' ? '<div class="sc-hero__media">' . $image . '</div>' : '');
    }

    /**
     * @param array<string, mixed> $content
     */
    private static function features(array $content, string $variant): string
    {
        $html = self::heading((string) $content['eyebrow'], (string) $content['title'], (string) $content['subtitle'], true);
        $items = self::items($content['items']);
        $cards = '';

        foreach ($items as $item) {
            $cards .= '<article class="sc-card">'
                . '<span class="sc-icon" aria-hidden="true">' . self::icon((string) ($item['icon'] ?? 'check')) . '</span>'
                . '<h3>' . self::e($item['title'] ?? '') . '</h3>'
                . '<p>' . self::e($item['description'] ?? '') . '</p>'
                . '</article>';
        }

        $class = $variant === 'list' ? 'sc-features__list' : 'sc-grid sc-grid--3';

        return $html . '<div class="' . $class . '">' . $cards . '</div>';
    }

    /**
     * @param array<string, mixed> $content
     */
    private static function benefits(array $content, string $variant): string
    {
        $items = self::items($content['items']);
        $list = '<ul class="sc-checklist">';

        foreach ($items as $item) {
            $list .= '<li><span class="sc-check" aria-hidden="true">' . self::icon('check') . '</span>'
                . '<div><strong>' . self::e($item['title'] ?? '') . '</strong>'
                . '<p>' . self::e($item['description'] ?? '') . '</p></div></li>';
        }

        $list .= '</ul>';
        $html = self::heading('', (string) $content['title'], (string) $content['text'], false);

        if ($variant === 'cards') {
            $html .= $list;
        } else {
            $image = self::image((string) $content['image'], (string) $content['imageAlt'], 'sc-benefits__image');
            $html = '<div class="sc-split"><div class="sc-split__text">' . $html . $list . '</div>'
                . '<div class="sc-split__media">' . ($image !== '' ? $image : '<div class="sc-placeholder" aria-hidden="true"></div>') . '</div></div>';
        }

        return $html;
    }

    /**
     * @param array<string, mixed> $content
     */
    private static function stats(array $content, string $variant): string
    {
        $html = self::heading('', (string) $content['title'], '', true);
        $items = self::items($content['items']);
        $html .= '<div class="sc-stats' . ($variant === 'cards' ? ' sc-stats--cards' : '') . '">';

        foreach ($items as $item) {
            $html .= '<div class="sc-stat"><strong>' . self::e($item['value'] ?? '') . '</strong>'
                . '<span>' . self::e($item['label'] ?? '') . '</span></div>';
        }

        return $html . '</div>';
    }

    /**
     * @param array<string, mixed> $content
     */
    private static function logos(array $content, string $variant): string
    {
        $html = self::heading('', (string) $content['title'], '', true);
        $html .= '<div class="sc-logos' . ($variant === 'grid' ? ' sc-logos--grid' : '') . '">';

        foreach (self::items($content['items']) as $item) {
            $image = self::image((string) ($item['image'] ?? ''), (string) ($item['name'] ?? ''), 'sc-logo');

            $html .= '<div class="sc-logo-item">'
                . ($image !== '' ? $image : '<span>' . self::e($item['name'] ?? '') . '</span>')
                . '</div>';
        }

        return $html . '</div>';
    }

    /**
     * @param array<string, mixed> $content
     */
    private static function testimonials(array $content, string $variant): string
    {
        $html = self::heading('', (string) $content['title'], '', true);
        $items = self::items($content['items']);
        $html .= $variant === 'quote'
            ? '<div class="sc-quotes">'
            : '<div class="sc-grid sc-grid--2">';

        foreach ($items as $item) {
            $html .= '<figure class="sc-quote"><blockquote>' . self::e($item['quote'] ?? '') . '</blockquote>'
                . '<figcaption><strong>' . self::e($item['name'] ?? '') . '</strong>'
                . '<span>' . self::e($item['role'] ?? '') . '</span></figcaption></figure>';
        }

        return $html . '</div>';
    }

    /**
     * @param array<string, mixed> $content
     */
    private static function pricing(array $content, string $variant): string
    {
        $html = self::heading((string) $content['eyebrow'], (string) $content['title'], (string) $content['subtitle'], true);
        $html .= '<div class="sc-pricing' . ($variant === 'compact' ? ' sc-pricing--compact' : '') . '">';
        $plans = self::items($content['plans']);

        foreach ($plans as $plan) {
            $features = is_array($plan['features'] ?? null) ? $plan['features'] : [];
            $html .= '<article class="sc-plan' . (($plan['featured'] ?? false) ? ' sc-plan--featured' : '') . '">';

            if (($plan['featured'] ?? false) === true) {
                $html .= '<span class="sc-plan__badge">Paling populer</span>';
            }

            $html .= '<h3>' . self::e($plan['name'] ?? '') . '</h3>'
                . '<p class="sc-plan__description">' . self::e($plan['description'] ?? '') . '</p>'
                . '<p class="sc-plan__price"><strong>' . self::e($plan['price'] ?? '') . '</strong>'
                . '<span>' . self::e($plan['period'] ?? '') . '</span></p>'
                . '<ul class="sc-plan__features">';

            foreach ($features as $feature) {
                $html .= '<li>' . self::icon('check') . self::e(is_scalar($feature) ? (string) $feature : '') . '</li>';
            }

            $html .= '</ul>' . self::button((string) ($plan['ctaLabel'] ?? ''), (string) ($plan['ctaUrl'] ?? ''), ($plan['featured'] ?? false) ? 'primary' : 'secondary')
                . '</article>';
        }

        return $html . '</div>';
    }

    /**
     * @param array<string, mixed> $content
     */
    private static function comparison(array $content, string $variant): string
    {
        $html = self::heading('', (string) $content['title'], '', true);
        /** @var list<string> $columns */
        $columns = is_array($content['columns'] ?? null) ? array_values(array_map('strval', $content['columns'])) : [];
        $html .= '<div class="sc-table-wrap"><table class="sc-table"><thead><tr>';

        foreach ($columns as $column) {
            $html .= '<th scope="col">' . self::e($column) . '</th>';
        }

        $html .= '</tr></thead><tbody>';

        foreach (self::items($content['rows']) as $row) {
            $values = is_array($row['values'] ?? null) ? array_values($row['values']) : [];
            $html .= '<tr><th scope="row">' . self::e($row['label'] ?? '') . '</th>';

            for ($index = 1, $count = count($columns); $index < $count; $index++) {
                $value = $values[$index - 1] ?? '';
                $html .= '<td>' . self::e(is_scalar($value) ? (string) $value : '') . '</td>';
            }

            $html .= '</tr>';
        }

        return $html . '</tbody></table></div>';
    }

    /**
     * @param array<string, mixed> $content
     */
    private static function gallery(array $content, string $variant): string
    {
        $html = self::heading('', (string) $content['title'], '', true);
        $html .= '<div class="sc-gallery' . ($variant === 'masonry' ? ' sc-gallery--masonry' : '') . '">';

        foreach (self::items($content['items']) as $item) {
            $image = self::image((string) ($item['image'] ?? ''), (string) ($item['alt'] ?? ''), 'sc-gallery__image');
            $html .= '<figure class="sc-gallery__item">'
                . ($image !== '' ? $image : '<div class="sc-placeholder" role="img" aria-label="' . self::e($item['alt'] ?? '') . '"></div>')
                . ((string) ($item['caption'] ?? '') !== '' ? '<figcaption>' . self::e($item['caption']) . '</figcaption>' : '')
                . '</figure>';
        }

        return $html . '</div>';
    }

    /**
     * @param array<string, mixed> $content
     */
    private static function video(array $content, string $variant): string
    {
        $html = self::heading('', (string) $content['title'], (string) $content['caption'], true);
        $embed = self::url((string) $content['embedUrl']);
        $class = $variant === 'narrow' ? 'sc-video sc-video--narrow' : 'sc-video';

        if ($embed === '#') {
            return $html . '<div class="' . $class . '"><div class="sc-placeholder" role="img" aria-label="Video belum diatur"></div></div>';
        }

        return $html . '<div class="' . $class . '"><iframe src="' . self::e($embed) . '" title="' . self::e((string) $content['title']) . '" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></div>';
    }

    /**
     * @param array<string, mixed> $content
     */
    private static function team(array $content, string $variant): string
    {
        $html = self::heading('', (string) $content['title'], '', true);
        $html .= '<div class="sc-grid sc-grid--' . ($variant === 'compact' ? '4' : '3') . '">';

        foreach (self::items($content['items']) as $item) {
            $name = (string) ($item['name'] ?? '');
            $image = self::image((string) ($item['image'] ?? ''), (string) ($item['alt'] ?? $name), 'sc-avatar');
            $html .= '<article class="sc-card sc-member">'
                . ($image !== '' ? $image : '<div class="sc-avatar sc-avatar--initial" aria-hidden="true">' . self::e(self::initials($name)) . '</div>')
                . '<h3>' . self::e($name) . '</h3>'
                . '<p class="sc-member__role">' . self::e($item['role'] ?? '') . '</p>'
                . ((string) ($item['bio'] ?? '') !== '' ? '<p>' . self::e($item['bio']) . '</p>' : '')
                . '</article>';
        }

        return $html . '</div>';
    }

    /**
     * @param array<string, mixed> $content
     */
    private static function partners(array $content, string $variant): string
    {
        $html = self::heading('', (string) $content['title'], '', true);
        $html .= '<div class="sc-logos' . ($variant === 'grid' ? ' sc-logos--grid' : '') . '">';

        foreach (self::items($content['items']) as $item) {
            $html .= '<a class="sc-logo-item" href="' . self::e(self::url((string) ($item['url'] ?? '#'))) . '">'
                . self::e($item['name'] ?? '') . '</a>';
        }

        return $html . '</div>';
    }

    /**
     * @param array<string, mixed> $content
     */
    private static function faq(array $content, string $variant): string
    {
        $html = self::heading('', (string) $content['title'], '', true);
        $html .= '<div class="sc-faq' . ($variant === 'two-columns' ? ' sc-faq--two' : '') . '">';

        foreach (self::items($content['items']) as $item) {
            $html .= '<details class="sc-faq__item"><summary>' . self::e($item['question'] ?? '') . '</summary>'
                . '<p>' . self::e($item['answer'] ?? '') . '</p></details>';
        }

        return $html . '</div>';
    }

    /**
     * @param array<string, mixed> $content
     */
    private static function contact(array $content, string $variant): string
    {
        $details = '<div class="sc-contact__details">';
        $email = trim((string) $content['email']);

        if ($email !== '') {
            $details .= '<p><span class="sc-contact__label">Email</span><a href="mailto:' . self::e($email) . '">' . self::e($email) . '</a></p>';
        }

        $whatsapp = preg_replace('/[^0-9]/', '', (string) $content['whatsapp']);

        if (is_string($whatsapp) && $whatsapp !== '') {
            $message = rawurlencode((string) $content['whatsappMessage']);
            $details .= '<p><span class="sc-contact__label">WhatsApp</span><a href="https://wa.me/' . self::e($whatsapp) . '?text=' . self::e($message) . '" rel="noopener">+' . self::e($whatsapp) . '</a></p>';
        }

        if ((string) $content['address'] !== '') {
            $details .= '<p><span class="sc-contact__label">Alamat</span><span>' . nl2br(self::e((string) $content['address'])) . '</span></p>';
        }

        $details .= '</div>';
        $text = self::heading('', (string) $content['title'], (string) $content['text'], $variant === 'centered');

        if ($variant === 'centered') {
            return $text . $details;
        }

        return '<div class="sc-split"><div class="sc-split__text">' . $text . '</div>'
            . '<div class="sc-split__media sc-contact__card">' . $details . '</div></div>';
    }

    /**
     * @param array<string, mixed> $content
     */
    private static function newsletter(array $content, string $variant): string
    {
        $html = self::heading('', (string) $content['title'], (string) $content['text'], true);
        $action = self::url((string) $content['action']);

        if ($action !== '#') {
            $html .= '<form class="sc-newsletter__form" action="' . self::e($action) . '" method="post">'
                . '<label class="sc-visually-hidden" for="newsletter-email">Email</label>'
                . '<input id="newsletter-email" type="email" name="email" required placeholder="' . self::e((string) $content['placeholder']) . '">'
                . '<button type="submit">' . self::e((string) $content['buttonLabel']) . '</button>'
                . '</form>';
        } else {
            $html .= '<p class="sc-newsletter__note">Form newsletter belum dihubungkan ke penyedia layanan. Atur URL action di editor.</p>';
        }

        if ((string) $content['note'] !== '') {
            $html .= '<p class="sc-newsletter__note">' . self::e((string) $content['note']) . '</p>';
        }

        return '<div class="sc-newsletter sc-newsletter--' . $variant . '">' . $html . '</div>';
    }

    /**
     * @param array<string, mixed> $content
     */
    private static function cta(array $content, string $variant): string
    {
        return '<div class="sc-cta sc-cta--' . $variant . '">'
            . self::heading('', (string) $content['title'], (string) $content['text'], true)
            . self::button((string) $content['label'], (string) $content['url'], 'primary')
            . '</div>';
    }

    /**
     * @param array<string, mixed> $content
     */
    private static function footer(array $content, string $variant): string
    {
        $html = '<div class="sc-footer sc-footer--' . $variant . '">';
        $html .= '<div class="sc-footer__brand"><strong>' . self::e((string) $content['text']) . '</strong></div>';

        $links = self::items($content['links']);

        if ($links !== []) {
            $html .= '<nav class="sc-footer__links" aria-label="Tautan footer">';

            foreach ($links as $link) {
                $html .= '<a href="' . self::e(self::url((string) ($link['url'] ?? '#'))) . '">'
                    . self::e($link['label'] ?? '') . '</a>';
            }

            $html .= '</nav>';
        }

        $copyright = (string) $content['copyright'];

        if ($copyright === '') {
            $copyright = '© ' . gmdate('Y');
        }

        return $html . '<p class="sc-footer__copy">' . self::e($copyright) . '</p></div>';
    }

    private static function heading(string $eyebrow, string $title, string $subtitle, bool $center, int $level = 2): string
    {
        if ($eyebrow === '' && $title === '' && $subtitle === '') {
            return '';
        }

        $html = '<div class="sc-heading' . ($center ? ' sc-heading--center' : '') . '">';

        if ($eyebrow !== '') {
            $html .= '<p class="sc-eyebrow">' . self::e($eyebrow) . '</p>';
        }

        if ($title !== '') {
            $tag = $level === 1 ? 'h1' : 'h2';
            $html .= '<' . $tag . '>' . self::e($title) . '</' . $tag . '>';
        }

        if ($subtitle !== '') {
            $html .= '<p class="sc-subtitle">' . self::e($subtitle) . '</p>';
        }

        return $html . '</div>';
    }

    private static function actions(string $primaryLabel, string $primaryUrl, string $secondaryLabel, string $secondaryUrl): string
    {
        $html = '';

        if ($primaryLabel !== '') {
            $html .= self::button($primaryLabel, $primaryUrl, 'primary');
        }

        if ($secondaryLabel !== '') {
            $html .= self::button($secondaryLabel, $secondaryUrl, 'secondary');
        }

        return $html === '' ? '' : '<div class="sc-actions">' . $html . '</div>';
    }

    private static function button(string $label, string $url, string $variant): string
    {
        if ($label === '') {
            return '';
        }

        return '<a class="sc-button sc-button--' . $variant . '" href="' . self::e(self::url($url)) . '">' . self::e($label) . '</a>';
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function items(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $items = [];

        foreach ($value as $item) {
            if (is_array($item)) {
                /** @var array<string, mixed> $item */
                $items[] = $item;
            }
        }

        return $items;
    }

    private static function image(string $url, string $alt, string $class): string
    {
        $url = self::url($url);

        if ($url === '#') {
            return '';
        }

        return '<img class="' . self::e($class) . '" src="' . self::e($url) . '" alt="' . self::e($alt) . '" loading="lazy" decoding="async">';
    }

    private static function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $initials = '';

        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= strtoupper(substr($part, 0, 1));
        }

        return $initials === '' ? '?' : $initials;
    }

    /**
     * Only http(s), mailto, tel, anchors and relative paths are allowed. Anything else
     * (notably `javascript:`) becomes `#`.
     */
    public static function url(string $url): string
    {
        $url = trim($url);

        if ($url === '') {
            return '#';
        }

        if (preg_match('/^(https?:|mailto:|tel:|sms:)/i', $url) === 1) {
            return $url;
        }

        if (str_starts_with($url, '#') || str_starts_with($url, '/') || str_starts_with($url, './') || str_starts_with($url, '../')) {
            return $url;
        }

        if (preg_match('/^[a-z0-9._~!$&\'()*+,;=:@%\/?-]+$/i', $url) === 1) {
            return $url;
        }

        return '#';
    }

    private static function icon(string $name): string
    {
        $paths = [
            'check' => '<path d="m5 12 4 4L19 6"/>',
            'bolt' => '<path d="M13 2 4 14h6l-1 8 9-12h-6l1-8Z"/>',
            'shield' => '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6l-8-3Z"/><path d="m9 12 2 2 4-4"/>',
            'chart' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
            'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
            'heart' => '<path d="M20.8 5.6a5 5 0 0 0-7.1 0L12 7.3l-1.7-1.7a5 5 0 0 0-7.1 7.1L12 21l8.8-8.3a5 5 0 0 0 0-7.1Z"/>',
            'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        ];

        return '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            . ($paths[$name] ?? $paths['check']) . '</svg>';
    }

    private static function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
