<?php

/**
 * Helper terpusat untuk tautan video YouTube.
 *
 * Semua bentuk tautan YouTube dinormalkan menjadi ID 11 karakter, lalu
 * diubah menjadi URL embed youtube-nocookie.com. Jangan menaruh URL
 * `watch?v=` langsung pada atribut `src` iframe.
 */

if (! function_exists('youtube_id')) {
    /**
     * Mengambil ID video YouTube (11 karakter) dari berbagai bentuk tautan.
     *
     * Didukung: watch?v=, youtu.be/, shorts/, embed/, live/, v/, tautan
     * dengan parameter tambahan (&t=, &list=, ?si=), serta ID yang ditulis
     * langsung.
     */
    function youtube_id(?string $tautan): ?string
    {
        $tautan = trim((string) $tautan);

        if ($tautan === '') {
            return null;
        }

        $tautan = html_entity_decode($tautan, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // ID video yang ditulis langsung.
        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $tautan) === 1) {
            return $tautan;
        }

        // Terima tautan tanpa skema (mis. www.youtube.com/watch?v=...).
        $url = preg_match('~^https?://~i', $tautan) === 1
            ? $tautan
            : 'https://' . ltrim($tautan, '/');

        $bagian = parse_url($url);

        if ($bagian === false || ! isset($bagian['host'])) {
            return null;
        }

        $host = strtolower($bagian['host']);
        $host = (string) preg_replace('/^(?:www\.|m\.|music\.)/', '', $host);
        $path = (string) ($bagian['path'] ?? '');

        if ($host === 'youtu.be') {
            $id = explode('/', trim($path, '/'))[0] ?? '';

            return preg_match('/^[A-Za-z0-9_-]{11}$/', $id) === 1 ? $id : null;
        }

        if (! in_array($host, ['youtube.com', 'youtube-nocookie.com'], true)) {
            return null;
        }

        // youtube.com/watch?v=ID (termasuk parameter lain).
        $query = [];
        parse_str((string) ($bagian['query'] ?? ''), $query);

        if (isset($query['v']) && is_string($query['v'])) {
            return preg_match('/^[A-Za-z0-9_-]{11}$/', $query['v']) === 1 ? $query['v'] : null;
        }

        // youtube.com/embed/ID, /shorts/ID, /live/ID, /v/ID.
        if (preg_match('~^/(?:embed|shorts|live|v)/([A-Za-z0-9_-]{11})(?:/|$)~', $path, $cocok) === 1) {
            return $cocok[1];
        }

        return null;
    }
}

if (! function_exists('youtube_embed_url')) {
    /**
     * Membuat URL embed yang benar untuk iframe.
     */
    function youtube_embed_url(?string $tautan): ?string
    {
        $id = youtube_id($tautan);

        if ($id === null) {
            return null;
        }

        return 'https://www.youtube-nocookie.com/embed/' . $id . '?rel=0&modestbranding=1';
    }
}

if (! function_exists('youtube_watch_url')) {
    /**
     * Membuat tautan "Buka di YouTube" dari ID video.
     */
    function youtube_watch_url(?string $tautan): ?string
    {
        $id = youtube_id($tautan);

        return $id === null ? null : 'https://www.youtube.com/watch?v=' . $id;
    }
}

if (! function_exists('youtube_thumbnail_url')) {
    /**
     * Membuat URL thumbnail video.
     */
    function youtube_thumbnail_url(?string $tautan): ?string
    {
        $id = youtube_id($tautan);

        return $id === null ? null : 'https://img.youtube.com/vi/' . $id . '/hqdefault.jpg';
    }
}
