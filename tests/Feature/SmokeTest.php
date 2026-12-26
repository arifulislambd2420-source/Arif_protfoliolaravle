<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Opens every page reachable by links (as visitor, customer and Super Admin), saves every ordinary form as it is,
 * and fails if anything answers with a server error.
 */
class SmokeTest extends TestCase
{
    use RefreshDatabase;

    private const SKIP = '~logout|delete|destroy|restore|/backup|/clear|/empty|/bulk|/import/run|2fa|finish-deploy|login-reset|/admin/admins/\d+$~';

    private array $broken = [];

    private array $pages = [];

    public function test_no_page_or_form_returns_a_server_error(): void
    {
        Http::fake();
        Storage::fake('public');
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $this->seed();

        // visitor actions
        $this->check('post', '/f/contact', ['name' => 'Test', 'phone' => '01700000000', 'email' => 't@example.com', 'message' => 'Hi']);
        $this->check('post', '/chat', ['message' => 'price?', 'session' => 'abcdefgh12345678']);
        $this->check('post', '/chat/lead', ['name' => 'Test', 'phone' => '01700000000', 'session' => 'abcdefgh12345678']);
        $this->check('post', '/t', ['event' => 'Contact', 'path' => '/']);
        $this->check('post', '/account/register', ['name' => 'Cust', 'email' => 'c@example.com', 'phone' => '01700000001', 'whatsapp' => '01700000001', 'password' => 'Secret-pass-123', 'password_confirmation' => 'Secret-pass-123', 'agree' => '1']);
        auth('customer')->logout();

        // admin creates one of every content type
        $admin = User::first();
        $this->actingAs($admin);
        foreach (config('cms') as $res => $r) {
            $data = [$r['title'] => "Sample $res", 'slug' => "sample-$res", 'status' => 'published', 'excerpt' => 'x', 'body' => '<p>x</p>',
                'youtube_url' => 'https://youtu.be/3qPpBN9uPtM', 'price' => '100', 'sale_price' => '80', 'image_url' => '/icon-192.png', 'show_home' => '1'];
            $this->check('post', "/admin/$res", $data);
        }
        $this->check('post', '/admin/redirects', ['from' => '/old-page', 'to' => '/about', 'code' => 301]);
        $this->check('post', '/admin/media', ['files' => [UploadedFile::fake()->image('photo.jpg', 600, 400)]]);
        $this->check('post', '/admin/media/link', ['url' => 'https://example.com/a.png']);
        $this->check('post', '/admin/inline/image', ['key' => 'about.i1', 'file' => UploadedFile::fake()->image('b.png')]);
        $this->check('post', '/admin/inline', ['key' => 'about.t1', 'value' => 'Hello']);
        $this->check('post', '/admin/admins', ['name' => 'Ed', 'email' => 'ed@example.com', 'role' => 'editor', 'password' => 'Secret-pass-123', 'password_confirmation' => 'Secret-pass-123', 'is_active' => 1]);

        // crawl as Super Admin, saving every form on the way
        $start = ['/admin', '/admin/search?q=a', '/admin/notifications', '/admin/media/json', '/admin/chats/poll', '/admin/customers/1', '/admin/leads/1', '/admin/leads/export',
            '/admin/forms/1/submissions', '/admin/forms/1/export', '/admin/editor?path=/about', '/admin/editor/versions?path=/about', '/admin/import/sample/posts', '/admin/settings/n8n-workflow.json', '/admin/media/1/usage'];
        foreach (config('cms') as $res => $r) {
            $start[] = "/admin/$res/create";
        }
        $this->crawl($start, true);

        // other admin roles
        foreach (['editor', 'support'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role, 'is_active' => true]));
            $this->pages = [];
            $this->crawl(['/admin', '/admin/settings', '/admin/leads', '/admin/posts', '/admin/media'], false);
        }

        // visitor
        auth()->logout();
        $this->pages = [];
        $public = ['/', '/about', '/services', '/projects', '/case-studies', '/products', '/reviews', '/blog', '/courses', '/videos', '/f/contact', '/sitemap.xml', '/robots.txt',
            '/privacy-policy', '/terms-and-conditions', '/cookie-policy', '/account/login', '/account/register', '/account/forgot', '/admin/login', '/admin/2fa', '/no-such-page', '/pay/bad-token'];
        foreach (['services', 'projects', 'case-studies', 'products', 'blog', 'courses'] as $p) {
            $public[] = "/$p/sample-".match ($p) { 'case-studies' => 'cases', 'blog' => 'posts', default => $p };
        }
        $this->crawl($public, false);

        // signed-in customer
        $this->pages = [];
        $this->actingAs(Customer::first(), 'customer');
        $this->crawl(['/account', '/account/profile', '/account/verify', '/courses/facebook-ads-a-to-z'], false);

        $this->assertSame([], $this->broken, implode("\n", $this->broken));
    }

    private function check(string $method, string $url, array $data = [])
    {
        $res = $this->from($url)->$method($url, $data);
        if ($res->getStatusCode() >= 500) {
            $this->broken[] = strtoupper($method)." $url -> {$res->getStatusCode()} ".mb_substr((string) $res->exception?->getMessage(), 0, 300);
        }

        return $res;
    }

    private function crawl(array $queue, bool $submitForms): void
    {
        $sent = [];
        while ($queue && count($this->pages) < 500) {
            $url = array_shift($queue);
            if (isset($this->pages[$url])) {
                continue;
            }
            $this->pages[$url] = true;
            $res = $this->check('get', $url);
            if ($res->baseResponse instanceof \Symfony\Component\HttpFoundation\StreamedResponse) {
                $res->streamedContent();

                continue;
            }
            $html = (string) $res->getContent();
            if (! str_contains($html, '<html')) {
                continue;
            }
            $dom = new DOMDocument;
            @$dom->loadHTML('<?xml encoding="utf-8">'.$html);
            $x = new DOMXPath($dom);
            foreach ($x->query('//a[@href]') as $a) {
                $href = preg_replace('~^https?://localhost(:\d+)?~', '', $a->getAttribute('href'));
                if (str_starts_with($href, '/') && ! str_starts_with($href, '//') && ! preg_match(self::SKIP, $href) && ! preg_match('~^/(storage|build|css|js)/~', $href)) {
                    $queue[] = strtok($href, '#');
                }
            }
            if (! $submitForms) {
                continue;
            }
            foreach ($x->query('//form[translate(@method,"POST","post")="post"]') as $form) {
                $action = preg_replace('~^https?://localhost(:\d+)?~', '', $form->getAttribute('action')) ?: $url;
                [$method, $data] = $this->formData($x, $form);
                $key = $method.' '.$action.' '.($data['tab'] ?? '');
                if (isset($sent[$key]) || $method === 'delete' || preg_match(self::SKIP, $action)) {
                    continue;
                }
                $sent[$key] = true;
                $this->check($method, $action, $data);
            }
        }
    }

    /** What a browser would send if the form were saved without changes. */
    private function formData(DOMXPath $x, $form): array
    {
        $pairs = [];
        foreach ($x->query('.//input[@name]|.//textarea[@name]|.//select[@name]', $form) as $el) {
            $name = $el->getAttribute('name');
            $type = strtolower($el->getAttribute('type'));
            if (in_array($type, ['file', 'submit', 'button'], true) || (in_array($type, ['checkbox', 'radio'], true) && ! $el->hasAttribute('checked'))) {
                continue;
            }
            if ($el->nodeName === 'textarea') {
                $value = $el->textContent;
            } elseif ($el->nodeName === 'select') {
                $option = $x->query('.//option[@selected]', $el)->item(0) ?? $x->query('.//option', $el)->item(0);
                $value = $option ? ($option->hasAttribute('value') ? $option->getAttribute('value') : $option->textContent) : '';
            } else {
                $value = $el->hasAttribute('value') ? $el->getAttribute('value') : (in_array($type, ['checkbox', 'radio'], true) ? 'on' : '');
            }
            $pairs[] = rawurlencode($name).'='.rawurlencode($value);
        }
        parse_str(implode('&', $pairs), $data);
        $method = strtolower($data['_method'] ?? 'post');
        unset($data['_method'], $data['_token']);

        return [$method, $data];
    }
}
