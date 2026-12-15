<?php
// database/generate_assets.php
$base_dir = __DIR__ . '/../assets/img';

$products = [
    'banner-outdoor.svg' => ['Banner Outdoor Flexi', '#E0F2FE', '#0284C7', 'bi-aspect-ratio'],
    'stiker-vinyl.svg'   => ['Stiker Label Vinyl', '#FEF3C7', '#D97706', 'bi-stickies'],
    'brosur-promosi.svg' => ['Brosur Promosi Full Color', '#EDE9FE', '#7C3AED', 'bi-file-earmark-richtext'],
    'kartu-nama.svg'     => ['Kartu Nama Bisnis', '#DCFCE7', '#16A34A', 'bi-person-badge'],
    'undangan-nikah.svg' => ['Undangan Soft Cover', '#FCE7F3', '#DB2777', 'bi-envelope-heart'],
    'buku-yasin.svg'     => ['Buku Yasin & Doa', '#D1FAE5', '#059669', 'bi-book'],
    'id-card.svg'        => ['ID Card Panitia PVC', '#E0E7FF', '#4F46E5', 'bi-card-heading'],
    'mug-custom.svg'     => ['Mug Keramik Custom', '#FFEDD5', '#EA580C', 'bi-cup-hot'],
    'stempel-flash.svg'  => ['Stempel Flash Otomatis', '#FEE2E2', '#DC2626', 'bi-award'],
    'standing-calendar.svg' => ['Standing Calendar Meja', '#CCFBF1', '#0D9488', 'bi-calendar-week'],
];

foreach ($products as $file => $info) {
    $title = $info[0];
    $bg = $info[1];
    $color = $info[2];
    $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 300" fill="none">
  <rect width="400" height="300" rx="16" fill="{$bg}"/>
  <circle cx="200" cy="130" r="60" fill="{$color}" opacity="0.15"/>
  <rect x="150" y="80" width="100" height="100" rx="20" fill="{$color}"/>
  <!-- Geometric decorative print lines -->
  <path d="M170 120 L230 120" stroke="#FFFFFF" stroke-width="6" stroke-linecap="round"/>
  <path d="M170 140 L210 140" stroke="#FFFFFF" stroke-width="6" stroke-linecap="round"/>
  <circle cx="225" cy="140" r="3" fill="#FFFFFF"/>
  <text x="200" y="235" font-family="'Plus Jakarta Sans', sans-serif" font-weight="700" font-size="18" fill="#1E293B" text-anchor="middle">{$title}</text>
  <text x="200" y="260" font-family="'Plus Jakarta Sans', sans-serif" font-weight="600" font-size="12" fill="{$color}" text-anchor="middle">Kualitas Cetak Premium Percetakan Melati</text>
</svg>
SVG;
    file_put_contents("{$base_dir}/products/{$file}", $svg);
}

// Templates
$templates = [
    'kn-minimal.svg'  => ['Minimalist Clean', '#FFFFFF', '#0F172A', 'Budi Santoso - CEO'],
    'kn-luxury.svg'   => ['Luxury Gold Executive', '#1E293B', '#F59E0B', 'Budi Santoso - Director'],
    'kn-creative.svg' => ['Creative Studio Modern', '#FAF5FF', '#9333EA', 'Budi Santoso - Designer'],
    'kn-startup.svg'  => ['Tech Startup Horizon', '#EFF6FF', '#2563EB', 'Budi Santoso - Founder'],
    'und-floral.svg'  => ['Floral Romantic Pastel', '#FFF1F2', '#E11D48', 'Andi & Rina'],
    'und-gold.svg'    => ['Gold Geometric Luxury', '#FEFCE8', '#CA8A04', 'Andi & Rina'],
    'und-rustic.svg'  => ['Rustic Botanical Vintage', '#F5F5F4', '#57534E', 'Andi & Rina'],
    'und-royal.svg'   => ['Royal Blue Majestic', '#EFF6FF', '#1D4ED8', 'Andi & Rina'],
    'ysn-hijau.svg'   => ['Kaligrafi Hijau Zamrud', '#ECFDF5', '#047857', 'Buku Doa & Yasin'],
    'ysn-navy.svg'    => ['Bintang Navy Silver', '#F0F9FF', '#0369A1', 'Buku Doa & Yasin'],
    'ysn-maroon.svg'  => ['Maroon Klasik Elegan', '#FEF2F2', '#991B1B', 'Buku Doa & Yasin'],
    'idc-corp.svg'    => ['Corporate Professional', '#FFFFFF', '#0284C7', 'STAFF / KARYAWAN'],
    'idc-creative.svg'=> ['Creative Dynamic', '#F5F3FF', '#7C3AED', 'CREATIVE TEAM'],
];

foreach ($templates as $file => $info) {
    $tTitle = $info[0];
    $tBg = $info[1];
    $tColor = $info[2];
    $tSubtitle = $info[3];
    $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 200" fill="none">
  <rect width="320" height="200" rx="12" fill="{$tBg}" stroke="#CBD5E1" stroke-width="2"/>
  <rect x="20" y="20" width="50" height="6" rx="3" fill="{$tColor}"/>
  <rect x="20" y="32" width="25" height="4" rx="2" fill="{$tColor}" opacity="0.6"/>
  <text x="20" y="110" font-family="'Plus Jakarta Sans', sans-serif" font-weight="800" font-size="16" fill="{$tColor}">{$tTitle}</text>
  <text x="20" y="135" font-family="'Plus Jakarta Sans', sans-serif" font-weight="600" font-size="12" fill="#64748B">{$tSubtitle}</text>
  <rect x="20" y="160" width="120" height="16" rx="4" fill="{$tColor}" opacity="0.2"/>
</svg>
SVG;
    file_put_contents("{$base_dir}/templates/{$file}", $svg);
}

echo "All dummy SVG assets generated successfully!\n";
