<?php
/*
 * Shared Bootstrap view for one job / internship (used by opportunity.php and the demo detail pages).
 * $d keys: title, company, location, category, chips (array of text), sections (array of array(title, type, content)),
 *          summary (array of array(icon, label, value)), apply (html), back (array(url, label))
 * section type: 'text' (string), 'list' (array of strings), 'chips' (array of strings)
 */
function cb_opportunity_view($d)
{
    $meta = cb_cat_meta(isset($d['category']) ? $d['category'] : '');
    $o = '<section class="cb-detail-hero"><div class="container">'
        . '<a class="btn btn-light-glass btn-sm mb-4" href="' . e($d['back'][0]) . '"><i class="fa-solid fa-arrow-left me-2"></i>' . e($d['back'][1]) . '</a>'
        . '<div class="row align-items-center g-4"><div class="col-lg-9"><div class="mb-3">';
    foreach ($d['chips'] as $c) {
        if ($c !== '') {
            $o .= '<span class="cb-chip">' . e($c) . '</span>';
        }
    }
    $o .= '</div><h1 class="mb-3">' . e($d['title']) . '</h1>'
        . '<p><i class="fa-solid fa-building me-2"></i>' . e($d['company']) . '</p>'
        . '<p><i class="fa-solid fa-location-dot me-2"></i>' . e($d['location']) . '</p></div>'
        . '<div class="col-lg-3 d-none d-lg-block text-center"><span class="cb-icon cb-icon-lg ' . $meta['cls'] . '" style="width:110px;height:110px;font-size:2.8rem;border-radius:30px">'
        . '<i class="fa-solid ' . $meta['icon'] . '"></i></span></div></div></div></section>';

    $o .= '<section class="cb-section pt-4"><div class="container"><div class="row g-4" style="margin-top:-2.6rem"><div class="col-lg-8"><div class="cb-card cb-card-body cb-detail-body p-4 p-md-5">';
    foreach ($d['sections'] as $s) {
        $o .= '<h2>' . e($s[0]) . '</h2>';
        if ($s[1] === 'text') {
            $o .= '<p>' . nl2br(e($s[2])) . '</p>';
        } elseif ($s[1] === 'list') {
            $o .= '<ul>';
            foreach ($s[2] as $li) {
                $o .= '<li>' . e($li) . '</li>';
            }
            $o .= '</ul>';
        } else {
            $o .= '<div>';
            foreach ($s[2] as $chip) {
                $o .= '<span class="cb-chip">' . e($chip) . '</span>';
            }
            $o .= '</div>';
        }
    }
    $o .= '</div></div><div class="col-lg-4"><aside class="cb-card cb-summary"><h2 class="h5 mb-2">Summary</h2>';
    foreach ($d['summary'] as $it) {
        $o .= '<div class="cb-summary-item"><i class="fa-solid ' . $it[0] . '"></i><div><strong>' . e($it[1]) . '</strong><p>' . e($it[2]) . '</p></div></div>';
    }
    $o .= $d['apply'] . '</aside></div></div></div></section>';
    return $o;
}
