<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Str;

require_once app_path('Libraries/simple_html_dom.php');

class CoffeePriceCrawler
{
    /**
     * Lấy dữ liệu từ một URL
     */
    public static function getData($href)
    {
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, FALSE);
        curl_setopt($curl, CURLOPT_HEADER, FALSE);
        curl_setopt($curl, CURLOPT_FOLLOWLOCATION, TRUE);
        curl_setopt($curl, CURLOPT_URL, $href);
        curl_setopt($curl, CURLOPT_REFERER, $href);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($curl, CURLOPT_USERAGENT,
            "Mozilla/5.0 (Windows; U; Windows NT 6.1; en-US) AppleWebKit/533.4 (KHTML, like Gecko) Chrome/5.0.375.125 Safari/533.4");
        $str = curl_exec($curl);
        curl_close($curl);

        return $str;
    }

    /**
     * Lấy dữ liệu giá cà phê trong nước từ 43factory.coffee
     */
    public static function getWebGiaCapheHomNay()
    {
        try {
            $url = 'https://43factory.coffee/news/gia-ca-phe-hom-nay-xem-gia-ca-phe-hom-nay-chinh-xac/';
            $data = self::getData($url);

            if ($data !== false) {
                $html = str_get_html($data);

                if ($html !== false) {
                    $trTags = $html->find('table')[0];

                    foreach ($trTags->find('small') as $small) {
                        $small->outertext = '';
                    }

                    $result = "<div class='ca-phe-hom-nay'>" . $trTags . "</div>";
                    return $result;
                } else {
                    return "Không thể phân tích dữ liệu HTML từ dữ liệu nhận được.";
                }
            } else {
                return "Lỗi khi lấy dữ liệu từ API.";
            }
        } catch (\Exception $e) {
            return "Lỗi: " . $e->getMessage();
        }
    }

    /**
     * Lấy dữ liệu giá cà phê thế giới từ webgia.com
     */
    public static function getWebGiaCaPheTheGioi()
    {
        try {
            $url = 'https://webgia.com/gia-hang-hoa/ca-phe-the-gioi/';
            $data = self::getData($url);

            if ($data !== false) {
                $html = str_get_html($data);

                if ($html !== false) {
                    $td = $html->find('td');
                    foreach ($td as $key => $t) {
                        if ($key == 0) {
                            continue;
                        } else {
                            $t->addClass('blstk bnls');
                        }
                        $data = $t->getAttribute('nb');
                        $smalls = $t->find('small');

                        foreach ($smalls as $s) {
                            if (!$s->hasClass('text-green') && !$s->hasAttribute('style') && !$s->hasClass('text-red')) {
                                $s->innertext = $data;
                            }
                        }
                    }

                    $table = $html->find('ins');
                    foreach ($table as $ta) {
                        $ta->remove();
                    }
                    $scripts = $html->find('script');
                    foreach ($scripts as $script) {
                        $script->remove();
                    }
                    $styles = $html->find('style');
                    foreach ($styles as $style) {
                        $style->remove();
                    }

                    $gia = $html->find('article[id="main"]');
                    foreach ($gia as $v) {
                        $chuoi_can_xoa = '<p>Xem thêm <a href="https://webgia.com/gia-hang-hoa/ca-phe-the-gioi/" title="Giá Cà Phê Thế Giới">Giá Cà Phê Thế Giới</a>: <a href="https://webgia.com/gia-hang-hoa/ca-phe-the-gioi/" title="Giá Cà Phê Thế Giới">https://webgia.com/gia-hang-hoa/ca-phe-the-gioi/</a></p>';
                        $script = '<script> (adsbygoogle = window.adsbygoogle || []).push({}); </script>';
                        $new_html = str_replace($chuoi_can_xoa, '', $v);
                        $new_html = str_replace($script, '', $new_html);

                        $content = "<div class='giathegioi'>" . $new_html . "</div>";
                    }
                    $content .= "Xem thêm Giá Cà Phê Nội địa: <a href='/gia-ca-phe-hom-nay/'>https://sinhnguyencoffee.com/gia-ca-phe-hom-nay/</a>";

                    return $content;
                } else {
                    return "Không thể phân tích dữ liệu HTML từ dữ liệu nhận được.";
                }
            } else {
                return "Lỗi khi lấy dữ liệu từ API.";
            }
        } catch (\Exception $e) {
            return "Lỗi: " . $e->getMessage();
        }
    }

    /**
     * Lấy style CSS
     */
    public static function getStyles()
    {
        return <<<HTML
<style>
.table-radius {
    border-collapse: separate;
    border: solid #e9ecef 1px;
    border-radius: 4px;
    border-left: 0;
    border-top: 0;
}
.table > tbody > tr > td, .table > tbody > tr > th, .table > tfoot > tr > td, .table > tfoot > tr > th, .table > thead > tr > td, .table > thead > tr > th {
    border-color: #e9ecef;
}
.table > tbody > tr > td, .table > tbody > tr > th, .table > tfoot > tr > td, .table > tfoot > tr > th, .table > thead > tr > td, .table > thead > tr > th {
    padding: 8px;
    line-height: 1.42857143;
    vertical-align: top;
    border-top: 1px solid #ddd;
}
.bang-gia-ca-phe {position: relative;}
.bang-gia-ca-phe table tr td {
    vertical-align: middle;
}
.bang-gia-ca-phe table tr td:nth-child(2) {
    font-weight: bold;
}
.bang-gia-ca-phe table tr th {
    text-align: right;
}
.bang-gia-ca-phe small {
    display: block;
    font-size: 0.875rem;
}
.price-line {
    display: block;
    height: 2px;
    background-color: #fb0000;
    margin-top: 5px;
    text-align: left;
    width: 55px;
}
.price-line small {
    height: 2px;
    background: #00b600;
    border-right: 2px solid #000;
}
.text-red {color: #fb0000}
.text-green {color: #00b600}
tbody, td, tfoot, th, thead, tr {
    border-color: inherit;
    border-style: solid;
    border-width: 1px;
}
table {
    border: 1px solid;
    margin-bottom: 1.5rem;
}
</style>
HTML;
    }

    /**
     * Lấy script JavaScript
     */
    public static function getScripts()
    {
        return <<<HTML
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
jQuery(document).ready(function ($) {
    $(".ca-phe-hom-nay .table-responsive td.blstg,.ca-phe-hom-nay .table-responsive td.bnls, .ca-phe-hom-nay .table-responsive td.blstk, .ca-phe-hom-nay .table-responsive td.lsd").each(function () {
        let gtls = $(this).attr("nb");
        if (gtls) {
            $(this).html(gm(gtls));
        } else {
            $(this).html("-");
        }
    });
});

function gm(r) {
    r = r.replace(/A|B|C|D|E|F|G|H|I|J|K|L|M|N|O|P|Q|R|S|T|U|V|W|X|Y|Z/g, "");
    var n = [];
    for (var t = 0; t < r.length - 1; t += 2) {
        n.push(parseInt(r.substr(t, 2), 16));
    }
    return String.fromCharCode.apply(String, n);
}

jQuery(document).ready(function ($) {
    $(".giathegioi td.text-right").each(function () {
        var gtls2 = $(this).text();
        if (($(this).find('small:not([style])').length > 0 && $(this).find('small:not([class])').length > 0) || $(this).find('a').length > 0) {
            if (gtls2) {
                $(this).html(gm(gtls2));
            } else {
                $(this).html("-");
            }
        }
    });
});
</script>
HTML;
    }
}