<?php

namespace App\Services;

/**
 * Layanan tautan video YouTube.
 *
 * Hanya video YouTube yang diizinkan pada materi. ID video diambil
 * dari tautan yang diberikan guru, lalu video ditampilkan melalui
 * domain youtube-nocookie.com agar tidak melakukan pelacakan pengguna.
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
     */
    public function ambilId(?string $tautan): ?string
    {
        $tautan = trim((string) $tautan);

        if ($tautan === '') {
            return null;
        }

        // Video ID hanya comprised huruf, angka, tanda hubung, dan garis bawah.
        $pola = '/(?:youtu\.be\/|youtube\.com\/(?:embed\/|shorts\/|live\/|v\/)|youtube-nocookie\.com\/embed\/)([A-Za-z0-9_-]{6,20})/';

        if (preg_match($pola, $tautan, $cocok) === 1) {
            return $cocok[1];
        }

        // Parameter v pada URL watch.
        if (preg_match('/[?&]v=([A-Za-z0-9_-]{6,20})/', $tautan, $cocok) === 1) {
            return $cocok[1];
        }

        // ID video yang ditulis langsung.
        if (preg_match('/^[A-Za-z0-9_-]{6,20}$/', $tautan) === 1) {
            return $tautan;
        }

        return null;
    }

    /**
     * Membuat URL embed yang aman melalui youtube-nocookie.com.
     */
    public function urlEmbed(?string $tautan): ?string
    {
        $id = $this->ambilId($tautan);

        if ($id === null) {
            return null;
        }

        return 'https://www.youtube-nocookie.com/embed/' . $id;
    }

    /**
     * Membuat URL thumbnail video.
     */
    public function urlThumbnail(?string $tautan): ?string
    {
        $id = $this->ambilId($tautan);

        if ($id === null) {
            return null;
        }

        return 'https://img.youtube.com/vi/' . $id . '/hqdefault.jpg';
    }

    /**
     * Memeriksa apakah tautan merupakan video YouTube yang sah.
     */
    public function valid(?string $tautan): bool
    {
        return $this->ambilId($tautan) !== null;
    }
}
