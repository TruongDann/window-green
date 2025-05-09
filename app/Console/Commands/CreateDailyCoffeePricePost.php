<?php

namespace App\Console\Commands;

use App\Services\CoffeePriceCrawler;
use Illuminate\Console\Command;
use Modules\Post\Entities\Post;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Illuminate\Support\Facades\Storage;

class CreateDailyCoffeePricePost extends Command
{
    protected $signature = 'post:create-coffee-price';
    protected $description = 'Create a daily coffee price post with crawled content';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        // Lấy ngày hiện tại
        $today = Carbon::today();
        $formattedDate = $today->format('d/m/y');

        // Tạo tiêu đề và slug
        $title = "Giá cà phê ngày {$formattedDate}";
        $slug = Str::slug($title);

        // Kiểm tra xem bài viết đã tồn tại chưa
        if (Post::where('slug', $slug)->exists()) {
            $this->info("Bài viết với slug {$slug} đã tồn tại!");
            return;
        }

        // Lấy nội dung từ crawler
        $domesticPrice = CoffeePriceCrawler::getWebGiaCapheHomNay();
        $worldPrice = CoffeePriceCrawler::getWebGiaCaPheTheGioi();
        $styles = CoffeePriceCrawler::getStyles();
        $scripts = CoffeePriceCrawler::getScripts();

        // Kết hợp nội dung
        $content = <<<HTML
{$styles}
<h2>Giá cà phê trong nước</h2>
{$domesticPrice}
<h2>Giá cà phê thế giới</h2>
{$worldPrice}
{$scripts}
HTML;

        // Tạo bài viết mới
        $post = Post::create([
            'title' => $title,
            'slug' => $slug,
            'summary' => "Cập nhật giá cà phê hôm nay ngày {$formattedDate}.",
            'content' => $content,
            'status' => 'published',
            'seo_title' => $title,
            'seo_description' => "Tìm hiểu thông tin về giá cà phê ngày {$formattedDate} trong nước và thế giới, cập nhật chi tiết từ các nguồn uy tín.",
            'seo_keywords' => 'giá cà phê, cà phê hôm nay, thị trường cà phê, giá cà phê thế giới',
            'published_at' => $today,
            'author_id' => 'cc490099-255c-4677-ae99-29a352266763', // Giả sử user ID 1 là tác giả
            'editor_id' => NULL, // Giả sử user ID 1 là editor
        ]);

        $post->syncCategories([118]);

        // Gắn tags
        $post->syncTags(['cà phê', 'giá cà phê', 'thị trường']);

        try {
            $imageUrl = url('/storage/sites/coffee.jpg');
            $fileName = 'thumbnail-' . $formattedDate . '.png';

            // Kiểm tra xem media có tên file giống vậy đã tồn tại chưa
            $existingMedia = Media::where('file_name', $fileName)->first();

            if ($existingMedia) {
                // Nếu đã có media, gán lại cho bài viết
                $post->media()->save($existingMedia->copy($post, 'Ảnh chính'));
                $this->info("Đã sử dụng lại media có sẵn: {$fileName}");
            } else {
                // Nếu chưa có thì tải về và gán mới
                $media = $post->addMediaFromUrl($imageUrl)
                    ->usingFileName($fileName)
                    ->usingName('Thumbnail for ' . $title)
                    ->toMediaCollection('Ảnh chính');

                if ($media instanceof Media && $media->uuid) {
                    $this->info("Đã thêm hình ảnh mới với UUID: {$media->uuid} cho bài viết: {$title}");
                } else {
                    $this->warn("Hình ảnh được thêm nhưng không có UUID.");
                }
            }
        } catch (\Exception $e) {
            $this->error("Lỗi khi xử lý media: " . $e->getMessage());
        }

        $this->info("Đã tạo bài viết: {$title}");
    }
}