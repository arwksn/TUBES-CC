<?php

namespace Tests\Feature;

use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class VideoPlatformTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_page_renders_empty_state_and_observability_headers(): void
    {
        Config::set('app.server_name', 'ec2-node-alpha');
        Config::set('filesystems.media_disk', 'public');

        $response = $this->get('/');

        $response->assertOk()
            ->assertHeader('X-Served-By', 'ec2-node-alpha')
            ->assertHeader('X-Media-Disk', 'public')
            ->assertSee('Belum ada video di katalog')
            ->assertSee('Upload Video Pertama')
            ->assertSee('ec2-node-alpha');
    }

    public function test_catalog_supports_search_and_pagination(): void
    {
        Video::factory()->count(13)->create([
            'title' => 'Tutorial Cloud Computing',
        ]);
        $target = Video::factory()->create([
            'title' => 'Demo AWS Load Balancer Unik',
        ]);

        $response = $this->get('/');
        $response->assertOk()
            ->assertSee('Demo AWS Load Balancer Unik');

        $searchResponse = $this->get('/?q=Load+Balancer+Unik');
        $searchResponse->assertOk()
            ->assertSee($target->title)
            ->assertDontSee('Tutorial Cloud Computing');
    }

    public function test_upload_page_is_accessible(): void
    {
        $response = $this->get('/videos/create');

        $response->assertOk()
            ->assertSee('Upload Video Baru')
            ->assertSee('File Video (MP4)');
    }

    public function test_video_can_be_uploaded_to_active_media_disk(): void
    {
        Config::set('filesystems.media_disk', 'public');
        Storage::fake('public');

        $videoFile = UploadedFile::fake()->create('demo-stream.mp4', 2048, 'video/mp4');
        $thumbnailFile = UploadedFile::fake()->image('poster.jpg', 1280, 720);

        $response = $this->post('/videos', [
            'title' => 'Arsitektur Stateless Laravel',
            'description' => 'Pengujian upload ke media disk aktif.',
            'video' => $videoFile,
            'thumbnail' => $thumbnailFile,
        ]);

        $video = Video::query()->firstOrFail();

        $response->assertRedirect(route('videos.show', $video));

        $this->assertSame('Arsitektur Stateless Laravel', $video->title);
        $this->assertStringStartsWith('arsitektur-stateless-laravel-', $video->slug);
        $this->assertStringStartsWith('videos/', $video->video_path);
        $this->assertStringStartsWith('thumbnails/', (string) $video->thumbnail_path);
        $this->assertGreaterThan(0, $video->file_size);

        Storage::disk('public')->assertExists($video->video_path);
        Storage::disk('public')->assertExists((string) $video->thumbnail_path);
    }

    public function test_upload_validates_required_and_file_types(): void
    {
        $response = $this->from('/videos/create')->post('/videos', [
            'title' => '',
            'video' => UploadedFile::fake()->create('not-a-video.txt', 100, 'text/plain'),
        ]);

        $response->assertRedirect('/videos/create')
            ->assertSessionHasErrors(['title', 'video']);
    }

    public function test_watch_page_increments_views_and_renders_html5_player(): void
    {
        Config::set('filesystems.media_disk', 'public');

        $video = Video::factory()->create([
            'title' => 'Streaming Video Test',
            'views_count' => 4,
            'thumbnail_path' => 'thumbnails/thumb.jpg',
        ]);

        $response = $this->get(route('videos.show', $video));

        $response->assertOk()
            ->assertSee('Streaming Video Test')
            ->assertSee($video->video_url, false)
            ->assertSee($video->thumbnail_url, false)
            ->assertSee('preload="metadata"', false);

        $this->assertSame(5, $video->fresh()->views_count);
    }

    public function test_video_and_thumbnail_urls_resolve_to_cloudfront_cdn_when_s3_and_aws_url_configured(): void
    {
        Config::set('filesystems.media_disk', 's3');
        Config::set('filesystems.disks.s3.url', 'https://d123456abcdef.cloudfront.net');

        $video = Video::factory()->make([
            'video_path' => 'videos/sample.mp4',
            'thumbnail_path' => 'thumbnails/sample.jpg',
        ]);

        $this->assertSame('https://d123456abcdef.cloudfront.net/videos/sample.mp4', $video->video_url);
        $this->assertSame('https://d123456abcdef.cloudfront.net/thumbnails/sample.jpg', $video->thumbnail_url);
    }

    public function test_video_deletion_removes_database_record_and_storage_files(): void
    {
        Config::set('filesystems.media_disk', 'public');
        Storage::fake('public');

        $videoFile = UploadedFile::fake()->create('clip.mp4', 512, 'video/mp4');
        $thumbFile = UploadedFile::fake()->image('clip.png', 640, 360);

        $videoPath = Storage::disk('public')->putFile('videos', $videoFile);
        $thumbPath = Storage::disk('public')->putFile('thumbnails', $thumbFile);

        $video = Video::factory()->create([
            'video_path' => $videoPath,
            'thumbnail_path' => $thumbPath,
        ]);

        $response = $this->delete(route('videos.destroy', $video));

        $response->assertRedirect(route('videos.index'));
        $this->assertDatabaseMissing('videos', ['id' => $video->id]);
        Storage::disk('public')->assertMissing($videoPath);
        Storage::disk('public')->assertMissing($thumbPath);
    }

    public function test_health_endpoint_returns_ok_json_and_server_headers(): void
    {
        Config::set('app.server_name', 'ec2-health-node');
        Config::set('filesystems.media_disk', 's3');

        $response = $this->getJson('/health');

        $response->assertOk()
            ->assertHeader('X-Served-By', 'ec2-health-node')
            ->assertHeader('X-Media-Disk', 's3')
            ->assertJson([
                'status' => 'ok',
                'server' => 'ec2-health-node',
                'database' => 'connected',
                'media_disk' => 's3',
            ])
            ->assertJsonStructure([
                'status',
                'server',
                'database',
                'media_disk',
                'timestamp',
            ]);
    }

    public function test_health_endpoint_returns_503_when_database_fails(): void
    {
        Config::set('app.server_name', 'ec2-unhealthy-node');
        Config::set('filesystems.media_disk', 'public');

        DB::shouldReceive('connection->getPdo')
            ->once()
            ->andThrow(new RuntimeException('Connection refused'));

        $response = $this->getJson('/health');

        $response->assertStatus(503)
            ->assertHeader('X-Served-By', 'ec2-unhealthy-node')
            ->assertJson([
                'status' => 'error',
                'server' => 'ec2-unhealthy-node',
                'database' => 'disconnected',
                'media_disk' => 'public',
            ]);
    }
}
