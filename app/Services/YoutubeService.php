<?php

namespace App\Services;

/**
 * Layanan tautan video YouTube.
 *
 * Hanya video YouTube yang diizinkan pada materi. Logika ekstraksi ID dan
 * pembuatan URL embed berada di helper `youtube_helper.php` agar dipakai
 * bersama oleh controller dan view.
 */
class YoutubeService
{
    /**
     * Mengambil ID video dari berbagai bentuk tautan YouTube.
     *
     * Bentuk yang didukung:
     * - https://www.youtube.com/watch?v=ID
     * - https://youtu.be/ID
     * - https://www.youtube.com/embed/ID
     * - https://www.youtube.com/shorts/ID
     * - https://m.youtube.com/watch?v=ID
     * - https://www.youtube.com/watch?v=ID&t=30s&list=...
     */
    public function ambilId(?string $tautan): ?string
    {
        return youtube_id($tautan);
    }

    /**
     * Membuat URL embed yang aman melalui youtube-nocookie.com.
     */
    public function urlEmbed(?string $tautan): ?string
    {
        return youtube_embed_url($tautan);
    }

    /**
     * Membuat URL thumbnail video.
     */
    public function urlThumbnail(?string $tautan): ?string
    {
        return youtube_thumbnail_url($tautan);
    }

    /**
     * Memeriksa apakah tautan merupakan video YouTube yang sah.
     */
    public function valid(?string $tautan): bool
    {
        return youtube_id($tautan) !== null;
    }
}
